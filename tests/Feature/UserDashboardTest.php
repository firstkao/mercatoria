<?php

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\URL;

test('dashboard adalah tujuan setelah login', function () {
    $user = User::factory()->create(['password' => 'password123']);

    $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
        ->assertRedirect('/dashboard');
});

test('halaman dashboard tampil sesuai prd 7.16 dan design spec 10.1', function () {
    $user = User::factory()->create();
    Customer::factory()->create(['user_id' => $user->id, 'tier' => 'gold', 'total_belanja' => 5000000]);
    tierCountedOrder($user, 5000000); // badge tier kini butuh belanja dalam window (AMANDEMEN v4.19)
    [$user, $order] = placeTestOrder($user);

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee('Dashboard')
        ->assertSee('Selamat datang')
        ->assertSee($user->name)
        ->assertSee('Terdaftar sejak')
        ->assertSee('Total Pesanan')
        ->assertSee('Total Belanja')
        ->assertSee('Koin Aktif')
        ->assertSee('Undang Teman')
        ->assertSee('Tagihan Saya')
        ->assertSee('Tagihan Menunggu')
        ->assertSee('Pesanan Saya')
        ->assertSee('Koin')
        ->assertSee('Undang Teman')
        ->assertSee('Edit Profil')
        ->assertSee($order->no_order)
        ->assertSee('MVP Gold');
});

test('dashboard menampilkan badge role dan tier', function () {
    $user = User::factory()->create();
    Customer::factory()->create(['user_id' => $user->id, 'tier' => 'silver', 'total_belanja' => 1500000]);
    tierCountedOrder($user, 1500000); // badge tier kini butuh belanja dalam window (AMANDEMEN v4.19)

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertSee('MVP Silver');
});

test('tagihan menunggu pelunasan menampilkan timer tanpa tombol lunas', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    $order->update([
        'status' => 'menunggu_pelunasan_pengambilan',
        'pickup_deadline_at' => now()->addDays(6)->addHours(18),
    ]);

    $html = $this->actingAs($user)->get('/dashboard')->getContent();

    expect($html)->toContain('Menunggu Pelunasan')
        ->not->toContain('Lunasi & Ambil');
});

test('tagihan menunggu pembayaran mengarah ke halaman bayar', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    $order->update(['status' => 'menunggu_pembayaran']);

    $html = $this->actingAs($user)->get('/dashboard')->getContent();

    expect($html)->toContain(route('orders.pay', $order->no_order))
        ->and($html)->toContain('>Bayar</a>');
});

test('tagihan menunggu pelunasan tetap mengarah ke detail order', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    $order->update([
        'status' => 'menunggu_pelunasan_pengambilan',
        'pickup_deadline_at' => now()->addDays(3),
    ]);

    $html = $this->actingAs($user)->get('/dashboard')->getContent();

    expect($html)->toContain(route('orders.show', $order->no_order))
        ->and($html)->not->toContain(route('orders.pay', $order->no_order));
});

test('order pembayaran gagal tidak muncul di section tagihan menunggu', function () {
    $user = User::factory()->create();
    [$user, $order] = placeTestOrder($user);
    $order->update(['status' => 'pembayaran_gagal']);

    $html = $this->actingAs($user)->get('/dashboard')->getContent();

    // Section tagihan kosong; daftar pesanan pindah ke halaman "Pesanan Saya".
    expect($html)->toContain('Tagihan Menunggu (0)')
        ->toContain('Tidak ada tagihan menunggu.')
        ->not->toContain($order->no_order)
        ->not->toContain(route('orders.pay', $order->no_order));
});

test('profile redirect ke dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/profile')->assertRedirect('/dashboard');
});

test('verify sukses mengarah ke dashboard', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user);

    $url = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(30),
        ['id' => $user->id, 'hash' => sha1($user->email)]
    );

    $this->get($url)->assertRedirect('/dashboard');
});
