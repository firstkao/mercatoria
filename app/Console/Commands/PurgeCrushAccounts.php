<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\User\UserNotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeCrushAccounts extends Command
{
    protected $signature = 'user:purge-crush';

    protected $description = 'Hard delete akun Crush > 30 hari sejak verifikasi email tanpa order (PRD 7.10)';

    public function handle(UserNotificationService $notifications): int
    {
        // PRD 7.8: notif H-7 di hari ke-23 sejak verifikasi email.
        // Audit run-5: akun Sócio (role masih crush) DIKECUALIKAN dari purge crush —
        // siklus hidup mereka diatur reseller:purge-inactive (30 hari sejak daftar,
        // berbeda jam & bisa di-reset admin saat diaktifkan ulang); purge crush
        // tidak boleh menghapus diam-diam Sócio aktif yang baru di-reset adminnya.
        $exceptSocio = fn ($q) => $q->whereIn('reseller_status', ['pending', 'aktif', 'ditangguhkan']);

        User::query()
            ->where('role', User::ROLE_CRUSH)
            ->whereDate('email_verified_at', now()->subDays(23)->toDateString())
            ->whereDoesntHave('orders')
            ->whereDoesntHave('customer', $exceptSocio)
            ->each(fn (User $user) => $notifications->notify($user, 'state_warning', 'Akun kamu akan dihapus 7 hari lagi. Yuk order sebelum hilang!', '/dashboard'));

        // Akun dengan order apa pun (termasuk Menunggu Pembayaran / Ditahan) tidak pernah dihapus.
        // (temuan audit run-1 purge-crush-accounts-order-cascade-race: SELECT tanpa guard
        // + delete terpisah bisa menghapus order yang kebarebaran dibuat — baris user
        // kini dikunci dan whereDoesntHave di-re-check di dalam transaksi yang sama,
        // sehingga checkout yang menyentuh user itu serialisasi dulu atau gagal FK,
        // tidak pernah terkaskade dihapus diam-diam).
        $count = 0;

        User::query()
            ->where('role', User::ROLE_CRUSH)
            ->whereNotNull('email_verified_at')
            ->where('email_verified_at', '<=', now()->subDays(30))
            ->whereDoesntHave('orders')
            ->whereDoesntHave('customer', $exceptSocio)
            ->each(function (User $user) use (&$count, $exceptSocio): void {
                DB::transaction(function () use ($user, &$count, $exceptSocio): void {
                    $locked = User::query()
                        ->whereKey($user->id)
                        ->where('role', User::ROLE_CRUSH)
                        ->whereDoesntHave('orders')
                        ->whereDoesntHave('customer', $exceptSocio)
                        ->lockForUpdate()
                        ->first();

                    if (! $locked) {
                        return; // Baru saja dapat order / bukan crush lagi — biarkan hidup.
                    }

                    $locked->delete();
                    $count++;
                });
            });

        $this->info("{$count} akun Crush dihapus.");

        return self::SUCCESS;
    }
}
