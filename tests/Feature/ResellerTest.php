<?php

use App\Http\Middleware\EnsureCheckoutReady;
use App\Livewire\SplitBoxPicker;
use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderStatus;
use App\Models\Setting;
use App\Models\ShareClick;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserVoucher;
use App\Notifications\VerifyEmailNotification;
use App\Services\Cart\CheckoutService;
use App\Services\Order\OrderStatusService;
use App\Services\Order\ShippingCalculatorService;
use App\Services\User\ResellerService;
use App\Services\User\UserTierService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

// Catatan: dengan jendela purge via setting, H-7 = purge_days - 7.
// Helper setSettings() kini global di tests/Pest.php.

test('buyer existing tidak bisa konversi jadi Sócio — wajib akun terpisah email beda (PRD §52.1)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('reseller.apply'))
        ->assertRedirect(route('reseller.show'))
        ->assertSessionHas('error');

    // Tidak ada row Customer yang dibuat — jalur konversi satu klik sudah dibongkar.
    expect(Customer::where('user_id', $user->id)->exists())->toBeFalse()
        ->and(Route::has('office.reseller.acc'))->toBeFalse()
        ->and(Route::has('office.reseller.tolak'))->toBeFalse();
});

test('daftar Sócio punya form sendiri tanpa tanggal lahir & referral', function () {
    $html = $this->get(route('reseller.daftar'))->assertOk()->getContent();
    expect($html)->toContain('Daftar Program Sócio')
        ->toContain('Daftar &amp; Aktifkan Sócio')
        ->not->toContain('name="tgl_lahir"')
        ->not->toContain('name="referral_code"')
        ->not->toContain('Kode Undangan');

    // user yang sudah login diarahkan ke halaman status, bukan form.
    [$user] = tierUser();
    $this->actingAs($user)->get(route('reseller.daftar'))->assertRedirect(route('reseller.show'));
});

test('POST daftar Sócio: akun pending, email verifikasi terkirim, tanpa tgl lahir', function () {
    Notification::fake();

    $payload = registerPayload([
        'email' => 'socio-daftar@example.com',
        'no_hp' => '081234567001',
    ]);
    unset($payload['tgl_lahir']);

    $this->post(route('reseller.daftar.store'), $payload)
        ->assertRedirect(route('reseller.show'))
        ->assertSessionHas('status');

    $user = User::where('email', 'socio-daftar@example.com')->firstOrFail();
    $customer = Customer::where('user_id', $user->id)->first();
    expect($user->role)->toBe(User::ROLE_CUSTOMER)
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->tgl_lahir)->toBeNull()
        ->and($customer)->not->toBeNull()
        ->and($customer->reseller_status)->toBe('pending')
        ->and($customer->reseller_acc_at)->not->toBeNull()
        ->and(Auth::id())->toBe($user->id)
        ->and(ActivityLog::where('user_id', $user->id)->where('action', 'register')->exists())->toBeTrue();

    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

test('verifikasi email mengaktifkan Sócio otomatis dengan clock purge tetap dari daftar', function () {
    $user = User::factory()->unverified()->create();
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
        'reseller_status' => 'pending',
        'reseller_acc_at' => now()->subDays(3),
    ]);

    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
        'id' => $user->id,
        'hash' => sha1($user->getEmailForVerification()),
    ]);

    $this->actingAs($user)->get($url)->assertRedirect(route('dashboard'));

    $customer->refresh();
    expect($customer->reseller_status)->toBe('aktif')
        ->and($customer->reseller_acc_at->toDateString())->toBe(now()->subDays(3)->toDateString())
        ->and(UserNotification::where('user_id', $user->id)->where('type', 'reseller_status')->count())->toBe(1);
});

test('Sócio aktif yang klik jalur ajukan lama tetap informatif, bukan ditolak kasar', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $this->actingAs($user)->post(route('reseller.apply'))
        ->assertRedirect(route('reseller.show'))
        ->assertSessionHas('status');

    expect($customer->fresh()->reseller_status)->toBe('aktif');
});

test('admin reseller tanpa ACC: daftar aktif + suspend/aktifkan tetap ada', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

    $html = $this->actingAs($admin)->get(route('office.reseller.index'))->assertOk()->getContent();
    expect($html)->toContain('Reseller Aktif')
        ->not->toContain('ACC pengajuan');

    $this->actingAs($admin)->post(route('office.reseller.suspend', $user->id))->assertRedirect();
    expect($customer->fresh()->reseller_status)->toBe('ditangguhkan');

    $this->actingAs($admin)->post(route('office.reseller.aktifkan', $user->id))->assertRedirect();
    expect($customer->fresh()->reseller_status)->toBe('aktif');
});

test('harga reseller dari satu sumber kalkulator: guest normal, dipotong Classic, di atas margin dipadamkan', function () {
    $shipping = app(ShippingCalculatorService::class);
    $product = productFinal255();

    $asli = $shipping->calculateItemShipping($product)['final_price_bersih'];

    // Guest/buyer: harga normal.
    expect($shipping->calculateItemShipping($product)['final_price_bersih'])->toBe($asli)
        ->and(app(ResellerService::class)->currentDiskonPersen())->toBe(0.0);

    // Sócio Classic (0% — identitas, tanpa potongan; keputusan pemilik 8 Des 2026).
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_tier' => 'classic']);
    $this->actingAs($user);

    expect((float) $shipping->calculateItemShipping($product)['final_price_bersih'])->toBe((float) $asli);

    // Kerah pengaman: diskon ≥ profit_percent → 0.
    setSettings(['reseller_platinum_diskon' => '15']);
    $customer->update(['reseller_tier' => 'platinum']);
    expect(app(ResellerService::class)->currentDiskonPersen())->toBe(0.0)
        ->and((float) $shipping->calculateItemShipping($product)['final_price_bersih'])->toBe((float) $asli);
});

test('checkout sócio: scheme dp dipaksa fp, koin ditolak, integritas bonus_note & split box', function () {
    [$user, $customer] = tierUser();
    // Silver (2%) — Classic memang 0% (identitas), jadi potongan harga hanya
    // terbukti di jenjang yang punya potongan.
    $customer->update(['reseller_status' => 'aktif', 'reseller_tier' => 'silver']);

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
    $cart = Cart::factory()->create([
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
        'total' => 3000000,
        'subtotal' => 3000000,
        'scheme' => 'fp',
    ]);

    $statuses = app(OrderStatusService::class);
    foreach ([OrderStatus::Ditahan, OrderStatus::PembayaranDiterima, OrderStatus::SedangDiproses] as $status) {
        $statuses->changeStatus($order, $status, 'admin');
    }
    $order->refresh();

    expect($order->reseller_counted_at)->not->toBeNull()
        ->and((float) $order->reseller_counted_amount)->toBe(3000000.0)
        // tier MVP tidak tersentuh
        ->and($order->tier_counted_at)->toBeNull()
        ->and((float) $customer->fresh()->total_belanja)->toBe(0.0)
        // ambang tertinggi yang tercapai menang — 3 jt masuk Gold (2 jt ≤ 3 jt < 5 jt)
        ->and($customer->fresh()->reseller_tier)->toBe('gold')
        // window fallback untuk mvp progress tetap kosong karena jurnal berbeda
        ->and(app(ResellerService::class)->windowSum($customer->fresh()))->toBe(3000000.0);

    // Refund full: jurnal reseller diangkat — tier turun sampai ke Classic
    // (identitas otomatis, 0%), TIDAK hilang.
    app(UserTierService::class)->uncount($order);
    expect($order->fresh()->reseller_counted_at)->toBeNull()
        ->and($customer->fresh()->reseller_tier)->toBe('classic');
});

test('diskon Sócio new: Classic 0%, Silver otomatis saat window capai 500 rb', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $statuses = app(OrderStatusService::class);
    $count = function (int $total) use ($statuses, $user) {
        $order = Order::factory()->create([
            'user_id' => $user->id,
            'status' => OrderStatus::MenungguPembayaran->value,
            'total' => $total,
            'subtotal' => $total,
            'scheme' => 'fp',
        ]);

        foreach ([OrderStatus::Ditahan, OrderStatus::PembayaranDiterima, OrderStatus::SedangDiproses] as $status) {
            $statuses->changeStatus($order, $status, 'admin');
        }
    };

    // Di bawah ambang Silver (500 rb): Classic — identitas, tanpa diskon.
    $count(499999);
    expect($customer->fresh()->reseller_tier)->toBe('classic');
    $this->actingAs($user);
    expect(app(ResellerService::class)->currentDiskonPersen())->toBe(0.0);

    // Window mencapai 500 rb → Silver otomatis (2 %), tanpa ambang 1 jt lama.
    $count(500001);
    expect($customer->fresh()->reseller_tier)->toBe('silver')
        ->and(app(ResellerService::class)->currentDiskonPersen())->toBe(2.0);
});

test('Sócio aktif tetap wajib lengkapi profil sebelum checkout', function () {
    // Keputusan pemilik 24 Des 2026: gerbang profil berlaku untuk SEMUA user,
    // termasuk Sócio. Dulu Sócio dibebaskan dari syarat tanggal lahir; sekarang
    // tidak — alamat & nomor HP dibutuhkan untuk ongkir dan resi.
    [$user, $customer] = tierUser(['tgl_lahir' => null]);
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    expect($user->fresh()->profileGaps())->not->toBe([]);

    $this->actingAs($user)->get(route('cart.index'))->assertRedirect(route('profile.edit'));
});

test('Sócio dengan profil lengkap lolos gate email checkout', function () {
    [$user, $customer] = tierUser(['tgl_lahir' => '1998-05-04']);
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $request = Request::create('/checkout', 'POST');
    $request->setUserResolver(fn () => $user->fresh());

    $response = app(EnsureCheckoutReady::class)->handle($request, fn () => response('ok'));

    expect($response->getContent())->toBe('ok');
});

test('dashboard Sócio menyembunyikan koin, voucher, referral, dan absen', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();
    expect($html)->not->toContain('Koin Aktif')
        ->not->toContain('Undang Teman')
        ->not->toContain('Absen Harian');

    $this->actingAs($user)->get(route('profile.coins'))->assertRedirect(route('dashboard'));
    $this->actingAs($user)->get(route('profile.wallet'))->assertRedirect(route('dashboard'));
    $this->actingAs($user)->get(route('profile.referral'))->assertRedirect(route('dashboard'));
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

    expect(CoinTransaction::where('order_id', $order->id)
        ->where('type', CoinTransaction::TYPE_EARNED_ORDER)->count())->toBe(0);
});

test('purge 52.4: pending/aktif tanpa order sejak daftar dihapus permanen (jendela via setting)', function () {
    setSettings(['reseller_purge_days' => '14']);

    [$idle, $idleCustomer] = tierUser();
    $idleCustomer->update([
        'reseller_status' => 'aktif',
        'reseller_acc_at' => now()->subDays(31),
        'reseller_tier' => 'classic',
    ]);

    [$pending, $pendingCustomer] = tierUser();
    $pendingCustomer->update(['reseller_status' => 'pending', 'reseller_acc_at' => now()->subDays(31)]);

    [$bekerja, $bekerjaCustomer] = tierUser();
    $bekerjaCustomer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()->subDays(31)]);
    Order::factory()->create(['user_id' => $bekerja->id, 'status' => OrderStatus::Selesai->value]);

    // Peringatan H-7: bell ke reseller tepat 7 hari sebelum purge (jendela 14).
    [$h7, $h7Customer] = tierUser();
    $h7Customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()->subDays(7)]);

    $this->artisan('reseller:purge-inactive')->assertSuccessful();

    expect(User::find($idle->id))->toBeNull()
        ->and(Customer::where('user_id', $idle->id)->exists())->toBeFalse()
        ->and(User::find($pending->id))->toBeNull()
        ->and(User::find($h7->id))->not->toBeNull()
        ->and(UserNotification::where('user_id', $h7->id)->where('type', 'state_warning')->count())->toBe(1)
        ->and(User::find($bekerja->id))->not->toBeNull();
});

test('purge 0 hari = nonaktif', function () {
    [$pending, $pendingCustomer] = tierUser();
    $pendingCustomer->update(['reseller_status' => 'pending', 'reseller_acc_at' => now()->subDays(200)]);

    setSettings(['reseller_purge_days' => '0']);
    $this->artisan('reseller:purge-inactive')->assertSuccessful();

    expect(User::find($pending->id))->not->toBeNull();
    // pulihkan default untuk test lain
    setSettings(['reseller_purge_days' => '14']);
});

test('email yang sudah terdaftar tidak bisa dipakai lintas peran', function () {
    // Buyer -> tidak bisa daftar Sócio.
    $buyer = User::factory()->create(['email' => 'buyer-lintas@example.com']);
    $this->post(route('reseller.daftar.store'), registerPayload([
        'email' => $buyer->email,
        'no_hp' => '081234567777',
    ]))->assertSessionHasErrors('email');
    expect(User::where('email', 'buyer-lintas@example.com')->count())->toBe(1);

    // Sócio -> tidak bisa daftar buyer (email sama, nomor beda).
    [$socio] = tierUser();
    $this->post('/register', registerPayload([
        'email' => $socio->email,
        'no_hp' => '081234567778',
    ]))->assertSessionHasErrors('email');
    expect(User::where('email', $socio->email)->count())->toBe(1);
});

test('jadwal reseller:purge-inactive terdaftar 04:30 WIB', function () {
    $events = collect(app(Schedule::class)->events());
    $find = fn (string $name) => $events->first(fn ($e) => str_contains((string) $e->command, $name));

    expect($find('reseller:purge-inactive'))->not->toBeNull()
        ->and((string) $find('reseller:purge-inactive')->expression)->toBe('30 4 * * *')
        ->and($find('reseller:purge-inactive')->timezone)->toBe('Asia/Jakarta');
});
test('order Sócio tidak menghasilkan bonus referee/referral (koin)', function () {
    [$referrer] = tierUser();
    [$socio, $socioCustomer] = tierUser(['referred_by' => $referrer->id]);
    $socioCustomer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $order = Order::factory()->create([
        'user_id' => $socio->id,
        'status' => OrderStatus::MenungguPembayaran->value,
        'total' => 500000,
        'subtotal' => 500000,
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

    $rewardTypes = [
        CoinTransaction::TYPE_EARNED_REFERRAL_REFEREE,
        CoinTransaction::TYPE_EARNED_REFERRAL_REFERRER,
    ];

    expect(CoinTransaction::whereIn('type', $rewardTypes)->count())->toBe(0);
});

test('Sócio: profil belum lengkap ditahan gerbang, verifikasi email tetap wajib setelahnya', function () {
    // Keputusan pemilik 24 Des 2026: Sócio TIDAK lagi dibebaskan dari syarat
    // kelengkapan profil — alamat & nomor HP dipakai untuk ongkir dan resi.
    // Dulu test ini memastikan Sócio bisa buka checkout tanpa tanggal lahir.
    [$user, $customer] = tierUser(['tgl_lahir' => null]);
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $this->actingAs($user)
        ->get(route('checkout.show', ['items' => [$cart->id]]))
        ->assertRedirect(route('profile.edit'));

    // Profil lengkap → checkout terbuka, dan benefit Sócio (DP/koin) tetap disembunyikan.
    $user->forceFill(['tgl_lahir' => '1998-05-04'])->save();

    $html = $this->actingAs($user->refresh())
        ->get(route('checkout.show', ['items' => [$cart->id]]))
        ->assertOk()
        ->getContent();

    expect($html)->not->toContain('Bayar 50% dulu')
        ->not->toContain('Gunakan Koin');

    // Email belum terverifikasi → gate order tetap menolak (gate kanonik: CheckoutGateTest).
    [$unverified, $unverifiedCustomer] = tierUser(['tgl_lahir' => '1998-05-04']);
    $unverified->forceFill(['email_verified_at' => null])->save();
    $unverifiedCustomer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    $unverifiedCart = Cart::factory()->create([
        'user_id' => $unverified->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $this->actingAs($unverified->refresh())->post('/checkout', checkoutPayload([
        'cart_item_ids' => [$unverifiedCart->id],
    ]))->assertRedirect();
});

test('email adalah identitas: user biasa tidak bisa mendaftar/mengganti email yang dipakai Sócio (dan sebaliknya)', function () {
    [$socio, $socioCustomer] = tierUser();
    $socioCustomer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now()]);

    // Pendaftaran akun biasa dengan email Sócio ditolak.
    $this->post(route('register.store'), [
        'name' => 'Penyusup',
        'email' => strtoupper($socio->email),
        'no_hp' => '081234567890',
        'tgl_lahir' => '2000-01-01',
        'password' => 'rahasia12345',
        'password_confirmation' => 'rahasia12345',
    ])->assertSessionHasErrors('email');

    expect(User::where('email', strtolower($socio->email))->count())->toBe(1);

    // Ganti email ke email Sócio lain juga ditolak.
    $buyer = User::factory()->create();
    $this->actingAs($buyer)->put(route('profile.update'), [
        'name' => $buyer->name,
        'email' => $socio->email,
        'no_hp' => '081234567891',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Test No. 12, Kebayoran Baru',
        'kode_pos' => '12110',
    ])->assertSessionHasErrors('email');

    expect(User::find($buyer->id)->email)->not->toBe(strtolower($socio->email));
});

test('ganti email Sócio mengunci benefit sampai email baru terverifikasi', function () {
    [$user, $customer] = tierUser();
    // Silver (2%) — jenjang berpotongan; Classic = 0% sehingga tak bisa membuktikan kunci.
    $customer->update(['reseller_status' => 'aktif', 'reseller_acc_at' => now(), 'reseller_tier' => 'silver']);
    $this->actingAs($user);

    expect(app(ResellerService::class)->currentDiskonPersen())->toBeGreaterThan(0.0);

    $user->forceFill(['email_verified_at' => null])->save();
    $user->refresh();

    expect(app(ResellerService::class)->currentDiskonPersen())->toBe(0.0);
});

test('dashboard Sócio memakai tangga harga Sócio, bukan rail tier MVP', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_tier' => 'silver', 'reseller_acc_at' => now()->subMonth()]);

    Order::factory()->create([
        'user_id' => $user->id,
        'status' => 'selesai',
        'reseller_counted_amount' => 1_500_000,
        'reseller_counted_at' => now()->subWeek(),
    ]);

    $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Harga Sócio')
        ->toContain('Sócio Silver')
        ->toContain('Rp 1.500.000')
        ->toContain('Rp 2.000.000')
        ->not->toContain('Progress Tier');
});

test('dashboard Sócio merangkum pesanan yang sedang di jalan saja', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_tier' => 'classic', 'reseller_acc_at' => now()]);

    $jalan = Order::factory()->create(['user_id' => $user->id, 'status' => 'bea_cukai']);
    $selesai = Order::factory()->create(['user_id' => $user->id, 'status' => 'selesai']);

    $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Sedang di Jalan (1)')
        ->toContain($jalan->no_order)
        ->not->toContain($selesai->no_order);
});

test('dashboard pembeli tetap memakai rail tier MVP dan tanpa papan harga Sócio', function () {
    [$user] = tierUser();

    $html = $this->actingAs($user)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('Progress Tier')
        ->not->toContain('Harga Sócio');
});

test('progress tangga Sócio: jenjang, sisa belanja, dan potongan aktif', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_tier' => 'silver']);

    Order::factory()->create([
        'user_id' => $user->id,
        'status' => 'selesai',
        'reseller_counted_amount' => 1_200_000,
        'reseller_counted_at' => now()->subWeek(),
    ]);

    $progress = app(ResellerService::class)->progress($customer->fresh());

    expect($progress['tiers'])->toHaveCount(4)
        ->and($progress['current'])->toBe('silver')
        ->and($progress['next'])->toBe('gold')
        ->and($progress['sisa'])->toEqual(800_000.0)
        ->and($progress['diskon_aktif'])->toEqual(2.0);

    // Email belum terverifikasi = harga Sócio belum berlaku.
    $user->forceFill(['email_verified_at' => null])->save();
    $terkunci = app(ResellerService::class)->progress($customer->fresh());

    expect($terkunci['terkunci'])->toBeTrue()
        ->and($terkunci['diskon_aktif'])->toEqual(0.0);
});

test('Sócio tidak menerima koin share — klik tetap tercatat (PRD §52.3 / v4.21)', function () {
    setSettings(['share_restrict_id_only' => '0']);
    $fx = splitBoxFixture();
    $owner = User::factory()->create();
    Customer::factory()->create(['user_id' => $owner->id, 'reseller_status' => 'aktif']);

    // Pengunjung = user lain (katalog wajib login, PRD 8.8).
    $visitor = User::factory()->create();

    $this->actingAs($visitor)
        ->get(route('product.show', [$fx['product']->game->slug, $fx['product']->slug, 'ref' => $owner->referral_code]))
        ->assertOk();

    // Analitik tetap jalan; koin tidak keluar.
    expect(ShareClick::where('user_id', $owner->id)->exists())->toBeTrue()
        ->and(CoinTransaction::where('user_id', $owner->id)->where('type', CoinTransaction::TYPE_EARNED_SHARE)->exists())->toBeFalse()
        ->and(Coin::where('user_id', $owner->id)->exists())->toBeFalse();
});

test('Sócio tidak menerima bonus ulang tahun (koin + voucher tier) — v4.21', function () {
    $this->travelTo(now()); // kunci waktu: tgl lahir "hari ini" tidak boleh lintas tengah malam

    [$user, $customer] = tierUser(['tgl_lahir' => now()->subYears(25)->toDateString()]);
    // Kasus khas: eks-buyer (tier Gold MVP) yang naik jadi Sócio.
    $customer->update(['tier' => 'gold', 'reseller_status' => 'aktif']);

    $this->artisan('user:birthday-bonus')->assertSuccessful();

    expect(CoinTransaction::where('user_id', $user->id)->where('type', CoinTransaction::TYPE_EARNED_BIRTHDAY)->exists())->toBeFalse()
        ->and(UserVoucher::where('user_id', $user->id)->exists())->toBeFalse();
});

test('Sócio tidak menerima voucher ulang tahun Mercatoria (reward:anniversary)', function () {
    $this->travelTo('2026-10-14'); // tanggal pasti program (PRD 50.1)

    [$user, $customer] = tierUser();
    $customer->update(['tier' => 'platinum', 'reseller_status' => 'aktif']);

    $this->artisan('reward:anniversary')->assertSuccessful();

    expect(UserVoucher::where('user_id', $user->id)->count())->toBe(0);
});

test('Sócio tidak bisa memakai share link — POST /share diblok + UI disembunyikan (PRD §52.3 / v4.21)', function () {
    [$user, $customer] = tierUser();
    $customer->update(['reseller_status' => 'aktif', 'reseller_tier' => 'classic']);

    $fx = splitBoxFixture();

    // Pagar kedua (server): POST /share tidak mengembalikan link ber-ref.
    $response = $this->actingAs($user)->post(route('share.store', $fx['product']->slug));
    $target = route('product.show', [$fx['product']->game->slug, $fx['product']->slug]);

    expect($response->getStatusCode())->toBe(302)
        ->and($response->getTargetUrl())->toBe($target);

    // Pagar pertama (UI): blok share tidak dirender sama sekali + URL bersih tanpa ?ref.
    $html = $this->actingAs($user)->get(route('product.show', [$fx['product']->game->slug, $fx['product']->slug]))->getContent();

    expect($html)->not->toContain('pp-share')
        ->not->toContain('Bagikan Produk Ini')
        ->and(strpos($html, '?ref=') === false)->toBeTrue();
});

test('benefit mati sejak PENDING: split box picker ditolak + checkout tanpa DP/koin/voucher (bukan hanya aktif)', function () {
    [$user, $customer] = tierUser();
    // PENDING — belum aktif; benefit buyer harus tetap mati.
    $customer->update(['reseller_status' => 'pending', 'reseller_tier' => 'classic']);

    $fx = splitBoxFixture();
    $product = $fx['product'];
    $product->update(['is_split_box' => true]);

    $this->actingAs($user);

    // UI picker disembunyikan di halaman produk untuk semua socio non-none.
    $html = $this->get(route('product.show', [$product->game->slug, $product->slug]))->getContent();
    expect($html)->not->toContain('Pilih Karakter (Split Box)');

    // Pagar server: kedua livewire ditolak walau dipanggil langsung.
    Livewire::test(SplitBoxPicker::class, ['product' => $product])
        ->call('increment', $fx['normalA']->id)
        ->call('increment', $fx['normalB']->id)
        ->call('addToCart')
        ->assertSee('Split Box tidak tersedia untuk akun Sócio.');

    expect(Cart::where('user_id', $user->id)->count())->toBe(0);

    // Checkout: koin & voucher & DP ditolak juga saat pending.
    $this->post(route('checkout.store'), [
        'cart_item_ids' => [1],
        'platform' => 'toco',
        'scheme' => 'dp',
        'payment_method' => 'bca',
        'discount_type' => 'coin',
        'coin_amount' => 10,
    ])->assertSessionHasErrors(['scheme', 'discount_type']);

    // Keranjang juga tidak bisa diisi sebelum verifikasi — guard CartController
    // menyalak untuk Sócio yang BELUM verifikasi email (tierUser() terverifikasi,
    // jadi pakai akun Sócio pending terpisah yang unverified).
    $unverified = User::factory()->unverified()->create();
    Customer::factory()->create(['user_id' => $unverified->id, 'reseller_status' => 'pending']);
    $product = productFinal255();
    $this->flushSession(); // auth.session: sesi masih memegang user sebelumnya.
    $this->actingAs($unverified)->post(route('cart.store'), [
        'product_id' => $product->id,
        'qty' => 1,
    ])->assertRedirect(route('dashboard'))
        ->assertSessionHas('error');

    expect(Cart::where('user_id', $unverified->id)->count())->toBe(0);
});
