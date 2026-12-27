<?php

use App\Models\Cart;
use App\Models\Coin;
use App\Models\Customer;
use App\Models\Game;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\ProductAttributeValue;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\SplitBox;
use App\Models\SplitBoxBatch;
use App\Models\SplitBoxBatchSlot;
use App\Models\SplitBoxSlot;
use App\Models\Store;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use App\Contracts\HostResolver;
use App\Models\Developer;
use App\Services\Cart\CheckoutService;
use App\Services\Order\OrderStatusService;
use App\Services\SplitBox\SplitBoxService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Produk dengan harga tayang final Rp 255.000.
 * (Semula contoh PRD 20.7: 58 RMB, 500g, store 100/7. Faktor ongkir BTM->JKT 0,5
 * — keputusan pemilik 3 Des — menggeser harga 58 RMB jadi 240.000, maka harga
 * dinaikkan ke 62 RMB agar fixture tetap 255.000 dan seluruh money-path test
 * yang mem-pin nominal itu tidak bergeming.)
 */
function productFinal255(): Product
{
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    return Product::factory()->create([
        'price_rmb' => 62,
        'weight_gram' => 500,
        'store_id' => $store->id,
    ]);
}

/**
 * Produk dengan harga tayang final Rp 85.000 (modal 75.000 → +11% → CEILING).
 */
function productFinal85(): Product
{
    return Product::factory()->create([
        'price_rmb' => 25,
        'weight_gram' => 0,
        'store_id' => null,
    ]);
}

/**
 * UploadedFile gambar noise deterministik — konten "ramat" seperti screenshot/foto
 * asli sehingga hasil kompresi nyata (bukan blok warna solid yang selalu menciut).
 */
function noisyUploadedImage(string $name, int $width, int $height): UploadedFile
{
    $isPng = str_ends_with(strtolower($name), '.png');
    $im = imagecreatetruecolor($width, $height);

    if ($isPng) {
        imagealphablending($im, false);
        imagesavealpha($im, true);
    }

    $palette = [];
    for ($i = 0; $i < 4096; $i++) {
        $palette[$i] = $isPng
            ? imagecolorallocatealpha($im, ($i * 17) % 256, ($i * 29) % 256, ($i * 43) % 256, $i % 128)
            : imagecolorallocate($im, ($i * 17) % 256, ($i * 29) % 256, ($i * 43) % 256);
    }

    for ($y = 0; $y < $height; $y++) {
        for ($x = 0; $x < $width; $x++) {
            $k = ($x * 137 + $y * 251 + intdiv($x * $y, 7)) & 4095;
            imagesetpixel($im, $x, $y, $palette[$k]);
        }
    }

    $target = tempnam(sys_get_temp_dir(), 'noisy').'.'.$name;
    if ($isPng) {
        imagepng($im, $target);
    } else {
        imagejpeg($im, $target, 95);
    }
    imagedestroy($im);

    return new UploadedFile(
        $target,
        $name,
        $isPng ? 'image/png' : 'image/jpeg',
        null,
        true
    );
}

/**
 * Payload default POST /register.
 */
function registerPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Budi Santoso',
        'tgl_lahir' => '1998-08-15',
        'no_hp' => '081234567890',
        'email' => 'budi@example.com',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Melati No. 10, RT 01 / RW 02',
        'kode_pos' => '12120',
        'password' => 'password123',
        'password_confirmation' => 'password123',
        'agree_tnc' => '1',
        'agree_privacy' => '1',
    ], $overrides);
}

/**
 * Payload default POST /checkout (harga selalu dihitung ulang di server).
 */
function checkoutPayload(array $overrides = []): array
{
    return array_merge([
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
        'customer_note' => 'bubble wrap extra',
    ], $overrides);
}

/**
 * Cap refund (aturan A revisi, pemilik 4 Des 2026) butuh pembayaran terverifikasi —
 * bikin Payment VERIFIED penuh untuk order uji yang belum punya.
 */
function payOrderVerified(Order $order): void
{
    if (! $order->payments()
        ->where('status', Payment::STATUS_VERIFIED)
        ->where('type', '!=', Payment::TYPE_REFUND)
        ->exists()) {
        Payment::create([
            'order_id' => $order->id, 'type' => Payment::TYPE_FULL, 'method' => 'bca',
            'amount' => (float) $order->tagihan_web, 'file_path' => 'test/'.$order->no_order.'.jpg',
            'status' => Payment::STATUS_VERIFIED, 'verified_by' => 1,
            'verified_at' => now(), 'uploaded_at' => now(),
        ]);
    }
}

/**
 * Buat order nyata via CheckoutService (produk final Rp 255.000).
 *
 * @return array{0: User, 1: Order}
 */
function placeTestOrder(?User $user = null): array
{
    $user ??= User::factory()->create();

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $order = app(CheckoutService::class)->placeOrder(
        $user,
        [$cart->id],
        [
            'platform' => 'toco',
            'scheme' => 'fp',
            'payment_method' => 'bca',
            'discount_type' => 'none',
            'customer_note' => null,
        ]
    );

    return [$user, $order];
}

/**
 * Order dengan diskon koin (produk final Rp 255.000; maks 5% = 12.750).
 *
 * @return array{0: User, 1: Order}
 */
function placeOrderUsingCoin(int $coinAmount = 12750): array
{
    $user = User::factory()->create();
    Coin::factory()->create(['user_id' => $user->id, 'balance' => $coinAmount]);

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $order = app(CheckoutService::class)->placeOrder(
        $user,
        [$cart->id],
        [
            'platform' => 'toco',
            'scheme' => 'fp',
            'payment_method' => 'bca',
            'discount_type' => 'coin',
            'coin_amount' => $coinAmount,
            'customer_note' => null,
        ]
    );

    return [$user, $order];
}

/**
 * Order dengan diskon voucher (nominal 25.000).
 *
 * @return array{0: User, 1: Order, 2: UserVoucher}
 */
function placeOrderUsingVoucher(): array
{
    $user = User::factory()->create();
    $voucher = Voucher::factory()->create(['nominal' => 25000, 'min_belanja' => 100000, 'is_active' => true]);
    $userVoucher = UserVoucher::factory()->create([
        'user_id' => $user->id,
        'voucher_id' => $voucher->id,
        'status' => 'active',
    ]);

    $cart = Cart::factory()->create([
        'user_id' => $user->id,
        'product_id' => productFinal255()->id,
        'qty' => 1,
    ]);

    $order = app(CheckoutService::class)->placeOrder(
        $user,
        [$cart->id],
        [
            'platform' => 'toco',
            'scheme' => 'fp',
            'payment_method' => 'bca',
            'discount_type' => 'voucher',
            'user_voucher_id' => $userVoucher->id,
            'customer_note' => null,
        ]
    );

    return [$user, $order, $userVoucher];
}

/**
 * Majukan order sampai status Selesai lewat jalur resmi.
 */
function advanceToSelesai(Order $order): void
{
    $statuses = app(OrderStatusService::class);

    foreach ([
        'ditahan',
        'pembayaran_diterima',
        'sedang_diproses',
        'sampai_wh_china',
        'dikirim_ke_indonesia',
        'bea_cukai',
        'sampai_wh_indonesia',
        'menunggu_pelunasan_pengambilan',
        'sedang_dikemas',
        'sedang_dikirim',
        'selesai',
    ] as $status) {
        $statuses->changeStatus($order, $status, 'admin');
    }
}

/**
 * Produk Split Box: 1 hot_1 + 2 normal, harga/berat sama (PRD 49.5).
 *
 * @return array{user: User, product: Product, splitBox: SplitBox, hot: SplitBoxSlot, normalA: SplitBoxSlot, normalB: SplitBoxSlot, batch: SplitBoxBatch}
 */
function splitBoxFixture(int $stockPerSlot = 1): array
{
    $user = User::factory()->create();
    $game = Game::factory()->create();
    $store = Store::factory()->create(['min_belanja_rmb' => 100, 'ongkir_rmb' => 7]);

    $product = Product::factory()->create([
        'game_id' => $game->id,
        'store_id' => $store->id,
        'type' => 'variable',
        'is_split_box' => true,
        'price_rmb' => 58,
        'weight_gram' => 50,
    ]);

    $splitBox = SplitBox::create([
        'product_id' => $product->id,
    ]);

    $makeSlot = function (string $name, int $modifier, int $sort) use ($product, $splitBox): SplitBoxSlot {
        return makeSplitSlot($splitBox, $product, $name, $modifier, $sort);
    };

    $hot = $makeSlot('Hot', 1, 0);
    $normalA = $makeSlot('Normal A', 0, 1);
    $normalB = $makeSlot('Normal B', 0, 2);

    $batch = SplitBoxBatch::create([
        'split_box_id' => $splitBox->id,
        'batch_no' => 1,
        'status' => 'open',
    ]);

    foreach ([$hot, $normalA, $normalB] as $slot) {
        SplitBoxBatchSlot::create([
            'batch_id' => $batch->id,
            'slot_id' => $slot->id,
            'qty_total' => $stockPerSlot,
            'qty_taken' => 0,
        ]);
    }

    return compact('user', 'product', 'splitBox', 'hot', 'normalA', 'normalB', 'batch');
}

/**
 * Buat varian + slot split box. $modifier > 0 = karakter "hot" (butuh N normal),
 * diambil dari attribute value modifier (model baru, bukan split_role).
 */
function makeSplitSlot(SplitBox $splitBox, Product $product, string $name, int $modifier, int $sort): SplitBoxSlot
{
    $variant = ProductVariant::factory()->create([
        'product_id' => $product->id,
        'name' => $name,
        'price_rmb' => 58,
        'weight_gram' => 50,
    ]);

    if ($modifier > 0) {
        $attribute = ProductAttribute::create(['product_id' => $product->id, 'name' => 'Role']);
        $value = ProductAttributeValue::create([
            'product_attribute_id' => $attribute->id,
            'value' => $name,
            'modifier' => $modifier,
        ]);
        $variant->attributeValues()->sync([$value->id]);
    }

    return SplitBoxSlot::create([
        'split_box_id' => $splitBox->id,
        'variant_id' => $variant->id,
        'qty_per_box' => 1,
        'sort_order' => $sort,
    ]);
}

/**
 * Buat cart bundle Split Box + placeOrder (qty per slot 1).
 *
 * @param  array<int, SplitBoxSlot>  $slots
 * @param  array<string, mixed>  $extra  data checkout tambahan (mis. diskon koin/voucher)
 * @return array{0: User, 1: Order, 2: string}
 */
function placeSplitBoxOrder(User $user, Product $product, array $slots, int $qty = 1, array $extra = []): array
{
    $bundleId = (string) Str::uuid();
    $cartIds = [];

    foreach ($slots as $slot) {
        $cart = Cart::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'variant_id' => $slot->variant_id,
            'qty' => $qty,
            'bundle_group_id' => $bundleId,
        ]);
        $cartIds[] = $cart->id;
    }

    $order = app(CheckoutService::class)->placeOrder($user, $cartIds, array_merge([
        'platform' => 'toco',
        'scheme' => 'fp',
        'payment_method' => 'bca',
        'discount_type' => 'none',
        'customer_note' => null,
    ], $extra));

    return [$user, $order, $bundleId];
}

/**
 * Order dengan nilai terhitung ke progress tier (PRD 50): mensimulasikan order
 * yang sudah mencapai Sedang Diproses, dengan tanggal hitung & nominal arbitrer.
 * Dipakai test tier window bergulir (AMANDEMEN v4.19 / D11).
 *
 * @param  float  $amount  nominal yang dihitung ke tier
 * @param  string|null  $countedAt  tanggal tier_counted_at (format Y-m-d); null = sekarang
 */
function tierCountedOrder(User $user, float $amount, ?string $countedAt = null): Order
{
    [, $order] = placeTestOrder($user);

    $order->update([
        'total' => $amount,
        'tier_counted_at' => $countedAt ? Carbon::parse($countedAt) : now(),
        'tier_counted_amount' => $amount,
    ]);

    Customer::where('user_id', $user->id)->increment('total_belanja', $amount);

    return $order;
}

/**
 * User + Customer dasar siap test tier (state MVP, tier silver).
 *
 * @param  array<string, mixed>  $userAttrs
 * @return array{0: User, 1: Customer}
 */
function tierUser(array $userAttrs = []): array
{
    $user = User::factory()->create($userAttrs);
    $customer = Customer::factory()->create([
        'user_id' => $user->id,
        'tier' => 'classic',
        'total_belanja' => 0,
        'current_state' => 'MVP',
    ]);

    return [$user, $customer];
}

/**
 * Resolver DNS palsu: peta IP → PTR, dan host → IP balik.
 *
 * Ditaruh di sini karena dipakai lebih dari satu file test (CatalogPageTest dan
 * CrawlerVerificationTest). Kalau tetap di file test, satu file saja gagal jalan
 * dengan "undefined function" saat dijalankan sendirian.
 *
 * @param  array<string, array<int, string>>  $map
 */
function fakeHosts(array $map): HostResolver
{
    return new class($map) implements HostResolver
    {
        public function __construct(private array $map) {}

        public function reverse(string $ip): array
        {
            return $this->map[$ip] ?? [];
        }

        public function forward(string $host): array
        {
            return $this->map[$host] ?? [];
        }
    };
}

/** Service SplitBox untuk test (dipakai lintas file SplitBox*). */
function splitBoxService(): SplitBoxService
{
    return app(SplitBoxService::class);
}

/**
 * Payload pembuatan produk untuk test upload gambar (dipakai lintas file).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function productUploadPayload(array $overrides = []): array
{
    return array_merge([
        'game_id' => Game::factory()->create()->id,
        'developer_id' => Developer::factory()->create()->id,
        'store_id' => Store::factory()->create()->id,
        'name' => 'Produk Gambar',
        'sku' => 'IMG-'.uniqid(),
        'price_rmb' => 58,
        'weight_gram' => 100,
        'type' => 'single',
        'availability' => 'tersedia',
        'is_active' => 1,
    ], $overrides);
}

/** Tulis setting uji lalu invalidate cache gabungan settings (dipakai lintas test reseller/settings). */
function setSettings(array $kv): void
{
    foreach ($kv as $key => $value) {
        Setting::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value, 'type' => 'string', 'group' => 'reseller']
        );
    }
    Cache::forget('app_settings_all');
}
