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

test('dua move item berurutan menghasilkan dua event terpisah (nama & badge tidak tertukar)', function () {
    // Regresi bug 6 Des: move item A lalu item B tanpa status row di antaranya
    // dulu dianggap double-submit oleh recordEvent — event item A dipakai ulang
    // dan ditimpa status item B (nama produk & badge jadi milik item yang salah).
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $first = $order->items->first();
    $firstName = $first->snapshot->product_name;

    // Item kedua dengan nama snapshot lain.
    $second = OrderItem::create(['order_id' => $order->id, 'qty' => 1]);
    OrderItemSnapshot::create([
        'order_item_id' => $second->id,
        'product_name' => 'Album Kedua Beda Nama',
        'product_sku' => 'SKU-KEDUA',
        'base_price' => 205000,
        'final_price' => 205000,
        'subtotal' => 205000,
        'qty' => 1,
        'snapshot_at' => now(),
    ]);
    $order->refresh();

    // Move item pertama, lalu item kedua — tanpa status row global di antaranya
    // (item pertama maju sampai bea_cukai; item kedua mengikuti, global tetap).
    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$first->id, ['status' => 'bea_cukai'])
        ->assertRedirect();
    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$second->id, ['status' => 'bea_cukai'])
        ->assertRedirect();

    $events = App\Models\OrderStatusLog::query()
        ->where('order_id', $order->id)
        ->where('kind', App\Models\OrderStatusLog::KIND_EVENT)
        ->where('code', App\Models\OrderStatusLog::CODE_ITEM_STATUS)
        ->orderBy('id')
        ->get();

    expect($events)->toHaveCount(2)
        ->and($events[0]->note)->toBe($firstName)
        ->and($events[0]->status)->toBe('bea_cukai')
        ->and($events[1]->note)->toBe('Album Kedua Beda Nama')
        ->and($events[1]->status)->toBe('bea_cukai');
});

test('bulk update: dua item satu order berubah bersama, event per item, bell digroup', function () {
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $first = $order->items->first();
    $firstName = $first->snapshot->product_name;

    $second = OrderItem::create(['order_id' => $order->id, 'qty' => 1]);
    OrderItemSnapshot::create([
        'order_item_id' => $second->id,
        'product_name' => 'Album Kedua Beda Nama',
        'product_sku' => 'SKU-KEDUA',
        'base_price' => 205000,
        'final_price' => 205000,
        'subtotal' => 205000,
        'qty' => 1,
        'snapshot_at' => now(),
    ]);
    $order->refresh();

    $this->actingAs($admin)
        ->post('/office/progress-item/items/bulk', [
            'item_ids' => [$first->id, $second->id],
            'status' => 'bea_cukai',
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    expect($first->refresh()->status)->toBe('bea_cukai')
        ->and($second->refresh()->status)->toBe('bea_cukai');

    // Dua event timeline terpisah, note per item benar (bukan event tertimpa).
    $events = App\Models\OrderStatusLog::query()
        ->where('order_id', $order->id)
        ->where('kind', App\Models\OrderStatusLog::KIND_EVENT)
        ->where('code', App\Models\OrderStatusLog::CODE_ITEM_STATUS)
        ->orderBy('id')
        ->get();
    expect($events)->toHaveCount(2)
        ->and($events[0]->note)->toBe($firstName)
        ->and($events[1]->note)->toBe('Album Kedua Beda Nama');

    // Bell digroup: satu bell per order, daftar nama item.
    $bells = App\Models\UserNotification::where('user_id', $user->id)
        ->where('type', 'order_status')
        ->orderBy('id')
        ->get();
    $grouped = $bells->first(fn ($bell) => str_contains($bell->title, $firstName) && str_contains($bell->title, 'Album Kedua Beda Nama'));
    expect($grouped)->not->toBeNull();
});

test('bulk update lintas pesanan: global tiap pesanan ikut tersinkron', function () {
    [$userA, $orderA] = progressItemOrder();
    [$userB, $orderB] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $orderA->forceFill(['status' => 'sedang_diproses'])->save();
    $orderB->forceFill(['status' => 'sedang_diproses'])->save();
    $orderA->items()->update(['status' => null]);
    $orderB->items()->update(['status' => null]);

    $this->actingAs($admin)
        ->post('/office/progress-item/items/bulk', [
            'item_ids' => [$orderA->items->first()->id, $orderB->items->first()->id],
            'status' => 'sampai_wh_china',
        ])
        ->assertRedirect();

    expect($orderA->items->first()->refresh()->status)->toBe('sampai_wh_china')
        ->and($orderA->refresh()->status)->toBe('sampai_wh_china')
        ->and($orderB->items->first()->refresh()->status)->toBe('sampai_wh_china')
        ->and($orderB->refresh()->status)->toBe('sampai_wh_china');
});

test('bulk menolak item dari pesanan di luar rentang menu (sudah selesai/refund)', function () {
    [$user, $order] = progressItemOrder();
    $admin = User::factory()->admin()->create();

    $order->forceFill(['status' => 'sampai_wh_indonesia'])->save();
    $order->items()->update(['status' => 'sampai_wh_indonesia']);

    $this->actingAs($admin)
        ->post('/office/progress-item/items/bulk', [
            'item_ids' => [$order->items->first()->id],
            'status' => 'sedang_diproses',
        ])
        ->assertSessionHasErrors('item_ids');

    expect($order->items->first()->refresh()->status)->toBe('sampai_wh_indonesia');
});
