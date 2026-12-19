<?php

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Setting;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\User\UserStateService;

test('tombol wa: blocked selalu tampil, crush saat kuota habis, memakai prefill', function () {
    Setting::create(['key' => 'wa_admin', 'value' => '628111', 'type' => 'string', 'group' => 'social']);

    // Blocked: akun terkunci -> tombol WA selalu tampil dengan pesan unblock (PRD 7.20).
    $blocked = User::factory()->create();
    Customer::factory()->create(['user_id' => $blocked->id, 'current_state' => 'Blocked']);

    $this->actingAs($blocked)->get('/dashboard')->assertOk()
        ->assertSee(rawurlencode('Halo Admin, saya mau minta unblock akun.'), false);

    // Crush kuota habis: tombol WA tampil dengan pesan reset view (PRD 7.20).
    $crush = User::factory()->create(['role' => User::ROLE_CRUSH]);
    foreach (Product::factory()->count(10)->create() as $product) {
        ProductView::create(['user_id' => $crush->id, 'product_id' => $product->id, 'viewed_at' => now()]);
    }

    $this->flushSession();
    $this->actingAs($crush)->get('/dashboard')->assertOk()
        ->assertSee(rawurlencode('Halo Admin, saya mau minta reset view produk.'), false);

    // Crush kuota masih ada: tombol WA belum tampil.
    $crushBaru = User::factory()->create(['role' => User::ROLE_CRUSH]);

    $this->flushSession();
    $this->actingAs($crushBaru)->get('/dashboard')->assertOk()
        ->assertDontSee(rawurlencode('Halo Admin, saya mau minta reset view produk.'), false);
});

test('kuota sudah direset bulan ini: tombol minta reset hilang', function () {
    Setting::create(['key' => 'wa_admin', 'value' => '628111', 'type' => 'string', 'group' => 'social']);

    // Keputusan pemilik 19 Des 2026: reset kuota maksimal 1x per bulan kalender,
    // jadi setelah jatah bulan ini dipakai tombol WA minta reset tidak ditawarkan.
    // Penanda periode ada di baris `users` (Crush belum punya baris customers).
    $user = User::factory()->create([
        'role' => User::ROLE_CRUSH,
        'view_quota_period' => now('Asia/Jakarta')->format('Y-m'),
        'view_quota_reset_at' => now(),
    ]);
    Customer::factory()->create([
        'user_id' => $user->id,
        'current_state' => 'Crush',
    ]);

    foreach (Product::factory()->count(10)->create() as $product) {
        ProductView::create(['user_id' => $user->id, 'product_id' => $product->id, 'viewed_at' => now()]);
    }

    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertDontSee(rawurlencode('Halo Admin, saya mau minta reset view produk.'), false)
        ->assertSee('Kuota sudah direset bulan ini', false);

    // Bulan depan jatahnya kembali: periode tersimpan beda -> tombol muncul lagi.
    $user->forceFill(['view_quota_period' => now('Asia/Jakarta')->subMonth()->format('Y-m')])->save();

    $this->flushSession();
    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertSee(rawurlencode('Halo Admin, saya mau minta reset view produk.'), false);
});

test('reset kuota view admin hanya sekali per bulan', function () {
    $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    $user = User::factory()->create(['role' => User::ROLE_CRUSH]);
    Customer::factory()->create(['user_id' => $user->id, 'current_state' => 'Crush']);

    foreach (Product::factory()->count(10)->create() as $product) {
        ProductView::create(['user_id' => $user->id, 'product_id' => $product->id, 'viewed_at' => now()]);
    }

    $states = app(UserStateService::class);
    expect($states->remainingViews($user))->toBe(0)
        ->and($states->canRequestReset($user))->toBeTrue();

    $this->actingAs($admin)->post("/office/users/{$user->id}/reset-view-quota")
        ->assertSessionHas('status');

    expect($states->remainingViews($user))->toBe(10)
        ->and(ProductView::where('user_id', $user->id)->count())->toBe(0)
        ->and($user->fresh()->view_quota_period)->toBe($states->currentPeriod())
        ->and($states->canRequestReset($user))->toBeFalse();

    // Percobaan kedua di bulan yang sama ditolak (kuota tidak ditambah lagi).
    ProductView::create(['user_id' => $user->id, 'product_id' => Product::factory()->create()->id, 'viewed_at' => now()]);

    $this->flushSession();
    $this->actingAs($admin)->post("/office/users/{$user->id}/reset-view-quota")
        ->assertSessionHas('error');

    expect(ProductView::where('user_id', $user->id)->count())->toBe(1);
});

test('reset kuota crush tanpa baris customer tetap dijaga 1x per bulan', function () {
    // Regresi audit 19 Des 2026: penanda periode dulu disimpan di `customers`,
    // padahal akun Crush belum punya baris itu — penjagaan bulanan tidak pernah
    // berlaku dan admin bisa mereset kuota berkali-kali di bulan yang sama.
    $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);
    $user = User::factory()->create(['role' => User::ROLE_CRUSH]);

    expect(Customer::where('user_id', $user->id)->exists())->toBeFalse();

    foreach (Product::factory()->count(10)->create() as $product) {
        ProductView::create(['user_id' => $user->id, 'product_id' => $product->id, 'viewed_at' => now()]);
    }

    $this->actingAs($admin)->post("/office/users/{$user->id}/reset-view-quota")
        ->assertSessionHas('status');

    ProductView::create(['user_id' => $user->id, 'product_id' => Product::factory()->create()->id, 'viewed_at' => now()]);

    $this->flushSession();
    $this->actingAs($admin)->post("/office/users/{$user->id}/reset-view-quota")
        ->assertSessionHas('error');

    expect(ProductView::where('user_id', $user->id)->count())->toBe(1);
});

test('kuota habis: barang di keranjang tetap bisa dibayar tapi detail produk ditutup', function () {
    $user = User::factory()->create(['role' => User::ROLE_CRUSH]);
    Customer::factory()->create(['user_id' => $user->id, 'current_state' => 'Crush']);

    $produk = productFinal255();

    // Masukkan ke keranjang selagi kuota masih ada.
    app(CartService::class)->add($user, $produk, null, 1);

    foreach (Product::factory()->count(10)->create() as $p) {
        ProductView::create(['user_id' => $user->id, 'product_id' => $p->id, 'viewed_at' => now()]);
    }

    // Keranjang tetap terbuka & tidak ada tautan ke detail produk.
    $cart = $this->actingAs($user)->get(route('cart.index'))->assertOk();
    expect($cart->viewData('kuotaHabis'))->toBeTrue();
    $cart->assertSee('barang di keranjang tetap bisa dibayar', false)
        ->assertDontSee('/'.$produk->game->slug.'/'.$produk->slug.'"', false);

    $this->flushSession();

    // Checkout (langkah bayar) tetap boleh dibuka — cukup pilih barangnya dulu.
    $cartId = Cart::where('user_id', $user->id)->value('id');
    $this->actingAs($user)->get(route('checkout.show', ['items' => [$cartId]]))->assertOk();
});
