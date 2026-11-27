<?php

namespace App\Services\User;

use App\Models\CoinTransaction;
use App\Models\User;
use App\Models\UserCheckin;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Absen harian (check-in): +1 koin per hari WIB, beruntun 7 hari dapat
 * bonus +3 koin (total minggu penuh = 10 koin), lalu cycle balik ke hari 1.
 * Streak ala Shopee: bolong satu hari → streak & cycle mulai lagi dari 1.
 * Semua koin lewat CoinWalletService::credit() — ledger, notifikasi, dan
 * GA4 event otomatis.
 */
class CheckInService
{
    /** Batas aman hitung streak mundur (400 hari > jendela notifikasi expired 30 hari). */
    private const STREAK_WINDOW = 400;

    /**
     * Status absen untuk kartu di dashboard.
     *
     * @return array{checked_in_today: bool, streak: int, day_in_cycle: int}
     */
    public function status(User $user): array
    {
        $today = Carbon::today();
        $checkedToday = UserCheckin::query()
            ->where('user_id', $user->id)
            ->where('checkin_date', $today->toDateString())
            ->exists();

        // Belum absen hari ini: streak ditampilkan sampai hari terakhir yang beruntun (kemarin),
        // sehingga kartu masih menampilkan progress cycle yang sedang berjalan.
        $anchor = $checkedToday ? $today : $today->copy()->subDay();
        $streak = $this->consecutiveDaysEndingAt($user, $anchor);

        return [
            'checked_in_today' => $checkedToday,
            'streak' => $streak,
            'day_in_cycle' => $this->dayInCycle($streak),
        ];
    }

    /**
     * Absen hari ini. Idempotent: absen kedua di hari yang sama tidak
     * menghasilkan koin (unique index + insertOrIgnore).
     *
     * @return array{already: bool, streak: int, day_in_cycle: int, gained: int}
     */
    public function checkIn(User $user): array
    {
        $result = null;
        $already = false;

        DB::transaction(function () use ($user, &$result, &$already) {
            $today = Carbon::today();

            // insertOrIgnore = penjaga yang benar melawan dua request serentak:
            // yang kalah balapan tidak memasukkan baris dan tidak mengkredit koin.
            $inserted = DB::table((new UserCheckin)->getTable())->insertOrIgnore([
                'user_id' => $user->id,
                'checkin_date' => $today->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (! $inserted) {
                $already = true;

                return;
            }

            $streak = $this->consecutiveDaysEndingAt($user, $today);
            $dayInCycle = $this->dayInCycle($streak);

            $wallet = app(CoinWalletService::class);
            $wallet->credit($user, 1, null, CoinTransaction::TYPE_EARNED_CHECKIN, 'Absen harian');

            if ($dayInCycle === 7) {
                $wallet->credit($user, 3, null, CoinTransaction::TYPE_EARNED_CHECKIN_BONUS, 'Bonus absen 7 hari beruntun');
            }

            $result = [
                'already' => false,
                'streak' => $streak,
                'day_in_cycle' => $dayInCycle,
                'gained' => $dayInCycle === 7 ? 4 : 1,
            ];
        });

        if ($already) {
            return ['already' => true, 'gained' => 0] + $this->status($user);
        }

        return $result;
    }

    /**
     * Panjang rantai hari beruntun yang berakhir di $anchor (inklusif).
     * Satu query memuat jendela STREAK_WINDOW hari, sisanya dihitung di memori.
     */
    private function consecutiveDaysEndingAt(User $user, Carbon $anchor): int
    {
        $dates = UserCheckin::query()
            ->where('user_id', $user->id)
            ->where('checkin_date', '>=', $anchor->copy()->subDays(self::STREAK_WINDOW)->toDateString())
            ->where('checkin_date', '<=', $anchor->toDateString())
            ->orderByDesc('checkin_date')
            ->pluck('checkin_date')
            ->map(fn (string $date) => substr((string) $date, 0, 10))
            ->all();

        $streak = 0;
        $cursor = $anchor->copy();
        while (in_array($cursor->toDateString(), $dates, true)) {
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }

    /** Posisi hari dalam cycle 7 hari (1..7); streak 0 berarti cycle belum mulai. */
    private function dayInCycle(int $streak): int
    {
        return $streak > 0 ? (($streak - 1) % 7) + 1 : 0;
    }
}
