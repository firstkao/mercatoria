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

    // streamedContent() sudah mengembalikan isi stream — tidak lewat output buffer.
    return $response->streamedContent();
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
    // Factory mengirim is_active=true — status eksplisit DRAFT akan tertimpa model
    // (is_active menang), jadi produk draf dibuat lewat is_active=false.
    Product::factory()->create(['sku' => 'DRAFT-1', 'is_active' => false]);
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

test('impor ulang CSV sama menambah salinan baru — 1 produk diimpor 2x jadi 2', function () {
    // Impor ala injeksi: setiap baris jadi entri baru. SKU bentrok dibuatkan
    // unik (suffix -2), varian salinannya menempel induk salinannya.
    // Impor butuh game induk (fallback: game pertama) — CSV tanpa nama game.
    \App\Models\Game::factory()->create();

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."variable,Reog,REOG-2,,100,300,tersedia,draft,,,,,\n"
        ."variation,Phainon,REOG-2-PH,REOG-2,120,300,tersedia,,,,,,\n";

    foreach ([1, 2] as $_) {
        $this->actingAs($this->admin)
            ->post('/office/products/import', ['file' => csvUpload($csv)])
            ->assertRedirect(route('office.products.index'));
    }

    expect(Product::where('sku', 'REOG-2')->count())->toBe(1)
        ->and(Product::where('sku', 'REOG-2-2')->count())->toBe(1)
        ->and(Product::count())->toBe(2)
        // Varian salinan kedua menempel induk salinan kedua.
        ->and(ProductVariant::where('sku', 'REOG-2-PH-2')->value('product_id'))->toBe(Product::where('sku', 'REOG-2-2')->value('id'))
        ->and((float) ProductVariant::where('sku', 'REOG-2-PH-2')->value('price_rmb'))->toEqual(120.0);
});

test('impor tidak menimpa data produk lama — SKU sama jadi salinan baru dengan SKU unik', function () {
    // Produk lama sudah diedit lewat web: tetap utuh. Baris CSV dengan SKU
    // yang sama masuk sebagai salinan baru (EDIT-1-2), bukan menimpa.
    $lama = Product::factory()->create([
        'sku' => 'EDIT-1',
        'name' => 'Reog Premium (editan)',
        'price_rmb' => 999,
        'availability' => 'habis',
    ]);

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."simple,Reog Premium Sumber CSV,EDIT-1,,55,150,tersedia,published,,,,,\n"
        ."simple,Produk Benar-Benar Baru,BARU-9,,80,200,tersedia,draft,,,,,\n";

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'));

    $lama->refresh();
    expect($lama->name)->toBe('Reog Premium (editan)')
        ->and((float) $lama->price_rmb)->toEqual(999.0)
        ->and($lama->availability)->toBe('habis')
        ->and(Product::where('sku', 'EDIT-1')->count())->toBe(1)
        // Salinan baru dengan SKU unik + produk baru dari baris lain.
        ->and(Product::where('sku', 'EDIT-1-2')->value('name'))->toBe('Reog Premium Sumber CSV')
        ->and((float) Product::where('sku', 'EDIT-1-2')->value('price_rmb'))->toEqual(55.0)
        ->and(Product::where('sku', 'BARU-9')->exists())->toBeTrue()
        ->and(Product::count())->toBe(3);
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

test('impor tidak pernah menghapus produk di luar CSV — nambah, bukan replace (umpan pemilik)', function () {
    // Keputusan desain: impor hanya menambah. Mode "sinkron" yang menghapus
    // katalog di luar CSV dipensiunkan — dulu popup confirm() asing gampang
    // mengarahkan pemilik ke mode hapus.
    Product::factory()->create(['sku' => 'LAMA-1']);
    Product::factory()->create(['sku' => 'LAMA-2']);

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."simple,Produk Baru,BARU-1,,100,200,tersedia,draft,,,,,\n";

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv), 'mode' => 'sync'])
        ->assertRedirect(route('office.products.index'));

    expect(Product::where('sku', 'BARU-1')->exists())->toBeTrue()
        ->and(Product::where('sku', 'LAMA-1')->exists())->toBeTrue()
        ->and(Product::where('sku', 'LAMA-2')->exists())->toBeTrue()
        ->and(Product::count())->toBe(3);
});

test('impor lima produk lama tetap utuh saat CSV berisi produk baru saja (skenario pemilik)', function () {
    $lama = collect(['KAOS-1', 'KAOS-2', 'GANTUNGAN-1', 'STIKER-1', 'POSTER-1'])
        ->map(fn ($sku) => Product::factory()->create(['sku' => $sku]));

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."simple,Reog Baru A,REOG-A,,50,100,tersedia,draft,,,,,\n"
        ."simple,Reog Baru B,REOG-B,,60,110,tersedia,draft,,,,,\n";

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'));

    expect(Product::count())->toBe(7)
        ->and($lama->every(fn ($p) => $p->fresh()->exists))->toBeTrue()
        ->and(Product::where('sku', 'REOG-A')->exists())->toBeTrue()
        ->and(Product::where('sku', 'REOG-B')->exists())->toBeTrue();
});

test('halaman products menampilkan tombol Ekspor & Impor CSV tanpa popup asing', function () {
    $this->actingAs($this->admin)->get('/office/products')
        ->assertOk()
        ->assertSee('Ekspor CSV')
        ->assertSee('Impor CSV')
        ->assertSee(route('office.products.export'), false)
        ->assertSee(route('office.products.import'), false)
        // Popup confirm()/alert() asing dilarang — impor langsung diproses.
        ->assertDontSee('Mode SINKRON', false)
        ->assertDontSee('submitImportCsv', false);
});

test('export & import katalog ditolak untuk non-admin', function () {
    $customer = User::factory()->create();
    $csv = "tipe,nama,sku\nsimple,X,X-1\n";

    $this->actingAs($customer)->get('/office/products/export')->assertForbidden();
    $this->actingAs($customer)->post('/office/products/import', ['file' => csvUpload($csv)])->assertForbidden();
});
