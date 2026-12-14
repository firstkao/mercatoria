<?php

use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;

/**
 * Audit UI batch: tombol WA kontekstual (PRD 18.2), invoice badge + fee CO
 * (PRD 18.7), bell admin bisa diklik (#26), warning jumlah order saat hapus
 * produk (PRD 13.5), dan modal konfirmasi tanpa confirm() browser (PRD 30).
 */
function createPaidOrder(User $user, string $status): Order
{
    [, $order] = placeTestOrder($user);
    $order->update(['status' => $status]);

    return $order;
}
test('admin melihat tombol WA kontekstual saat barang sampai WH Indonesia (PRD 18.2)', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create(['no_hp' => '081234567890']);
    $order = createPaidOrder($customer, OrderStatus::SampaiWhIndonesia->value);

    $html = $this->actingAs($admin)->get("/office/orders/{$order->no_order}")->getContent();

    expect($html)->toContain('wa.me/6281234567890')
        ->toContain('WA: Barang Sampai WH Indonesia');
});

test('tombol WA reminder muncul saat menunggu pelunasan & pengambilan', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create(['no_hp' => '081234567890']);
    $order = createPaidOrder($customer, OrderStatus::MenungguPelunasanPengambilan->value);

    $html = $this->actingAs($admin)->get("/office/orders/{$order->no_order}")->getContent();

    expect($html)->toContain('WA: Reminder Pelunasan')
        // tanpa tombol sampai-WH
        ->not->toContain('WA: Barang Sampai WH Indonesia');
});

test('tanpa tombol WA saat status tidak relevan', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create(['no_hp' => '081234567890']);
    $order = createPaidOrder($customer, OrderStatus::Selesai->value);

    $html = $this->actingAs($admin)->get("/office/orders/{$order->no_order}")->getContent();

    expect($html)->not->toContain('wa.me/');
});

test('tanpa nomor HP = tanpa tombol WA, tanpa error', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create(['no_hp' => '']);
    $order = createPaidOrder($customer, OrderStatus::SampaiWhIndonesia->value);

    $html = $this->actingAs($admin)->get("/office/orders/{$order->no_order}")->getContent();

    // Nama acak bisa ber-apostrof -> di HTML ter-escape; bandingkan versi e() (fix flaky-per-seed).
    expect($html)->not->toContain('wa.me/')
        ->and($html)->toContain(e($customer->name));
});

test('admin tidak melihat confirm() browser di form berbahaya (PRD 30)', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    $order = createPaidOrder($customer, OrderStatus::SampaiWhIndonesia->value);

    $html = $this->actingAs($admin)->get("/office/orders/{$order->no_order}")->getContent();

    expect($html)->toContain('data-confirm=')
        // confirm() browser tidak dipakai lagi
        ->not->toMatch('/onsubmit="return confirm\(/');
});

test('item bell admin dengan target_url bisa diklik (#26)', function () {
    $admin = User::factory()->admin()->create();

    app(AdminNotificationService::class)->notify(
        'splitbox_auto_open',
        'Kloter #2 SplitBox #1 dibuka otomatis',
        '/office/split-box-batches'
    );

    $html = $this->actingAs($admin)->get(route('office.dashboard'))->getContent();

    expect($html)->toContain('Kloter #2 SplitBox #1 dibuka otomatis')
        ->and(str_contains($html, '/office/split-box-batches'))->toBeTrue();
});

test('hapus produk menyertakan jumlah order di pesan konfirmasi (PRD 13.5)', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    $order = createPaidOrder($customer, OrderStatus::Selesai->value);
    $product = $order->items()->first()->product;

    $html = $this->actingAs($admin)->get('/office/products')->getContent();

    expect($html)->toContain('1 order memakai produk ini');
});
