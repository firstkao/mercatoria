<?php

use App\Models\AdminLog;
use App\Models\Cart;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart\CheckoutService;
use Illuminate\Support\Carbon;

/**
 * Label pengiriman (tempel di bungkusan) — dokumen terpisah dari packing list.
 * Alamat diambil dari snapshot order, bukan profil terkini.
 */
function placeLabelOrder(): Order
{
    $user = User::factory()->create([
        'name' => 'Budi Santoso',
        'alamat' => 'Jl. Melawai Raya No. 45, RT 03/RW 05',
        'no_hp' => '6281234567890',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'kode_pos' => '12160',
    ]);

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    return app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'manual',
        'courier' => 'jne',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
        'customer_note' => null,
    ]);
}

test('admin bisa unduh label pengiriman sebagai pdf', function () {
    $order = placeLabelOrder();
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('office.orders.shipping-label', $order->no_order));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload('label-'.$order->no_order.'.pdf');

    // PDF asli Dompdf selalu diawali signature %PDF.
    expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

test('label pengiriman tercatat di admin log', function () {
    $order = placeLabelOrder();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('office.orders.shipping-label', $order->no_order))->assertOk();

    $log = AdminLog::where('admin_id', $admin->id)->where('action', 'download_shipping_label')->first();

    expect($log)->not->toBeNull()
        ->and($log->model)->toBe('Order')
        ->and($log->model_id)->toBe($order->id);
});

test('label pengiriman mencetak alamat beku order dan nama kurir', function () {
    $order = placeLabelOrder();

    $html = view('admin.orders.shipping-label', ['order' => $order->load(['items.snapshot', 'user'])])->render();

    expect($html)->toContain('Budi Santoso')
        ->and($html)->toContain('Jl. Melawai Raya No. 45, RT 03/RW 05')
        ->and($html)->toContain('Kebayoran Baru Jakarta Selatan')
        ->and($html)->toContain('DKI Jakarta')
        ->and($html)->toContain('12160')
        ->and($html)->toContain('6281234567890')
        ->and($html)->toContain('JNE')
        ->and($html)->not->toContain('Alamat pengiriman belum terisi');
});

test('label pengiriman mencetak tanggal order dalam bahasa indonesia', function () {
    $order = placeLabelOrder();
    $order->forceFill(['created_at' => Carbon::parse('2026-12-24 10:00:00', 'Asia/Jakarta')])->save();

    $html = view('admin.orders.shipping-label', ['order' => $order->fresh(['items.snapshot', 'user'])])->render();

    // Paritas dengan packing list & invoice: bulan ikut locale aplikasi (id).
    expect($html)->toContain('24 Desember 2026')
        ->and($html)->not->toContain('December');
});

test('label pengiriman memakai alamat beku meski profil sudah diubah', function () {
    $order = placeLabelOrder();

    $order->user->forceFill(['alamat' => 'Alamat Baru Setelah Order'])->save();

    $html = view('admin.orders.shipping-label', ['order' => $order->fresh(['items.snapshot', 'user'])])->render();

    expect($html)->toContain('Jl. Melawai Raya No. 45, RT 03/RW 05')
        ->and($html)->not->toContain('Alamat Baru Setelah Order');
});

test('label pengiriman tanpa alamat memberi peringatan, bukan dokumen kosong', function () {
    $buyer = User::factory()->create();
    $order = Order::factory()->for($buyer)->create([
        'platform' => 'toco',
        'shipping_address' => null,
        'shipping_phone' => null,
        'shipping_city' => null,
        'shipping_province' => null,
        'shipping_district' => null,
        'shipping_postal_code' => null,
    ]);

    $html = view('admin.orders.shipping-label', ['order' => $order->load(['items.snapshot', 'user'])])->render();

    expect($html)->toContain('Alamat pengiriman belum terisi di order ini.');
});

test('label pengiriman mencetak berat tagih, bukan berat produk', function () {
    $order = placeLabelOrder();

    // Berat produk CN (weight_gram) sengaja dibuat jauh lebih besar: yang
    // diserahkan ke kurir adalah berat tagih hasil faktor btm→jkt.
    $order->forceFill(['weight_gram' => 10000, 'billable_weight_gram' => 5000])->save();

    $html = view('admin.orders.shipping-label', ['order' => $order->fresh(['items.snapshot', 'user'])])->render();

    expect($html)->toContain('5.000 gram')
        // Berat produk tetap tercetak kecil sebagai asal-usul saat kurir menimbang ulang.
        ->and($html)->toContain('Berat produk 10.000 g');
});

test('label pengiriman memakai berat produk bila berat tagih belum ada', function () {
    $order = placeLabelOrder();
    $order->forceFill(['weight_gram' => 500, 'billable_weight_gram' => 0])->save();

    $html = view('admin.orders.shipping-label', ['order' => $order->fresh(['items.snapshot', 'user'])])->render();

    // Order lama sebelum RajaOngkir aktif tidak boleh tercetak 0 gram.
    expect($html)->toContain('500 gram')
        ->and($html)->not->toContain('Berat produk');
});

test('packing list mencetak berat tagih beserta berat produk', function () {
    $order = placeLabelOrder();
    $order->forceFill(['weight_gram' => 10000, 'billable_weight_gram' => 5000])->save();

    $html = view('admin.orders.packing-list', ['order' => $order->fresh(['items.snapshot', 'user'])])->render();

    expect($html)->toContain('Berat Tagih')
        ->and($html)->toContain('5.000 gram')
        ->and($html)->toContain('produk 10.000 g');
});

test('customer dan guest tidak bisa unduh label pengiriman', function () {
    $order = placeLabelOrder();

    $this->actingAs($order->user)
        ->get(route('office.orders.shipping-label', $order->no_order))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('office.orders.shipping-label', $order->no_order))
        ->assertRedirect(route('login'));
});
