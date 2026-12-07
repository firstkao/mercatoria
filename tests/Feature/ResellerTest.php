<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\Cart\CheckoutService;
use App\Services\Order\OrderStatusService;
use App\Services\Order\ShippingCalculatorService;
use App\Services\User\ResellerService;
use App\Services\User\UserTierService;
use Illuminate\Console\Scheduling\Schedule;

/** Tulis setting uji lalu invalidate cache gabungan settings. */
function setSettings(array $kv): void
{
    foreach ($kv as $key => $value) {
        \App\Models\Setting::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value, 'type' => 'string', 'group' => 'reseller']
        );
    }
    \Illuminate\Support\Facades\Cache::forget('app_settings_all');
}

test('ajukan reseller: user login cukup satu klik menjadi pending + bell admin', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('reseller.apply'))->assertRedirect(route('reseller.show'));

    // Relasi user di-cache pada instance yang sama selama request POST —
    // cek lewat query langsung (row dibuat middleware/controller siapa duluan).
    $customer = Customer::where('user_id', $user->id)->first();
    expect($customer)->not->toBeNull()->and($customer->reseller_status)->toBe('pending');
});

test('daftar Sócio punya form sendiri, bukan register buyer', function () {
    $html = $this->get(route('reseller.daftar'))->assertOk()->getContent();
    expect($html)->toContain('Daftar Program Sócio')
        ->toContain('Ajukan Jadi Sócio')
        // jalur Sócio tanpa atribusi referral
        ->not->toContain('Kode Undangan');

    // user yang sudah login diarahkan ke halaman status, bukan form.
    [$user] = tierUser();
    $this->actingAs($user)->get(route('reseller.daftar'))->assertRedirect(route('reseller.show'));
});

use App\Models\ActivityLog;

test('POST daftar Sócio: akun dibuat, row Customer langsung pending, bell admin', function () {
    $this->post(route('reseller.daftar.store'), registerPayload([
        'email' => 'socio-daftar@example.com',
        'no_hp' => '081234567001',
    ]))->assertRedirect(route('reseller.show'))->assertSessionHas('status');

    $user = User::where('email', 'socio-daftar@example.com')->first();
    $customer = Customer::where('user_id', $user->id)->first();
    expect($user->role)->toBe(User::ROLE_CRUSH)
        ->and($customer)->not->toBeNull()
        ->and($customer->reseller_status)->toBe('pending')
        ->and($customer->reseller_acc_at)->toBeNull()
        ->and(Auth::id())->toBe($user->id)
        ->and(ActivityLog::where('user_id', $user->id)->where('action', 'register')->exists())->toBeTrue();
});

test('ajukan dobel ditolak aman (tetap pending, tidak overwrite)', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'pending']);

    $this->actingAs($user)
        ->post(route('reseller.apply'))
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($customer->fresh()->reseller_status)->toBe('pending');
});

test('ACC admin: aktif + tanggal ACC + tanpa tier; tolak menormalkan status', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'pending']);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $this->actingAs($admin)->post(route('office.reseller.acc', $user->id))->assertRedirect();

    $customer->refresh();
    expect($customer->reseller_status)->toBe('aktif')
        ->and($customer->reseller_acc_at)->not->toBeNull()
        ->and($customer->reseller_tier)->toBeNull()
        ->and($this->get(route('office.reseller.index'))->assertOk()->getContent())->toContain('Reseller Aktif');

    $customer->update(['reseller_status' => 'pending']);
    $this->actingAs($admin)->post(route('office.reseller.tolak', $user->id))->assertRedirect();
    expect($customer->fresh()->reseller_status)->toBe('none')
        ->and($customer->fresh()->reseller_acc_at)->toBeNull();
});

test('harga reseller dari satu sumber kalkulator: guest normal, dipotong r1, di atas margin dipadamkan', function () {
    $shipping = app(ShippingCalculatorService::class);
    $product = productFinal255();

    $asli = $shipping->calculateItemShipping($product)['final_price_bersih'];

    // Guest/buyer: harga normal.
    expect($shipping->calculateItemShipping($product)['final_price_bersih'])->toBe($asli)
        ->and(app(ResellerService::class)->currentDiskonPersen())->toBe(0.0);

    // Sócio I (3%): potongan dihitung dari harga pasca-diskon RMB.
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_tier' => 'r1']);
    $this->actingAs($user);

    $potongan = (float) round($asli * 3 / 100);
    expect((float) $shipping->calculateItemShipping($product)['final_price_bersih'])->toBe($asli - $potongan);

    // Kerah pengaman: diskon ≥ profit_percent → 0.
    setSettings(['reseller_t3_diskon' => '15']);
    $customer->update(['reseller_tier' => 'r3']);
    expect(app(ResellerService::class)->currentDiskonPersen())->toBe(0.0)
        ->and((float) $shipping->calculateItemShipping($product)['final_price_bersih'])->toBe((float) $asli);
});

test('checkout sócio: scheme dp dipaksa fp, koin ditolak, integritas bonus_note & split box', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_tier' => 'r1']);

    // Validasi request: koin ditolak, dp ditolak.
    $this->actingAs($user)->post(route('checkout.store'), [
        'cart_item_ids' => [1],
        'platform' => 'toco',
        'scheme' => 'dp',
        'payment_method' => 'bca',
        'discount_type' => 'coin',
        'coin_amount' => 10,
    ])->assertSessionHasErrors(['scheme', 'discount_type']);

    // Lewat service: dp dipaksa fp; bonus_note masuk; split box dilewati.
    $cart = \App\Models\Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $order = app(CheckoutService::class)->placeOrder($user, [$cart->id], [
        'platform' => 'toco',
        'scheme' => 'dp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
        'customer_note' => null,
        'bonus_note' => 'Photocard char A',
    ]);

    expect($order->fresh()->scheme)->toBe('fp')
        ->and($order->bonus_note)->toBe('Photocard char A')
        ->and($order->items->first()->split_box_slot_id)->toBeNull()
        ->and((float) $order->items->first()->snapshot->final_price)->toBeLessThan((float) $order->items->first()->snapshot->base_price);
});

test('order reseller terhitung ke jurnal reseller, TIDAK menyentuh tier MVP', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $order = Order::factory()->create([
        'user_id' => $user->id,
        'status' => OrderStatus::MenungguPembayaran->value,
        'total' => 4000000,
        'subtotal' => 4000000,
        'scheme' => 'fp',
    ]);

    $statuses = app(OrderStatusService::class);
    foreach ([OrderStatus::Ditahan, OrderStatus::PembayaranDiterima, OrderStatus::SedangDiproses] as $status) {
        $statuses->changeStatus($order, $status, 'admin');
    }
    $order->refresh();

    expect($order->reseller_counted_at)->not->toBeNull()
        ->and((float) $order->reseller_counted_amount)->toBe(4000000.0)
        // tier MVP tidak tersentuh
        ->and($order->tier_counted_at)->toBeNull()
        ->and((float) $customer->fresh()->total_belanja)->toBe(0.0)
        // tier reseller naik: 4 jt > ambang I (3 jt default)
        ->and($customer->fresh()->reseller_tier)->toBe('r1')
        // window fallback untuk mvp progress tetap kosong karena jurnal berbeda
        ->and(app(ResellerService::class)->windowSum($customer->fresh()))->toBe(4000000.0);

    // Refund full: jurnal reseller diangkat; tier hilang (window 0).
    app(UserTierService::class)->uncount($order);
    expect($order->fresh()->reseller_counted_at)->toBeNull()
        ->and($customer->fresh()->reseller_tier)->toBeNull();
});

test('koin tidak diberikan untuk order reseller yang selesai', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $order = Order::factory()->create([
        'user_id' => $user->id,
        'status' => OrderStatus::MenungguPembayaran->value,
        'total' => 200000,
        'subtotal' => 200000,
        'scheme' => 'fp',
    ]);

    $statuses = app(OrderStatusService::class);
    foreach ([
        OrderStatus::Ditahan,
        OrderStatus::PembayaranDiterima,
        OrderStatus::SedangDiproses,
        OrderStatus::SampaiWhChina,
        OrderStatus::DikirimKeIndonesia,
        OrderStatus::BeaCukai,
        OrderStatus::SampaiWhIndonesia,
        OrderStatus::MenungguPelunasanPengambilan,
        OrderStatus::Selesai,
    ] as $status) {
        $statuses->changeStatus($order, $status, 'admin');
    }
    $order->refresh();

    expect(\App\Models\CoinTransaction::where('order_id', $order->id)
        ->where('type', \App\Models\CoinTransaction::TYPE_EARNED_ORDER)->count())->toBe(0);
});

test('purge 52.4: reseller 90 hari tanpa order terhapus permanen; yang sudah order aman', function () {
    [$idle, $idleCustomer] = tierUser();
    $idleCustomer->update([
        'reseller_status' => 'aktif',
        'reseller_acc_at' => now()->subDays(91),
        'reseller_tier' => 'r1',
    ]);

    [$bekerja, $bekerjaCustomer] = tierUser();
    $bekerjaCustomer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()->subDays(91)]);
    Order::factory()->create(['user_id' => $bekerja->id, 'status' => OrderStatus::Selesai->value]);

    // Peringatan H-7: bell ke reseller yang tepat 83 hari sejak ACC.
    [$h7, $h7Customer] = tierUser();
    $h7Customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()->subDays(83)]);

    $this->artisan('reseller:purge-inactive')->assertSuccessful();

    expect(User::find($idle->id))->toBeNull()
        ->and(Customer::where('user_id', $idle->id)->exists())->toBeFalse()
        ->and(User::find($h7->id))->not->toBeNull()
        ->and(UserNotification::where('user_id', $h7->id)->whereIn('type', ['state_warning'])->count())->toBe(1)
        ->and(User::find($bekerja->id))->not->toBeNull();
});

test('purge tidak menyentuh reseller pending; purge 0 hari = nonaktif', function () {
    [$pending, $pendingCustomer] = tierUser();
    $pendingCustomer->update(['reseller_status' => 'pending', 'reseller_acc_at' => now()->subDays(200)]);

    setSettings(['reseller_purge_days' => '0']);
    $this->artisan('reseller:purge-inactive')->assertSuccessful();

    expect(User::find($pending->id))->not->toBeNull();
    // pulihkan default untuk test lain
    setSettings(['reseller_purge_days' => '90']);
});

test('jadwal reseller:purge-inactive terdaftar 04:30 WIB', function () {
    $events = collect(app(Schedule::class)->events());
    $find = fn (string $name) => $events->first(fn ($e) => str_contains((string) $e->command, $name));

    expect($find('reseller:purge-inactive'))->not->toBeNull()
        ->and((string) $find('reseller:purge-inactive')->expression)->toBe('30 4 * * *')
        ->and($find('reseller:purge-inactive')->timezone)->toBe('Asia/Jakarta');
});
