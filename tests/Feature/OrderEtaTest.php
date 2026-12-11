<?php

use App\Models\OrderStatusLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Umpan pemilik 11 Des: estimasi tiba barang preorder di halaman order user.
 *  Dihitung sejak pesanan PERTAMA kali masuk "Sedang Diproses" + total hari tunggu
 *  (setting preorder_eta_hari, default 245 = pre-order official ± 200 + kirim ± 45)
 *  — tanpa kolom DB baru. */

function etaSetting(int $hari): void
{
    Setting::updateOrCreate(
        ['key' => 'preorder_eta_hari'],
        ['value' => (string) $hari, 'type' => 'int', 'group' => 'order', 'description' => 'test'],
    );

    cache()->forget('app_settings_all');
}

function etaLogProses($order, string $tanggal): void
{
    $log = new OrderStatusLog([
        'order_id' => $order->id,
        'status' => 'sedang_diproses',
        'changed_by' => 'admin',
        'kind' => 'status',
    ]);
    $log->created_at = $log->updated_at = Carbon::parse($tanggal);
    $log->save();
}

test('estimasi tiba muncul di detail order sejak masuk sedang diproses (default 245 hari)', function () {
    etaSetting(245);
    [$user, $order] = placeTestOrder();
    etaLogProses($order, '2026-12-11 10:00:00');

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    // 11 Des + 245 hari = 13 Agustus 2027 (total: pre-order official + kirim CN→ID).
    expect($html)->toContain('Estimasi kedatangan barang')
        ->and($html)->toContain('13 Agustus 2027')
        ->and($html)->toContain('245 hari');
});

test('estimasi memakai PEMPROSESAN PERTAMA bila statusnya bolak-balik', function () {
    etaSetting(245);
    [$user, $order] = placeTestOrder();
    etaLogProses($order, '2026-12-01 10:00:00');
    etaLogProses($order, '2026-12-20 10:00:00'); // mundur-naik lagi — tetap yang pertama

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    // 1 Des + 245 hari = 3 Agustus 2027; 20 Des + 245 = 14 Agustus (tidak boleh muncul).
    expect($html)->toContain('3 Agustus 2027')->and($html)->not->toContain('14 Agustus 2027');
});

test('belum ada estimasi sebelum pesanan masuk sedang diproses', function () {
    etaSetting(245);
    [$user, $order] = placeTestOrder();

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    expect($html)->not->toContain('Estimasi kedatangan barang');
});

test('estimasi bisa dimatikan lewat setting preorder_eta_hari = 0', function () {
    etaSetting(0);
    [$user, $order] = placeTestOrder();
    etaLogProses($order, '2026-12-11 10:00:00');

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    expect($html)->not->toContain('Estimasi kedatangan barang');
});

test('estimasi mengikuti setting hari kustom (300 hari)', function () {
    etaSetting(300);
    [$user, $order] = placeTestOrder();
    etaLogProses($order, '2026-12-11 10:00:00');

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    // 11 Des + 300 hari = 7 Oktober 2027.
    expect($html)->toContain('7 Oktober 2027')->and($html)->toContain('300 hari');
});

test('pesanan INJECT (status tulis langsung, tanpa log) tetap dapat estimasi dari tanggal order', function () {
    etaSetting(245);
    [$user, $order] = placeTestOrder();
    // Ala inject: status ditulis langsung tanpa lewat OrderStatusService → tanpa log status.
    $order->forceFill(['status' => 'sedang_diproses', 'created_at' => '2026-12-01 10:00:00'])->save();

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    // 1 Des + 245 hari = 3 Agustus 2027 — titik hitung = tanggal order (bisa historis).
    expect($html)->toContain('Estimasi kedatangan barang')
        ->and($html)->toContain('3 Agustus 2027');
});

test('pesanan inject dengan status BUKAN sedang diproses tetap tanpa estimasi', function () {
    etaSetting(245);
    [$user, $order] = placeTestOrder();
    $order->forceFill(['status' => 'dikirim_ke_indonesia', 'created_at' => '2026-12-01 10:00:00'])->save();

    $html = $this->actingAs($user)->get('/profile/orders/'.$order->no_order)->assertOk()->getContent();

    expect($html)->not->toContain('Estimasi kedatangan barang');
});
