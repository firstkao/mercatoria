<?php

use App\Models\AdminLog;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

// Adopsi WC (disetujui pemilik): edit tanggal order, tarik alamat dari profil,
// tampilkan detail koin/voucher. Lihat diskusi detail pesanan 27 Nov 2026.

function adminForOrderTest(): User
{
    return User::factory()->admin()->create(['no_hp' => '628000000001', 'alamat' => 'Jl. Admin 1']);
}

test('admin mengubah tanggal order dan tercatat di timeline + log', function () {
    [$user, $order] = placeTestOrder();
    $admin = adminForOrderTest();
    $original = $order->created_at->format('Y-m-d H:i:s');

    // keputusan desain: tanggal ikut form status — disimpan via tombol "Perbarui Order".
    actingAs($admin)
        ->patch(route('office.orders.status', $order->no_order), [
            'status' => $order->status,
            'tanggal_order' => now()->subDays(3)->format('Y-m-d\\TH:i'),
        ])
        ->assertRedirect()
        ->assertSessionHas('status');

    $order->refresh();

    expect($order->created_at->format('Y-m-d'))->toBe(now()->subDays(3)->format('Y-m-d'))
        ->and($order->created_at->format('Y-m-d H:i:s'))->not->toBe($original)
        ->and(OrderStatusLog::where('order_id', $order->id)
            ->where('code', OrderStatusLog::CODE_ORDER_DATE_CHANGED)->exists())->toBeTrue()
        ->and(AdminLog::where('model', 'Order')->where('model_id', $order->id)
            ->where('description', 'like', 'Ubah tanggal order%')->exists())->toBeTrue();
});

test('tanggal di masa depan ditolak', function () {
    [$user, $order] = placeTestOrder();
    $admin = adminForOrderTest();

    actingAs($admin)
        ->from(route('office.orders.show', $order->no_order))
        ->patch(route('office.orders.status', $order->no_order), [
            'status' => $order->status,
            'tanggal_order' => now()->addDay()->format('Y-m-d\\TH:i'),
        ])
        ->assertSessionHasErrors('tanggal_order');

    expect($order->fresh()->created_at->isToday())->toBeTrue();
});

test('tarik alamat dari profil customer memperbarui alamat & HP order', function () {
    [$user, $order] = placeTestOrder();
    $admin = adminForOrderTest();

    $user->forceFill(['alamat' => 'Jl. Baru No. 12, Jakarta', 'no_hp' => '628111222333'])->save();

    actingAs($admin)
        ->post(route('office.orders.pull-address', $order->no_order))
        ->assertRedirect()
        ->assertSessionHas('status');

    $order->refresh();

    expect($order->shipping_address)->toBe('Jl. Baru No. 12, Jakarta')
        ->and($order->shipping_phone)->toBe('628111222333')
        ->and(OrderStatusLog::where('order_id', $order->id)
            ->where('code', OrderStatusLog::CODE_SHIPPING_PULLED)->exists())->toBeTrue();
});

test('tarik alamat saat data sama tidak menulis timeline dobel', function () {
    [$user, $order] = placeTestOrder();
    $admin = adminForOrderTest();

    // Tarik pertama: mengisi order dari profil.
    actingAs($admin)->post(route('office.orders.pull-address', $order->no_order))
        ->assertRedirect();
    $pulled = OrderStatusLog::where('order_id', $order->id)
        ->where('code', OrderStatusLog::CODE_SHIPPING_PULLED)->count();
    expect($pulled)->toBe(1);

    // Tarik kedua tanpa perubahan profil: tidak boleh menulis timeline lagi.
    actingAs($admin)->post(route('office.orders.pull-address', $order->no_order))
        ->assertRedirect();

    expect(OrderStatusLog::where('order_id', $order->id)
        ->where('code', OrderStatusLog::CODE_SHIPPING_PULLED)->count())->toBe(1);
});

test('ringkasan menampilkan detail koin ditukarkan', function () {
    [$user, $order] = placeOrderUsingCoin(12750);
    $admin = adminForOrderTest();

    $html = actingAs($admin)->get(route('office.orders.show', $order->no_order))->getContent();

    expect(str_contains($html, 'Koin Ditukarkan'))->toBeTrue()
        ->and(str_contains($html, '12.750 koin'))->toBeTrue();
});

test('ringkasan menampilkan kode voucher', function () {
    [$user, $order] = placeOrderUsingVoucher();
    $admin = adminForOrderTest();

    $html = actingAs($admin)->get(route('office.orders.show', $order->no_order))->getContent();

    expect(str_contains($html, 'Kode Voucher'))->toBeTrue()
        ->and(str_contains($html, $order->userVoucher->voucher->code))->toBeTrue();
});
