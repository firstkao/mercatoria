<?php

use App\Models\AdminLog;
use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\Customer;
use App\Models\Game;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserNotification;

function injectFixture(): array
{
    $game = Game::factory()->create();
    $product = Product::factory()->create([
        'game_id' => $game->id,
        'name' => 'Produk Lama',
        'price_rmb' => 58,
    ]);
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'name' => 'Varian Lama',
        'sku' => 'VAR-LAMA-1',
    ]);

    return [$product, $variant];
}

test('admin inject order lama dengan harga snapshot manual', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product, $variant] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [
            ['product_id' => $product->id, 'variant_id' => $variant->id, 'qty' => 2, 'price' => 99999],
        ],
        'customer_note' => 'Order lama migrasi',
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();
    $snapshot = $order->items->first()->snapshot;

    expect($order->status)->toBe('selesai')
        ->and($order->customer_note)->toBe('Order lama migrasi')
        // Harga snapshot = harga yang diketik admin, BUKAN hasil kalkulasi
        ->and((float) $snapshot->final_price)->toEqual(99999.0)
        ->and((float) $snapshot->subtotal)->toEqual(199998.0)
        ->and($snapshot->product_name)->toBe('Produk Lama')
        ->and($snapshot->variant_name)->toBe('Varian Lama');
});

test('status inject bebas langsung ke tahap mana pun', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    foreach (['selesai', 'sampai_wh_indonesia', 'menunggu_denda', 'hangus_permanen'] as $status) {
        $this->actingAs($admin)->post('/office/orders/inject', [
            'user_id' => $customer->id,
            'status' => $status,
            'items' => [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1, 'price' => 10000]],
        ]);
    }

    expect(Order::where('user_id', $customer->id)->pluck('status')->all())
        ->toContain('selesai', 'sampai_wh_indonesia', 'menunggu_denda', 'hangus_permanen');
});

test('order inject tidak memicu efek samping — koin, voucher, notif, tier', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    Coin::factory()->create(['user_id' => $customer->id, 'balance' => 500]);
    [$product] = injectFixture();

    // Inject langsung ke Selesai — status yang normalnya memicu kredit koin & tier
    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1, 'price' => 255000]],
    ]);

    // GUARD (keputusan user): order inject = catatan historis, bukan transaksi baru
    expect(CoinTransaction::count())->toBe(0)
        ->and(Coin::where('user_id', $customer->id)->value('balance'))->toBe(500)
        ->and(UserNotification::count())->toBe(0)
        ->and(Customer::where('user_id', $customer->id)->exists())->toBeFalse();
});

test('order inject tidak butuh bukti bayar', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'pembayaran_diterima',
        'items' => [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1, 'price' => 50000]],
    ]);

    $order = Order::firstOrFail();
    expect($order->payments()->count())->toBe(0)
        ->and($order->status)->toBe('pembayaran_diterima');
});

test('inject tercatat di admin logs', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1, 'price' => 50000]],
    ]);

    expect(AdminLog::where('action', 'create')->where('model', 'Order')->exists())->toBeTrue();
});

test('inject ditolak untuk non-admin', function () {
    $user = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($user)->post('/office/orders/inject', [
        'user_id' => $user->id,
        'status' => 'selesai',
        'items' => [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1, 'price' => 1]],
    ])->assertForbidden();

    expect(Order::count())->toBe(0);
});

test('form inject menampilkan shortcut tambah user dan tombol tambah barang', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/office/orders/inject')->getContent();

    expect($html)->toContain(route('office.users.create'))
        ->toContain('id="inject-add"');
});

test('validasi inject menolak data tidak sah', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => 999999,
        'status' => 'status-ngawur',
        'items' => [],
    ])->assertSessionHasErrors(['user_id', 'status', 'items']);

    expect(Order::count())->toBe(0);
});

test('inject order mengisi tanggal order dari input (PRD 48.2)', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'tanggal_order' => '2024-05-01 10:30',
        'items' => [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1, 'price' => 10000]],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->created_at->format('Y-m-d H:i'))->toBe('2024-05-01 10:30')
        ->and($order->updated_at->format('Y-m-d H:i'))->toBe('2024-05-01 10:30');
});

test('inject order tanpa tanggal order memakai waktu sekarang', function () {
    $this->travelTo(now()); // kunci waktu: asersi isToday() tidak boleh lintas tengah malam

    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1, 'price' => 10000]],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->created_at->isToday())->toBeTrue();
});

test('tanggal order tidak boleh masa depan', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'tanggal_order' => now()->addDay()->format('Y-m-d'),
        'items' => [['product_id' => $product->id, 'variant_id' => null, 'qty' => 1, 'price' => 10000]],
    ])->assertSessionHasErrors('tanggal_order');

    expect(Order::count())->toBe(0);
});

test('form inject membawa image_path produk dan varian', function () {
    $admin = User::factory()->admin()->create();
    $product = productFinal255();
    $product->update(['image_path' => 'products/img-produk.jpg']);
    ProductVariant::factory()->create([
        'product_id' => $product->id,
        'name' => 'Varian Ukuran L',
        'image_path' => 'products/img-varian.jpg',
    ]);

    $this->actingAs($admin)->get('/office/orders/inject')
        ->assertOk()
        ->assertSee('products/img-produk.jpg')
        ->assertSee('products/img-varian.jpg');
});

test('inject order memotong saldo koin user secara nyata', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    $coin = Coin::factory()->create(['user_id' => $customer->id, 'balance' => 50000]);
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'coin_amount' => 10000,
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 100000],
        ],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->coin_spent)->toBe(10000)
        ->and((float) $order->total)->toBe(90000.0)
        ->and($order->discount_type)->toBe(Order::DISCOUNT_COIN)
        ->and($coin->fresh()->balance)->toBe(40000)
        ->and(CoinTransaction::where('order_id', $order->id)->exists())->toBeTrue();
});

test('inject order memakai voucher user dan menandainya terpakai', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    $voucher = \App\Models\Voucher::factory()->create(['nominal' => 25000, 'min_belanja' => 100000, 'is_active' => true]);
    $userVoucher = \App\Models\UserVoucher::factory()->create([
        'user_id' => $customer->id,
        'voucher_id' => $voucher->id,
        'status' => \App\Models\UserVoucher::STATUS_ACTIVE,
    ]);
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'user_voucher_id' => $userVoucher->id,
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 150000],
        ],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect((float) $order->total)->toBe(125000.0)
        ->and($order->user_voucher_id)->toBe($userVoucher->id)
        ->and($order->discount_type)->toBe(Order::DISCOUNT_VOUCHER)
        ->and($userVoucher->fresh()->status)->toBe(\App\Models\UserVoucher::STATUS_USED_AT_CHECKOUT)
        ->and($userVoucher->fresh()->order_id)->toBe($order->id);
});

test('inject order tanpa koin atau voucher tidak crash', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 50000],
        ],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->coin_spent)->toBe(0)
        ->and($order->user_voucher_id)->toBeNull()
        ->and((float) $order->total)->toBe(50000.0);
});

test('halaman inject memuat elemen koin/voucher dengan listener terpasang setelah deklarasi', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/office/orders/inject')->assertOk()->getContent();

    expect(str_contains($html, 'id="inject-coin"'))->toBeTrue()
        ->and(str_contains($html, 'id="inject-voucher"'))->toBeTrue()
        ->and(str_contains($html, 'id="inject-add"'))->toBeTrue();

    $decl = strpos($html, "var coinEl = document.getElementById('inject-coin')");
    $listener = strpos($html, "coinEl.addEventListener('input', recalc)");

    // Regresi: listener pernah dipasang sebelum deklarasi → TypeError → seluruh JS form mati.
    expect($decl)->not->toBeFalse()
        ->and($listener)->not->toBeFalse()
        ->and($listener)->toBeGreaterThan($decl);
});

test('inject order menyimpan alamat pengiriman dan no hp', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'shipping_address' => 'Jl. Merdeka No. 1, Jakarta',
        'shipping_phone' => '081234567890',
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 25000],
        ],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->shipping_address)->toBe('Jl. Merdeka No. 1, Jakarta')
        ->and($order->shipping_phone)->toBe('081234567890');
});

test('form inject: baris cari tidak auto-render & catatan pembeli read-only dengan tombol pensil', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/office/orders/inject')->assertOk()->getContent();

    expect(str_contains($html, 'id="inject-shipping-address"'))->toBeTrue()
        ->and(str_contains($html, 'name="shipping_phone"'))->toBeTrue()
        ->and(str_contains($html, 'id="inject-customer-note-edit"'))->toBeTrue()
        ->and(str_contains($html, 'id="inject-customer-note"'))->toBeTrue()
        // read-only default untuk catatan pembeli
        ->and(preg_match('/id="inject-customer-note"[^>]*readonly/', $html))->toBe(1)
        // regresi: baris produk tidak boleh dirender otomatis saat load
        ->and(str_contains($html, "if (!rowsEl.querySelector('[data-inject-row]'))"))->toBeFalse()
        ->and(str_contains($html, 'id="inject-rows"'))->toBeTrue();
});

test('inject order menolak koin melebihi saldo', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    $coin = Coin::factory()->create(['user_id' => $customer->id, 'balance' => 5000]);
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'coin_amount' => 20000,
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 100000],
        ],
    ])->assertSessionHasErrors('coin_amount');

    expect(Order::where('user_id', $customer->id)->exists())->toBeFalse()
        ->and($coin->fresh()->balance)->toBe(5000);
});

test('inject order menyimpan snapshot alamat terstruktur dari user', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create([
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'kode_pos' => '12120',
    ]);
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'shipping_address' => "Jl. Kebayoran Baru No. 12\nKec. Kebayoran Baru, Jakarta Selatan, DKI Jakarta\nKode Pos: 12120",
        'shipping_phone' => '081234567890',
        'shipping_province' => 'DKI Jakarta',
        'shipping_city' => 'Jakarta Selatan',
        'shipping_district' => 'Kebayoran Baru',
        'shipping_postal_code' => '12120',
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 50000],
        ],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->shipping_province)->toBe('DKI Jakarta')
        ->and($order->shipping_city)->toBe('Jakarta Selatan')
        ->and($order->shipping_district)->toBe('Kebayoran Baru')
        ->and($order->shipping_postal_code)->toBe('12120')
        ->and($order->shipping_address)->toContain('Kode Pos: 12120');
});

test('status global menjadi status terendah dari item yang diinput', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product, $variant] = injectFixture();
    $product2 = Product::factory()->create(['game_id' => $product->game_id, 'name' => 'Produk Kedua']);
    $product3 = Product::factory()->create(['game_id' => $product->game_id, 'name' => 'Produk Ketiga']);

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai', // sengaja salah: harus ditimpa kalkulasi item
        'items' => [
            ['product_id' => $product->id, 'variant_id' => $variant->id, 'qty' => 1, 'price' => 10000, 'status' => 'dikirim_ke_indonesia'],
            ['product_id' => $product2->id, 'qty' => 1, 'price' => 10000, 'status' => 'dikirim_ke_indonesia'],
            ['product_id' => $product3->id, 'qty' => 1, 'price' => 10000, 'status' => 'sedang_diproses'],
        ],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();

    expect($order->status)->toBe('sedang_diproses')
        ->and($order->items()->pluck('status')->sort()->values()->all())
        ->toBe(collect(['dikirim_ke_indonesia', 'dikirim_ke_indonesia', 'sedang_diproses'])->sort()->values()->all());
});

test('item terminal diabaikan saat menghitung status global', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();
    $product2 = Product::factory()->create(['game_id' => $product->game_id, 'name' => 'Produk Refund']);

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 10000, 'status' => 'sedang_diproses'],
            ['product_id' => $product2->id, 'qty' => 1, 'price' => 10000, 'status' => 'dana_dikembalikan'],
        ],
    ])->assertRedirect();

    expect(Order::where('user_id', $customer->id)->firstOrFail()->status)->toBe('sedang_diproses');
});

test('semua item terminal menjadikan status global terminal', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();
    $product2 = Product::factory()->create(['game_id' => $product->game_id, 'name' => 'Produk Batal']);

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 10000, 'status' => 'dana_dikembalikan'],
            ['product_id' => $product2->id, 'qty' => 1, 'price' => 10000, 'status' => 'pembayaran_gagal'],
        ],
    ])->assertRedirect();

    expect(Order::where('user_id', $customer->id)->firstOrFail()->status)->toBeIn(['dana_dikembalikan', 'pembayaran_gagal']);
});

test('inject order mencatat refund qty per item lewat modul refund', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [
            ['product_id' => $product->id, 'qty' => 3, 'price' => 100000, 'refunded_qty' => 1],
        ],
    ])->assertRedirect();

    $order = Order::where('user_id', $customer->id)->firstOrFail();
    $item = $order->items()->firstOrFail();
    $refund = \App\Models\Refund::where('order_id', $order->id)->firstOrFail();

    // Qty 3, 1 direfund → refunded_qty bertambah; total order BEKU (refund tercatat
    // di tabel refund, aturan baru 28 Nov — subtotal/total tidak dimutasi).
    expect($item->refunded_qty)->toBe(1)
        ->and((float) $order->subtotal)->toBe(300000.0)
        ->and((float) $order->total)->toBe(300000.0)
        ->and($refund->status)->toBe(\App\Models\Refund::STATUS_COMPLETED)
        ->and($refund->type)->toBe(\App\Models\Refund::TYPE_PARTIAL)
        ->and((float) $refund->amount)->toBe(100000.0);
});

test('inject menolak refund qty melebihi qty item', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 10000, 'refunded_qty' => 2],
        ],
    ])->assertSessionHasErrors('items.0.refunded_qty');

    expect(Order::count())->toBe(0);
});

test('form inject memakai tabel item & ringkasan ala woocommerce', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/office/orders/inject')->assertOk()->getContent();

    expect($html)->toContain('>Gambar</th>')
        ->toContain('data-row-sku')
        ->toContain('data-row-qty-note')
        ->toContain('Total Pesanan')
        ->toContain('Pembayaran Bersih')
        ->toContain('Pengembalian Dana');
});

test('status item yang tidak dikenal ditolak', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->create();
    [$product] = injectFixture();

    $this->actingAs($admin)->post('/office/orders/inject', [
        'user_id' => $customer->id,
        'status' => 'selesai',
        'items' => [
            ['product_id' => $product->id, 'qty' => 1, 'price' => 10000, 'status' => 'status_ngawur'],
        ],
    ])->assertSessionHasErrors('items.0.status');

    expect(Order::where('user_id', $customer->id)->exists())->toBeFalse();
});
