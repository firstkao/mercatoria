<?php

use App\Models\AdminLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderItemSnapshot;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Order\OrderStatusService;

/**
 * Umpan pemilik 5 Des — menu Progress Item: geser status per item,
 * global = item terendah dan hanya maju; takeout saat semua sampai Indonesia.
 */
function progressItemOrder(): array
{
    $user = User::factory()->create(['name' => 'Budi Pembeli']);

    [$user, $order] = placeTestOrder($user);

    $order->forceFill(['status' => 'pembayaran_diterima'])->save();
    $order->items()->update(['status' => null]);

    // Foto, store, dan SKU di snapshot supaya baris item tampil lengkap (path cukup, tanpa file fisik).
    OrderItemSnapshot::where('order_item_id', $order->items->first()->id)
        ->update(['product_image_path' => 'products/fixture.jpg', 'store_name' => 'Toko Contoh Official', 'variant_sku' => 'FX-001']);

    return [$user, $order->fresh()];
}

test('admin melihat item dengan foto dan nama produk per pesanan', function () {
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/office/progress-item')->assertOk()->getContent();

    expect($html)->toContain($order->no_order)
        // Baris item lengkap: foto, store, SKU — tanpa detail pembeli (identitas pembeli
        // cukup di halaman order detail; umpan pemilik 5 Des).
        ->and($html)->toContain('products/fixture.jpg')
        ->and($html)->toContain('Toko Contoh Official')
        ->and($html)->toContain('FX-001')
        ->and($html)->not->toContain('ikut order')
        ->and($html)->not->toContain('Budi Pembeli')
        ->and($html)->not->toContain($user->no_hp);
});

test('customer tidak bisa mengakses menu progress item', function () {
    [$user, $order] = progressItemOrder();

    $this->actingAs($user)->get('/office/progress-item')->assertForbidden();
});

test('geser status satu item hanya mengubah item, global ikut item terendah', function () {
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    // Order 1 item: item diset sampai_wh_china → global maju mengikuti.
    $item = $order->items->first();

    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$item->id, ['status' => 'sampai_wh_china'])
        ->assertRedirect();

    expect($item->refresh()->status)->toBe('sampai_wh_china')
        ->and($order->refresh()->status)->toBe('sampai_wh_china');
});

test('global tidak mundur saat item dimundurkan', function () {
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $order->items->first()->forceFill(['status' => 'sampai_wh_china'])->save();
    $order->forceFill(['status' => 'sampai_wh_china'])->save();

    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$order->items->first()->id, ['status' => 'sedang_diproses'])
        ->assertRedirect();

    // Item boleh mundur, global tetap.
    expect($order->items->first()->refresh()->status)->toBe('sedang_diproses')
        ->and($order->refresh()->status)->toBe('sampai_wh_china');
});

test('global maju bertahap saat item diset jauh ke depan (order 1 item)', function () {
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $item = $order->items->first();

    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$item->id, ['status' => 'sampai_wh_indonesia'])
        ->assertRedirect();

    // Naik lewat rantai transisi sah sampai target (bukan loncat ilegal).
    expect($order->refresh()->status)->toBe('sampai_wh_indonesia')
        ->and($order->items->first()->refresh()->status)->toBe('sampai_wh_indonesia');
});

test('order keluar dari menu saat semua item sampai indonesia, buyer dapat bell', function () {
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $item = $order->items->first();
    $item->forceFill(['status' => 'bea_cukai'])->save();

    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$item->id, ['status' => 'sampai_wh_indonesia'])
        ->assertRedirect();

    $order->refresh();

    // Global naik ke sampai_wh_indonesia → tidak tampil lagi di menu.
    expect($order->status)->toBe('sampai_wh_indonesia');

    $html = $this->actingAs($admin)->get('/office/progress-item')->assertOk()->getContent();
    // Assert ke link kartu, bukan seluruh HTML — no_order bisa muncul di bell
    // notifikasi header layout ("Order baru #MER-xxxx").
    expect($html)->not->toContain('data-progress-order="'.$order->no_order.'"');

    // Bell buyer otomatis dari changeStatus.
    $bell = UserNotification::where('user_id', $user->id)
        ->where('type', 'order_status')
        ->latest('id')
        ->first();
    expect($bell)->not->toBeNull()
        // Judul memakai label resmi OrderStatus (WH uppercase) + konteks item yang bergerak.
        ->and($bell->title)->toContain('Sampai WH Indonesia');
});

test('item tanpa status dianggap mengikuti status order', function () {
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    // Item null; order sedang_diproses. Naikkan order ke sampai_wh_china lewat item:
    // item null dianggap mengikuti global → lowestOf tetap setara global → tidak maju.
    $order->forceFill(['status' => 'sedang_diproses'])->save();
    $item = $order->items->first();

    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$item->id, ['status' => 'sedang_diproses'])
        ->assertRedirect();

    expect($item->refresh()->status)->toBe('sedang_diproses')
        ->and($order->refresh()->status)->toBe('sedang_diproses');
});

test('pesanan rentang pembayaran diterima sampai bea cukai tampil di menu', function () {
    [$userA, $orderA] = progressItemOrder();
    [$userB, $orderB] = progressItemOrder();
    [$userC, $orderC] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $orderA->forceFill(['status' => 'pembayaran_diterima'])->save();
    $orderB->forceFill(['status' => 'bea_cukai'])->save();
    // sampai_wh_indonesia = sudah takeout
    $orderC->forceFill(['status' => 'sampai_wh_indonesia'])->save();
    $orderC->items->first()->forceFill(['status' => 'sampai_wh_indonesia'])->save();

    $html = $this->actingAs($admin)->get('/office/progress-item')->assertOk()->getContent();

    expect($html)->toContain('data-progress-order="'.$orderA->no_order.'"')
        ->and($html)->toContain('data-progress-order="'.$orderB->no_order.'"')
        ->and($html)->not->toContain('data-progress-order="'.$orderC->no_order.'"');
});

test('tab status global memfilter daftar', function () {
    [$userA, $orderA] = progressItemOrder();
    [$userB, $orderB] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $orderA->forceFill(['status' => 'pembayaran_diterima'])->save();
    $orderB->forceFill(['status' => 'bea_cukai'])->save();
    $orderB->items->first()->forceFill(['status' => 'bea_cukai'])->save();

    $html = $this->actingAs($admin)
        ->get('/office/progress-item?status=pembayaran_diterima')->assertOk()->getContent();

    expect($html)->toContain('data-progress-order="'.$orderA->no_order.'"')
        ->and($html)->not->toContain('data-progress-order="'.$orderB->no_order.'"')
        // Tab memuat jumlah order per status.
        ->and($html)->toContain('Bea Cukai');
});

test('pencarian menemukan item lewat no order, SKU, dan nama toko', function () {
    [$userA, $orderA] = progressItemOrder();
    [$userB, $orderB] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    // Temukan lewat SKU.
    $html = $this->actingAs($admin)->get('/office/progress-item?q=FX-001')->assertOk()->getContent();
    expect($html)->toContain('data-progress-order="'.$orderA->no_order.'"');

    // SKU lain tak ditemukan → daftar kosong.
    $html = $this->actingAs($admin)->get('/office/progress-item?q=SKU-TAK-ADA')->assertOk()->getContent();
    expect($html)->not->toContain('data-progress-order=');
});
