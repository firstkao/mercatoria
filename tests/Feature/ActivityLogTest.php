<?php

use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Game;
use App\Models\Page;
use App\Models\Product;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('register dan login mencatat activity log', function () {
    $this->withServerVariables(['HTTP_X_FORWARDED_FOR' => '203.0.113.5'])
        ->post('/register', registerPayload(['email' => 'log1@example.com', 'no_hp' => '081234567021']))
        ->assertRedirect();

    $reg = ActivityLog::where('action', 'register')->sole();
    expect($reg->user_id)->toBe(User::where('email', 'log1@example.com')->firstOrFail()->id)
        ->and($reg->url)->toContain('/register')
        ->and($reg->ip_address)->toBe('203.0.113.5');

    auth()->logout();

    $this->withServerVariables(['HTTP_X_FORWARDED_FOR' => '203.0.113.5'])
        ->post('/login', ['email' => 'log1@example.com', 'password' => 'password123'])->assertRedirect();

    expect(ActivityLog::where('action', 'login')->count())->toBe(1);
});

test('checkout dan upload bukti mencatat activity log', function () {
    $user = User::factory()->create();
    $cart = Cart::factory()->create(['user_id' => $user->id, 'product_id' => productFinal255()->id]);

    $this->actingAs($user)->post('/checkout', checkoutPayload([
        'cart_item_ids' => [$cart->id],
    ]))->assertRedirect();

    $orderLog = ActivityLog::where('action', 'order_created')->sole();
    expect($orderLog->user_id)->toBe($user->id);

    $order = $user->orders()->latest('id')->firstOrFail();
    $this->actingAs($user)->post("/profile/orders/{$order->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ])->assertRedirect();

    $payLog = ActivityLog::where('action', 'upload_payment_proof')->sole();
    expect($payLog->user_id)->toBe($user->id)
        ->and($payLog->metadata['no_order'] ?? null)->toBe($order->no_order);
});

test('edit profil dan ubah password mencatat activity log dengan metadata', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put('/profile/edit', [
        'name' => 'Nama Baru Log',
        'email' => $user->email,
        'no_hp' => $user->no_hp,
        'provinsi' => 'Bali',
        'kota' => 'Denpasar',
        'kecamatan' => 'Denpasar',
        'alamat' => 'Jl. Log No. 1, RT 02/RW 03',
        'kode_pos' => '80111',
    ])->assertRedirect();

    $edit = ActivityLog::where('action', 'edit_profile')->sole();
    expect($edit->user_id)->toBe($user->id)
        ->and($edit->metadata)->toBeArray();

    $this->actingAs($user)->post('/profile/password', [
        'current_password' => 'password',
        'password' => 'passwordbaru1',
        'password_confirmation' => 'passwordbaru1',
    ])->assertRedirect();

    expect(ActivityLog::where('action', 'change_password')->count())->toBe(1);
});

test('buka halaman CMS dan preorder-baru masuk log aktivitas dengan judul aslinya', function () {
    $user = User::factory()->create();
    Page::factory()->create(['slug' => 'faq', 'title' => 'FAQ', 'status' => 'publish']);

    $this->actingAs($user)->get('/faq')->assertOk();
    $this->actingAs($user)->get('/tentang-kami')->assertOk();
    $this->actingAs($user)->get('/preorder-baru')->assertOk();

    $faqLog = ActivityLog::where('user_id', $user->id)->where('action', 'view_page')
        ->where('description', 'Membuka halaman FAQ')->first();
    $tentangLog = ActivityLog::where('user_id', $user->id)->where('action', 'view_page')
        ->where('description', 'Membuka halaman Tentang Kami')->first();
    $preorderLog = ActivityLog::where('user_id', $user->id)->where('action', 'view_preorder')
        ->where('description', 'Membuka halaman preorder: Pre-order Baru')->first();

    expect($faqLog)->not->toBeNull()
        ->and($tentangLog)->not->toBeNull()
        ->and($preorderLog)->not->toBeNull();
});

test('request foto aset /storage/* tidak tercatat sebagai aktivitas lihat produk', function () {
    $user = User::factory()->create();
    $file = storage_path('app/private/products/log-test.jpg');
    file_put_contents($file, 'x');

    try {
        $this->actingAs($user)->get('/storage/products/log-test.jpg')->assertOk();
    } finally {
        @unlink($file);
    }

    // Tanpa penjaga ini, path /storage/products/... kena regex /product/ —
    // 1 halaman katalog dengan 20 foto = 20 baris log "Melihat produk: produk".
    expect(ActivityLog::where('user_id', $user->id)->count())->toBe(0);
});

test('katalog game dan detail produk tercatat dengan nama aslinya, bukan slug', function () {
    $user = User::factory()->create();
    $game = Game::factory()->create(['name' => 'Arknights', 'slug' => 'arknights']);
    Tag::factory()->create(['name' => 'Pre-Order', 'slug' => 'pre-order']);
    Product::factory()->create([
        'game_id' => $game->id,
        'name' => '[ARKNIGHTS] Dreamland Series Shikishi Board',
        'slug' => 'arknights-dreamland-series-shikishi-board',
    ]);

    $this->actingAs($user)->get('/arknights')->assertOk();
    $this->actingAs($user)->get('/arknights/arknights-dreamland-series-shikishi-board')->assertOk();
    $this->actingAs($user)->get('/arknights?tag=pre-order')->assertOk();

    expect(ActivityLog::where('user_id', $user->id)->where('action', 'view_game_catalog')
        ->where('description', 'Membuka katalog game: Arknights')->exists())->toBeTrue()
        ->and(ActivityLog::where('user_id', $user->id)->where('action', 'view_product')
            ->where('description', 'Melihat produk: [ARKNIGHTS] Dreamland Series Shikishi Board')->exists())->toBeTrue()
        ->and(ActivityLog::where('user_id', $user->id)->where('action', 'view_game_catalog')
            ->where('description', 'Membuka katalog game: Arknights — tag: Pre-Order')->exists())->toBeTrue();
});

test('halaman CMS via slug arbitrer tidak salah tercatat sebagai katalog game', function () {
    $user = User::factory()->create();
    Page::factory()->create(['slug' => 'halaman-custom', 'title' => 'Halaman Custom', 'status' => 'publish']);

    $this->actingAs($user)->get('/halaman-custom')->assertOk();

    expect(ActivityLog::where('user_id', $user->id)->where('action', 'view_game_catalog')->exists())->toBeFalse()
        ->and(ActivityLog::where('user_id', $user->id)->where('action', 'view_page')
            ->where('description', 'Membuka halaman Halaman Custom')->exists())->toBeTrue();
});

test('super_admin dapat memilih role admin saat tambah user (keputusan desain 6 Des)', function () {
    $super = User::factory()->superAdmin()->create();
    [$user, $order] = placeTestOrder($super);

    $this->actingAs($super)->post('/office/users', [
        'name' => 'Admin Baru',
        'email' => 'admin-baru@example.com',
        'password' => 'PasswordRahasia1',
        'role' => 'admin',
        'tgl_lahir' => '1995-01-01',
        'no_hp' => '081234567890',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta',
        'kecamatan' => 'Kebayoran',
        'alamat' => 'Jl Contoh No 1',
        'kode_pos' => '12120',
    ])->assertRedirect();

    expect(User::where('email', 'admin-baru@example.com')->value('role'))->toBe('admin');
});
