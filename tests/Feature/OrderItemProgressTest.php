<?php

use App\Models\OrderItem;
use App\Models\OrderItemSnapshot;
use App\Models\User;

/** Order 1 item di stage pembayaran_diterima — bahan mentah fixture per test. */
function orderProgressFixture(): array
{
    [$user, $order] = placeTestOrder();
    $order->forceFill(['status' => 'pembayaran_diterima'])->save();

    return [$user, $order];
}

/**
 * Status per item di halaman order user — pasangan menu admin Progress Item:
 * tiap baris item punya kolom Status sendiri (null = ikut status pesanan, tanpa
 * catatan tambahan), dan berubah otomatis saat admin menggeser dari menu Progress Item.
 */
test('baris item dengan status eksplisit menampilkan chip statusnya sendiri', function () {
    [$user, $order] = orderProgressFixture();
    $order->items->first()->forceFill(['status' => 'sampai_wh_china'])->save();

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    // Chip item = satu-satunya tempat label ini muncul (header & timeline masih
    // menampilkan status order global, bukan status item).
    expect($html)->toContain('Sampai WH China')
        ->and(substr_count($html, 'data-label="Status"'))->toBe(1)
        // Tanpa section/tab terpisah dan tanpa catatan "ikut pesanan" (umpan pemilik).
        ->and($html)->not->toContain('Progres Item')
        ->and($html)->not->toContain('Mengikuti pesanan');
});

test('item tanpa status eksplisit memakai status pesanan sebagai chip-nya', function () {
    [$user, $order] = orderProgressFixture();
    $order->items->first()->forceFill(['status' => 'sampai_wh_china'])->save();

    $first = $order->items->first();
    $second = OrderItem::create([
        'order_id' => $order->id,
        'product_id' => $first->product_id,
        'variant_id' => $first->variant_id,
        'qty' => 1,
        'refunded_qty' => 0,
    ]);
    OrderItemSnapshot::create([
        'order_item_id' => $second->id,
        'product_name' => 'Item Kedua Fixture',
        'product_sku' => $first->snapshot->product_sku,
        'base_price' => 250000,
        'final_price' => 250000,
        'qty' => 1,
        'subtotal' => 250000,
        'snapshot_at' => now(),
    ]);

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    expect($html)->toContain('Item Kedua Fixture')
        // 2 baris item = 2 chip status, tanpa teks "Mengikuti pesanan".
        ->and(substr_count($html, 'data-label="Status"'))->toBe(2)
        ->and($html)->not->toContain('Mengikuti pesanan');
});

test('geser status item dari admin langsung berubah di halaman order user', function () {
    [$user, $order] = orderProgressFixture();
    $admin = User::factory()->admin()->create();
    $item = $order->items->first();

    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$item->id, ['status' => 'bea_cukai'])
        ->assertRedirect();

    // Middleware auth.session menyimpan password_hash admin di session — lupakan
    // supaya actingAs($user) berikutnya tidak dianggap ganti password lalu di-logout.
    session()->forget('password_hash_web');

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    expect($html)->toContain('Bea Cukai');
});

test('baris item_status legacy tanpa kolom status tetap tampil tanpa error (jadi cabang)', function () {
    [$user, $order] = orderProgressFixture();

    // Simulasi baris lama versi pertama: status disimpan di kalimat note, kolom status null.
    \App\Models\OrderStatusLog::create([
        'order_id' => $order->id,
        'kind' => \App\Models\OrderStatusLog::KIND_EVENT,
        'code' => \App\Models\OrderStatusLog::CODE_ITEM_STATUS,
        'label' => 'Item Ada Pergerakan',
        'status' => null,
        'changed_by' => 'admin',
        'note' => 'Item Placeat Earum Magnam kini Dikirim ke Indonesia',
    ]);

    $admin = User::factory()->admin()->create();
    $html = $this->actingAs($admin)->get('/office/orders/'.$order->no_order)->assertOk()->getContent();

    // Desain cabang (umpan pemilik 6 Des): baris item jadi cabang — judul cabang
    // = nama produk, isi cabang pecahan "Item X kini Y" tanpa label baris lama.
    expect($html)->toContain('Item Placeat Earum Magnam')
        ->and($html)->toContain('Dikirim ke Indonesia')
        ->and($html)->toContain('is-branch');
});

test('pergerakan item tercatat sebagai cabang di riwayat status user dan admin', function () {
    [$user, $order] = orderProgressFixture();
    $admin = User::factory()->admin()->create();
    $item = $order->items->first();

    $this->actingAs($admin)
        ->post('/office/progress-item/items/'.$item->id, ['status' => 'bea_cukai'])
        ->assertRedirect();

    // Cabang di Riwayat Status halaman user: judul cabang = nama produk + badge status.
    session()->forget('password_hash_web');
    $htmlUser = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();
    expect($htmlUser)->toContain('is-branch')
        ->and($htmlUser)->toContain($item->snapshot->product_name)
        ->and($htmlUser)->toContain('Bea Cukai');

    // Sama di halaman detail order admin.
    session()->forget('password_hash_web');
    $htmlAdmin = $this->actingAs($admin)->get('/office/orders/'.$order->no_order)->assertOk()->getContent();
    expect($htmlAdmin)->toContain('is-branch')
        ->and($htmlAdmin)->toContain($item->snapshot->product_name)
        ->and($htmlAdmin)->toContain('Bea Cukai');
});
