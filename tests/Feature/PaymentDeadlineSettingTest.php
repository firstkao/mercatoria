<?php

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

// setting() menyimpan hasilnya di cache 'file' yang bertahan lintas test dalam satu
// proses. Tanpa pembersihan, nilai yang diubah satu test bocor ke test berikutnya.
afterEach(function () {
    Cache::forget('app_settings_all');
});

test('order baru memakai tenggat 24 jam dari setting default', function () {
    [, $order] = placeTestOrder();

    expect($order->created_at->diffInHours($order->payment_deadline_at))->toEqual(24.0);
});

test('nilai setting dibaca sebagai jam, bukan hari', function () {
    Setting::query()->updateOrCreate(
        ['key' => 'payment_deadline_hours'],
        ['value' => '7', 'type' => 'int', 'group' => 'pricing']
    );

    Cache::forget('app_settings_all');

    [, $order] = placeTestOrder();

    // 7 berarti 7 jam. Kalau kode berubah jadi addDays, angka ini jadi 168.
    expect($order->created_at->diffInHours($order->payment_deadline_at))->toEqual(7.0);
});

test('order belum expire di jam ke-23, expire setelah jam ke-25', function () {
    [, $order] = placeTestOrder();

    $this->travel(23)->hours();
    $this->artisan('orders:expire-unpaid')->assertSuccessful();

    expect($order->fresh()->status)->toBe('menunggu_pembayaran');

    $this->travel(2)->hours();
    $this->artisan('orders:expire-unpaid')->assertSuccessful();

    expect($order->fresh()->status)->toBe('pembayaran_gagal');
});

test('tenggat di-reset ke 24 jam saat bukti ditolak admin', function () {
    [$user, $order] = placeTestOrder();
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    $payment = $order->payments()->firstOrFail();

    $this->travel(3)->hours();
    $this->flushSession();

    $this->actingAs($admin)->post(route('office.payments.reject', [$order->no_order, $payment->id]), [
        'reason' => 'Nominal tidak sesuai',
    ]);

    $order = $order->fresh();

    expect($order->status)->toBe('menunggu_pembayaran')
        ->and((int) round(now()->diffInHours($order->payment_deadline_at)))->toBe(24);
});
