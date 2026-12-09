<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Spammer;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * PRD §52.4 (revisi v4.21): reseller (pending maupun aktif) yang belum pernah
 * punya order sama sekali dalam `reseller_purge_days` (default 14 — keputusan
 * pemilik: 30 hari terlalu lama) sejak DAFTAR dihapus PERMANEN — akun +
 * customer + data pendaftaran; koin hangus. Setiap purge dihitung; 3x purge
 * pada satu identitas → spammer permanen (blokir dari register & login).
 *
 * Tanpa ACC manual, patokan "sejak daftar" disimpan di reseller_acc_at saat
 * pendaftaran (pending), jadi akun yang telat verifikasi tetap dihitung dari
 * tanggal daftar. Reseller yang sudah pernah order tidak pernah kena purge
 * (decay hanya lewat window tier).
 */
class PurgeInactiveResellers extends Command
{
    protected $signature = 'reseller:purge-inactive';

    protected $description = 'Purge reseller pending/aktif tanpa order selama reseller_purge_days sejak daftar (PRD 52.4)';

    public function handle(UserNotificationService $notifications): int
    {
        $days = (int) setting('reseller_purge_days', 14);

        if ($days <= 0) {
            $this->info('reseller_purge_days = 0 — purge nonaktif.');

            return self::SUCCESS;
        }

        // Baris lama (sebelum v4.21) bisa punya reseller_acc_at = null untuk pending;
        // fallback ke tanggal row Customer dibuat (saat daftar).
        $clockElapsed = function ($query) use ($days): void {
            $cutoff = now()->subDays($days);

            $query->where(function ($q) use ($cutoff): void {
                $q->where('reseller_acc_at', '<=', $cutoff)
                    ->orWhere(function ($q2) use ($cutoff): void {
                        $q2->whereNull('reseller_acc_at')->where('created_at', '<=', $cutoff);
                    });
            });
        };

        // Kabar H-7: satu-satunya kewajiban memberi kabar sebelum hapus.
        $warnDate = now()->subDays($days - 7)->toDateString();

        Customer::query()
            ->with('user')
            ->whereIn('reseller_status', ['pending', 'aktif'])
            ->where(function ($q) use ($warnDate): void {
                $q->whereDate('reseller_acc_at', $warnDate)
                    ->orWhere(function ($q2) use ($warnDate): void {
                        $q2->whereNull('reseller_acc_at')->whereDate('created_at', $warnDate);
                    });
            })
            ->whereHas('user', fn ($q) => $q->whereDoesntHave('orders'))
            ->each(function (Customer $customer) use ($notifications): void {
                if ($customer->user === null) {
                    return;
                }

                $notifications->notify(
                    $customer->user,
                    'state_warning',
                    'Status Sócio-mu akan dihapus permanen 7 hari lagi karena belum ada order sejak daftar. Daftar ulang dari nol bila berminat.',
                    '/reseller'
                );
            });

        $count = 0;

        // Guard transaksi + lock baris (idiom PurgeCrushAccounts — anti race dengan checkout).
        Customer::query()
            ->whereIn('reseller_status', ['pending', 'aktif'])
            ->where($clockElapsed)
            ->whereHas('user', fn ($q) => $q->whereDoesntHave('orders'))
            ->each(function (Customer $customer) use (&$count, $clockElapsed, $notifications): void {
                DB::transaction(function () use ($customer, &$count, $clockElapsed, $notifications): void {
                    $locked = User::query()
                        ->whereKey($customer->user_id)
                        ->whereDoesntHave('orders')
                        ->lockForUpdate()
                        ->first();

                    if (! $locked) {
                        return; // Baru saja order — biarkan hidup.
                    }

                    // Re-cek status + clock di dalam transaksi (bisa berubah sejak SELECT).
                    $stillEligible = Customer::query()
                        ->where('user_id', $locked->id)
                        ->whereIn('reseller_status', ['pending', 'aktif'])
                        ->where($clockElapsed)
                        ->exists();

                    if (! $stillEligible) {
                        return;
                    }

                    $this->recordPurgeStrike($locked, $notifications);

                    $locked->delete(); // cascade customer + koin/reseller data (FK on delete).
                    $count++;
                });
            });

        $this->info("{$count} reseller pasif dihapus.");

        return self::SUCCESS;
    }

    /**
     * Setiap purge dihitung sebagai “cuma manfaatin web tanpa beli” (keputusan
     * pemilik 8 Des 2026): identitas yang 3x kena purge — cukup lewat email ATAU
     * no HP, walau ganti email — masuk daftar spammer permanen (status blocked)
     * sehingga tidak bisa dipakai daftar/register lagi. Semua angka nyata di DB
     * (bukan cache) supaya tiga kejadian yang berjarak bulanan tetap terhitung.
     */
    private function recordPurgeStrike(User $user, UserNotificationService $notifications): void
    {
        $email = strtolower((string) ($user->email ?? ''));
        // Baris DB lama bisa masih berformat 08xx — normalkan (62xxx) supaya
        // gerbang register (yang membandingkan nomor ternormalisasi) tetap cocok.
        $noHp = normalize_phone((string) ($user->no_hp ?? ''));

        // Tanpa ini, query di bawah tanpa syarat WHERE apa pun dan strike-nya
        // menempel ke baris spammer orang lain.
        if ($email === '' && $noHp === '') {
            return;
        }

        $spammer = Spammer::query()
            ->when($email !== '', fn ($q) => $q->orWhere('email', $email))
            ->when($noHp !== '', fn ($q) => $q->orWhere('no_hp', $noHp))
            ->orderByDesc('id')
            ->first();

        if ($spammer && $spammer->status === Spammer::STATUS_BLOCKED) {
            return; // Identitas sudah terkunci permanen — strike tidak menumpuk.
        }

        if (! $spammer) {
            // Strike pertama: baris watchlist (belum memblokir apa pun). Hitungan
            // purge di kolom sendiri — TIDAK menumpuk dengan unblock_count (angka
            // buka-blokir admin, PRD 10.4).
            Spammer::create([
                'email' => $email !== '' ? $email : null,
                'no_hp' => $noHp !== '' ? $noHp : null,
                'reason' => Spammer::REASON_NO_PURCHASE_3X,
                'status' => Spammer::STATUS_WATCHLIST,
                'unblock_count' => 0,
                'purge_strikes' => 1,
            ]);

            return;
        }

        $spammer->increment('purge_strikes');
        $spammer->refresh();

        if ($spammer->purge_strikes >= Spammer::MAX_PURGE_STRIKES) {
            $spammer->forceFill([
                'status' => Spammer::STATUS_BLOCKED,
                'banned_at' => now(),
            ])->save();

            app(AdminNotificationService::class)->notify(
                'spammer_baru',
                'Spammer permanen (3x purge Sócio tanpa order): '.($spammer->email ?: $spammer->no_hp),
                '/office/spammers'
            );
        }
    }
}
