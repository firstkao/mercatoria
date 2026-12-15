<?php

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Ekspor/impor katalog CSV dari /office/products. Kontrak utama: berkas hasil
 * EKSPOR bisa langsung di-IMPOR kembali (round-trip) tanpa kehilangan data.
 */
function csvUpload(string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'catalog').'.csv';
    file_put_contents($path, $content);

    return new UploadedFile($path, 'produk.csv', 'text/csv', null, true);
}

function exportedCsv(User $admin, array $params = []): string
{
    $response = test()->actingAs($admin)->get('/office/products/export'.($params ? '?'.http_build_query($params) : ''));
    $response->assertOk();

    ob_start();
    $response->streamedContent();
    $content = (string) ob_get_clean();

    return $content;
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('ekspor CSV memuat produk dan baris variannya dengan header yang dikenali importer', function () {
    $product = Product::factory()->create([
        'name' => 'Reog Premium',
        'sku' => 'REOG-001',
        'type' => Product::TYPE_VARIABLE,
        'status' => Product::STATUS_PUBLISHED,
    ]);
    $product->variants()->create(['name' => 'Phainon', 'sku' => 'REOG-001-PH', 'price_rmb' => 100, 'weight_gram' => 300]);
    $product->tags()->attach(Tag::factory()->create(['name' => 'Terlaris', 'slug' => 'terlaris']));

    $csv = exportedCsv($this->admin);
    $lines = array_values(array_filter(explode("\n", str_replace("\r", '', $csv))));

    expect($csv)->toStartWith("\xEF\xBB\xBF") // BOM: Excel aman
        ->and(trim($lines[0], "\xEF\xBB\xBF"))->toBe('tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar');

    $barisProduk = array_map('str_getcsv', $lines);
    $produk = collect($barisProduk)->firstWhere(2, 'REOG-001');
    $varian = collect($barisProduk)->firstWhere(2, 'REOG-001-PH');

    expect($produk[0])->toBe('variable')
        ->and($produk[7])->toBe('published')
        ->and($produk[10])->toBe('terlaris')
        ->and($varian[0])->toBe('variation')
        ->and($varian[3])->toBe('REOG-001')   // induk = SKU produk
        ->and($varian[5])->toBe('300');
});

test('ekspor mengikuti filter status yang sedang aktif', function () {
    Product::factory()->create(['sku' => 'DRAFT-1', 'status' => Product::STATUS_DRAFT]);
    Product::factory()->create(['sku' => 'PUB-1', 'status' => Product::STATUS_PUBLISHED]);

    $csv = exportedCsv($this->admin, ['status' => 'published']);

    expect($csv)->toContain('PUB-1')
        ->and($csv)->not->toContain('DRAFT-1');
});

test('impor CSV round-trip dari hasil ekspor mengembalikan produk + varian (mode update)', function () {
    $product = Product::factory()->create(['name' => 'Reog Premium', 'sku' => 'REOG-001', 'type' => Product::TYPE_VARIABLE]);
    $product->variants()->create(['name' => 'Phainon', 'sku' => 'REOG-001-PH', 'price_rmb' => 100, 'weight_gram' => 300]);

    $csv = exportedCsv($this->admin);

    // Skenario "katalog dikosongkan lalu impor ulang".
    $product->delete();
    expect(Product::count())->toBe(0);

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv), 'mode' => 'update'])
        ->assertRedirect(route('office.products.index'));

    $produkBaru = Product::where('sku', 'REOG-001')->firstOrFail();
    $varian = ProductVariant::where('sku', 'REOG-001-PH')->firstOrFail();

    expect($produkBaru->name)->toBe('Reog Premium')
        ->and($produkBaru->type)->toBe(Product::TYPE_VARIABLE)
        ->and($varian->product_id)->toBe($produkBaru->id)
        ->and((int) $varian->weight_gram)->toBe(300);
});

test('impor ulang bersifat idempoten — tidak menggandakan produk/varian dengan SKU sama', function () {
    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."variable,Reog,REOG-2,,100,300,tersedia,draft,,,,,\n"
        ."variation,Phainon,REOG-2-PH,REOG-2,120,300,tersedia,,,,,,\n";

    foreach ([1, 2] as $_) {
        $this->actingAs($this->admin)
            ->post('/office/products/import', ['file' => csvUpload($csv)])
            ->assertRedirect(route('office.products.index'));
    }

    expect(Product::where('sku', 'REOG-2')->count())->toBe(1)
        ->and(ProductVariant::where('sku', 'REOG-2-PH')->count())->toBe(1)
        ->and((float) ProductVariant::where('sku', 'REOG-2-PH')->value('price_rmb'))->toEqual(120.0);
});

test('impor varian tanpa induk yang dikenal dilewati dan dilaporkan', function () {
    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."variation,Yatim,YATIM-1,TIDAK-ADA,10,100,tersedia,,,,,,\n";

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'))
        ->assertSessionHas('error');

    expect(ProductVariant::where('sku', 'YATIM-1')->exists())->toBeFalse();
});

test('mode sinkron menghapus produk yang tidak ada di CSV', function () {
    Product::factory()->create(['sku' => 'DIPERTAHANKAN']);
    $dihapus = Product::factory()->create(['sku' => 'HILANG']);

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."simple,Produk Lama,DIPERTAHANKAN,,100,200,tersedia,draft,,,,,\n";

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv), 'mode' => 'sync'])
        ->assertRedirect(route('office.products.index'));

    expect(Product::where('sku', 'HILANG')->exists())->toBeFalse()
        ->and(Product::where('sku', 'DIPERTAHANKAN')->exists())->toBeTrue()
        ->and($dihapus->fresh())->toBeNull();
});

test('halaman products menampilkan tombol Ekspor & Impor CSV', function () {
    $this->actingAs($this->admin)->get('/office/products')
        ->assertOk()
        ->assertSee('Ekspor CSV')
        ->assertSee('Impor CSV')
        ->assertSee(route('office.products.export'), false)
        ->assertSee(route('office.products.import'), false);
});

test('export & import katalog ditolak untuk non-admin', function () {
    $customer = User::factory()->create();
    $csv = "tipe,nama,sku\nsimple,X,X-1\n";

    $this->actingAs($customer)->get('/office/products/export')->assertForbidden();
    $this->actingAs($customer)->post('/office/products/import', ['file' => csvUpload($csv)])->assertForbidden();
});
