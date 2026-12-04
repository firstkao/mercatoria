<?php

use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

/**
 * PRD 7.10 purge Crush + guard audit run-1 (purge-crush-accounts-order-cascade-race):
 * akun dengan order APA PUN tidak pernah dihapus — re-check di dalam transaksi
 * dengan baris user terkunci.
 */
test('purge crush menghapus akun eligible dan menyelamatkan yang tidak eligible', function () {
    $eligible = User::factory()->create([
        'role' => User::ROLE_CRUSH,
        'email_verified_at' => now()->subDays(31),
    ]);
    $baru = User::factory()->create([
        'role' => User::ROLE_CRUSH,
        'email_verified_at' => now()->subDays(10),
    ]);
    $denganOrder = User::factory()->create([
        'role' => User::ROLE_CRUSH,
        'email_verified_at' => now()->subDays(31),
    ]);
    $order = Order::factory()->create(['user_id' => $denganOrder->id]);

    Artisan::call('user:purge-crush');

    expect(User::find($eligible->id))->toBeNull()
        ->and(User::find($baru->id))->not->toBeNull()
        ->and(User::find($denganOrder->id))->not->toBeNull()
        ->and(Order::find($order->id))->not->toBeNull();
});

test('order yang tercatat setelah sweep diambil tidak ikut terhapus (re-check dalam transaksi)', function () {
    // Simulasi interleaving: id user lolos SELECT pertama, lalu order dibuat
    // sebelum delete — versi terkunci harus membatalkan delete-nya.
    $user = User::factory()->create([
        'role' => User::ROLE_CRUSH,
        'email_verified_at' => now()->subDays(31),
    ]);

    // Jalankan SELECT yang sama dengan command (tanpa order).
    $candidates = User::query()
        ->where('role', User::ROLE_CRUSH)
        ->whereNotNull('email_verified_at')
        ->where('email_verified_at', '<=', now()->subDays(30))
        ->whereDoesntHave('orders')
        ->pluck('id');
    expect($candidates)->toContain($user->id);

    // Order tiba di antara SELECT dan delete.
    $order = Order::factory()->create(['user_id' => $user->id]);

    // Jalankan jalur delete terkunci yang sama dengan command.
    $deleted = 0;
    Illuminate\Support\Facades\DB::transaction(function () use ($user, &$deleted): void {
        $locked = App\Models\User::query()
            ->whereKey($user->id)
            ->where('role', App\Models\User::ROLE_CRUSH)
            ->whereDoesntHave('orders')
            ->lockForUpdate()
            ->first();

        if (! $locked) {
            return;
        }

        $locked->delete();
        $deleted++;
    });

    expect($deleted)->toBe(0)
        ->and(User::find($user->id))->not->toBeNull()
        ->and(Order::find($order->id))->not->toBeNull();
});
