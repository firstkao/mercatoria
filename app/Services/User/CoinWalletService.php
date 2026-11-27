<?php

namespace App\Services\User;

use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\Order;
use App\Models\User;
use App\Services\Seo\Ga4EventService;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class CoinWalletService
{
    /**
     * Potong saldo koin untuk order (PRD 9.3: langsung terpotong saat "Buat Pesanan").
     * Wajib dipanggil di dalam DB::transaction — lockForUpdate menjamin
     * dua checkout serentak tidak memakai saldo yang sama.
     */
    public function debitForOrder(User $user, int $amount, Order $order): CoinTransaction
    {
        $coin = Coin::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (! $coin || $coin->balance < $amount) {
            throw ValidationException::withMessages([
                'coin_amount' => 'Saldo koin tidak cukup.',
            ]);
        }

        $coin->decrement('balance', $amount);

        $transaction = CoinTransaction::create([
            'user_id' => $user->id,
            'order_id' => $order->id,
            'type' => CoinTransaction::TYPE_USED_AT_CHECKOUT,
            'amount' => -$amount,
            'balance_after' => $coin->fresh()->balance,
        ]);

        // PRD 38: koin dipakai di checkout.
        app(Ga4EventService::class)->track('coin_used', [
            'amount' => $amount,
            'no_order' => $order->no_order,
        ]);

        return $transaction;
    }

    /**
     * Tambah saldo koin (PRD 9.2). lockForUpdate + saldo setelah transaksi
     * dihitung dari row yang sama — dua kredit serentak tidak korup.
     *
     * expired_at = 1 tahun sejak didapat (PRD 9.3), kecuali pemanggil
     * menentukan sendiri — refund memakainya untuk mempertahankan masa
     * berlaku asli koin yang dikembalikan (PRD 9.3).
     */
    public function credit(
        User $user,
        int $amount,
        ?Order $order,
        string $type,
        ?string $note = null,
        ?CarbonInterface $expiredAt = null,
    ): CoinTransaction {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Nominal koin harus positif.');
        }

        $coin = Coin::query()
            ->where('user_id', $user->id)
            ->lockForUpdate()
            ->first();

        if (! $coin) {
            $coin = Coin::create(['user_id' => $user->id, 'balance' => 0]);
        }

        $coin->increment('balance', $amount);

        $transaction = CoinTransaction::create([
            'user_id' => $user->id,
            'order_id' => $order?->id,
            'type' => $type,
            'amount' => $amount,
            'balance_after' => $coin->fresh()->balance,
            'expired_at' => $expiredAt ?? now()->addDays((int) setting('coin_expiry_days', 365)),
            'note' => $note,
        ]);

        // PRD 43: koin bertambah → bell ke /profile/koin
        app(UserNotificationService::class)->notify(
            $user,
            'coin_earned',
            'Koin bertambah +'.number_format($amount, 0, ',', '.'),
            '/profile/koin'
        );

        // PRD 38: koin didapat (dari konteks web; cron dibuang otomatis di track()).
        app(Ga4EventService::class)->track('coin_earned', [
            'amount' => $amount,
            'type' => $type,
        ]);

        return $transaction;
    }
}
