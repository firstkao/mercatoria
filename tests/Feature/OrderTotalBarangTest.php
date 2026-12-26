<?php

use App\Models\Order;

/**
 * "Total Harga Barang" harus berarti HARGA BARANG saja.
 *
 * Kolom `orders.total` sengaja bukan harga barang: ShippingCalculatorService
 * menambah ongkir dan premi asuransi ke dalamnya (kurir harus dibayar penuh,
 * jadi keduanya ikut jadi dasar DP dan fee QRIS). Setiap layar yang menulis
 * "Total Harga Barang" wajib memakai Order::totalBarang() — kalau memakai
 * `total`, ongkir dan asuransi diam-diam tercampur ke harga barang yang dibeli.
 */
function orderDenganOngkir(float $subtotal = 255000, float $diskon = 0, float $ongkir = 25000, float $asuransi = 5000): Order
{
    [, $order] = placeTestOrder();

    // Angka yang sama dengan hasil calculateCheckoutTotal: barang + kirim + premi.
    $order->forceFill([
        'subtotal' => $subtotal,
        'discount_amount' => $diskon,
        'shipping_cost' => $ongkir,
        'insurance_cost' => $asuransi,
        'total' => max(0, $subtotal - $diskon) + $ongkir + $asuransi,
    ])->save();

    return $order->refresh();
}

test('totalBarang hanya menghitung harga barang dikurangi diskon', function () {
    $order = orderDenganOngkir(subtotal: 255000, diskon: 5000, ongkir: 25000, asuransi: 5000);

    expect($order->totalBarang())->toBe(250000.0)
        // `total` tetap arti lamanya: barang + ongkir + asuransi.
        ->and((float) $order->total)->toBe(280000.0);
});

test('totalBarang tidak pernah negatif walau diskon melebihi subtotal', function () {
    $order = orderDenganOngkir(subtotal: 100000, diskon: 150000, ongkir: 0, asuransi: 0);

    expect($order->totalBarang())->toBe(0.0);
});

test('halaman pesanan menulis harga barang saja di Total Harga Barang', function () {
    $order = orderDenganOngkir();

    $html = $this->actingAs($order->user)
        ->get(route('orders.show', $order->no_order))
        ->assertOk()
        ->getContent();

    // Baris harga barang = Rp 255.000, bukan Rp 280.000 (barang + kirim + premi).
    expect($html)->toMatch('/Total Harga Barang<\/dt><dd>Rp 255\.000<\/dd>/')
        // Ongkir & premi tetap punya barisnya sendiri, tidak hilang.
        ->and($html)->toContain('Ongkir')
        ->and($html)->toContain('Rp 25.000')
        ->and($html)->toContain('Asuransi Pengiriman')
        ->and($html)->toContain('Rp 5.000');
});

test('email konfirmasi pesanan menulis harga barang saja di Total Harga Barang', function () {
    $order = orderDenganOngkir();

    $html = view('emails.order-created', [
        'order' => $order,
        'link' => route('orders.show', $order->no_order),
    ])->render();

    expect($html)->toMatch('/Total Harga Barang<\/td>\s*<td align="right"[^>]*>Rp 255\.000<\/td>/')
        ->and($html)->not->toContain('>Rp 280.000<');
});
