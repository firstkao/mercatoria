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

    // Header: harga/berat/stok cuma SATU kolom (dibaca menurut `tipe` baris),
    // atribut = penentu varian, nama varian TIDAK ditulis (dibentuk dari
    // nilainya). kategori_merch / gambar / deskripsi_gambar / induk tidak ikut.
    expect($csv)->toStartWith("\xEF\xBB\xBF") // BOM: Excel aman
        ->and(trim($lines[0], "\xEF\xBB\xBF"))->toBe(
            'tipe,nama_produk,sku_produk,status,ketersediaan,price_rmb,berat_gram,toko,tags,'
            .'atribut1_nama,atribut1_nilai,atribut2_nama,atribut2_nilai,atribut3_nama,atribut3_nilai,'
            .'sku_varian,sku_induk'
        );

    $barisProduk = array_map('str_getcsv', $lines);
    $produk = collect($barisProduk)->firstWhere(2, 'REOG-001');
    $varian = collect($barisProduk)->firstWhere(15, 'REOG-001-PH');

    // Setiap baris selebar header — tanpa ini kolom bergeser dan berkas hasil
    // ekspor rusak saat diimpor balik.
    foreach (array_slice($barisProduk, 1) as $row) {
        expect($row)->toHaveCount(count($barisProduk[0]));
    }

    expect($produk[0])->toBe('variable')
        ->and($produk[1])->toBe('Reog Premium')    // nama_produk
        ->and($produk[2])->toBe('REOG-001')        // sku_produk
        ->and($produk[3])->toBe('published')
        ->and($produk[8])->toBe('terlaris')        // tags
        // Harga & berat milik varian — baris induk variable dikosongkan.
        ->and($produk[5])->toBe('')
        ->and($produk[6])->toBe('')
        // Baris varian memakai kolom yang sama, identitasnya di kolom varian.
        ->and($varian[0])->toBe('variation')
        ->and($varian[1])->toBe('')                // nama_produk
        ->and($varian[5])->toBe('100')             // price_rmb = harga varian
        ->and($varian[6])->toBe('300')             // berat_gram = berat varian
        ->and($varian[15])->toBe('REOG-001-PH')    // sku_varian
        ->and($varian[16])->toBe('REOG-001');      // sku_induk = SKU produk
});

test('produk SIMPLE tetap mengekspor harga & berat induknya', function () {
    Product::factory()->create([
        'sku' => 'SIMPLE-1',
        'type' => Product::TYPE_SINGLE,
        'price_rmb' => 55,
        'weight_gram' => 450,
    ]);

    $lines = array_map('str_getcsv', array_values(array_filter(explode("\n", str_replace("\r", '', exportedCsv($this->admin))))));

    // Produk simple TIDAK punya atribut: sel atributnya tetap harus dipad
    // sampai selebar header, kalau tidak kolom harga/varian bergeser.
    foreach (array_slice($lines, 1) as $row) {
        expect($row)->toHaveCount(count($lines[0]));
    }

    array_shift($lines);
    $baris = collect($lines)->firstWhere(2, 'SIMPLE-1');

    expect($baris[0])->toBe('simple')
        ->and($baris[5])->toBe('55')     // price_rmb — milik induk
        ->and($baris[6])->toBe('450')    // berat_gram — milik induk
        ->and($baris[15])->toBe('');     // sku_varian kosong: bukan baris varian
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
    // Impor ala injeksi: setiap baris jadi entri baru. SKU induk bentrok
    // dibuatkan unik (suffix -2); SKU varian ikut CSV apa adanya — boleh sama
    // antar produk (ala WooCommerce), yang membedakan induknya.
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
        // SKU varian identik antar produk — gak diberi akhiran, yang beda induknya.
        ->and(ProductVariant::where('sku', 'REOG-2-PH')->count())->toBe(2)
        ->and(ProductVariant::where('sku', 'REOG-2-PH')->where('product_id', Product::where('sku', 'REOG-2-2')->value('id'))->value('price_rmb'))->toBe('120.00')
        ->and((float) ProductVariant::where('sku', 'REOG-2-PH')->where('product_id', Product::where('sku', 'REOG-2')->value('id'))->value('price_rmb'))->toEqual(120.0);
});

test('impor CSV menghormati status draft, hidden, published, dan default draft', function () {
    \App\Models\Game::factory()->create();

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."simple,Draf Impor,DRAFT-IMP,,50,100,tersedia,draft,,,,,\n"
        ."simple,Disembunyikan Impor,HIDDEN-IMP,,50,100,tersedia,hidden,,,,,\n"
        ."simple,Terbit Impor,PUB-IMP,,50,100,tersedia,published,,,,,\n"
        ."simple,Tanpa Status Impor,BLANK-IMP,,50,100,tersedia,,,,,,\n";

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'));

    $draft = Product::where('sku', 'DRAFT-IMP')->firstOrFail();
    $hidden = Product::where('sku', 'HIDDEN-IMP')->firstOrFail();
    $published = Product::where('sku', 'PUB-IMP')->firstOrFail();
    $blank = Product::where('sku', 'BLANK-IMP')->firstOrFail();

    expect($draft->status)->toBe(Product::STATUS_DRAFT)
        ->and($draft->is_active)->toBeFalse()
        ->and($hidden->status)->toBe(Product::STATUS_HIDDEN)
        ->and($hidden->is_active)->toBeFalse()
        ->and($published->status)->toBe(Product::STATUS_PUBLISHED)
        ->and($published->is_active)->toBeTrue()
        ->and($blank->status)->toBe(Product::STATUS_DRAFT)
        ->and($blank->is_active)->toBeFalse();
});

test('dua produk beda boleh punya varian ber-SKU sama', function () {
    \App\Models\Game::factory()->create();
    $productA = Product::factory()->create(['sku' => 'AAA-1', 'type' => Product::TYPE_VARIABLE]);
    $productB = Product::factory()->create(['sku' => 'BBB-1', 'type' => Product::TYPE_VARIABLE]);

    $variantA = $productA->variants()->create(['name' => 'Phainon', 'sku' => 'PH-1', 'price_rmb' => 10, 'weight_gram' => 100, 'availability' => 'tersedia']);
    $variantB = $productB->variants()->create(['name' => 'Phainon', 'sku' => 'PH-1', 'price_rmb' => 20, 'weight_gram' => 100, 'availability' => 'tersedia']);

    expect(ProductVariant::where('sku', 'PH-1')->count())->toBe(2)
        ->and($variantA->fresh()->product_id)->toBe($productA->id)
        ->and($variantB->fresh()->product_id)->toBe($productB->id);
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

test('impor ditolak total bila ada varian yang induknya tidak dikenal', function () {
    // Impor bersifat injektif: kalau sebagian baris tetap masuk, pemilik yang
    // membetulkan CSV lalu mengimpor ulang akan menggandakan produk yang tadi
    // sudah berhasil (SKU jadi -2, -3, …). Jadi berkas dengan varian yatim
    // dibatalkan utuh — termasuk baris yang sebenarnya valid.
    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."simple,Produk Valid,VALID-1,,100,200,tersedia,draft,,,,,\n"
        ."variation,Yatim,YATIM-1,TIDAK-ADA,10,100,tersedia,,,,,,\n";

    $this->actingAs($this->admin)
        ->from('/office/products')
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect('/office/products')
        ->assertSessionHas('error');

    expect(ProductVariant::where('sku', 'YATIM-1')->exists())->toBeFalse()
        ->and(Product::where('sku', 'VALID-1')->exists())->toBeFalse()
        ->and(Product::count())->toBe(0);
});

test('pesan penolakan menyebut nomor baris, SKU varian, dan SKU induk', function () {
    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status\n"
        ."variable,Produk A,A,,100,200,tersedia,draft\n"
        ."variation,Yatim,YATIM-9,INDUK-HILANG,10,100,tersedia,\n";

    $this->actingAs($this->admin)
        ->from('/office/products')
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect('/office/products')
        ->assertSessionHas('error');

    $pesan = (string) session('error');

    expect($pesan)->toContain('Impor dibatalkan')
        ->and($pesan)->toContain('baris 3')
        ->and($pesan)->toContain('YATIM-9')
        ->and($pesan)->toContain('INDUK-HILANG');
});

test('varian boleh ditulis sebelum baris induknya di berkas', function () {
    // Urutan baris bukan syarat: gerbang memeriksa SELURUH berkas lebih dulu.
    \App\Models\Game::factory()->create();

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status\n"
        ."variation,Varian Satu,VAR-DULU-1,INDUK-BELAKANG,120,300,tersedia,\n"
        ."variable,Produk Belakang,INDUK-BELAKANG,,100,200,tersedia,draft\n";

    $this->actingAs($this->admin)
        ->from('/office/products')
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'))
        ->assertSessionMissing('error');

    expect(Product::where('sku', 'INDUK-BELAKANG')->exists())->toBeTrue()
        ->and(ProductVariant::where('sku', 'VAR-DULU-1')->exists())->toBeTrue();
});

test('induk yang hanya ada di katalog tetap sah — variannya menempel ke produk lama', function () {
    $lama = Product::factory()->create(['sku' => 'LAMA-INDUK', 'type' => Product::TYPE_VARIABLE]);

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status\n"
        ."variation,Varian Baru,VAR-BARU-1,LAMA-INDUK,120,300,tersedia,\n";

    $this->actingAs($this->admin)
        ->from('/office/products')
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'))
        ->assertSessionMissing('error');

    expect(ProductVariant::where('sku', 'VAR-BARU-1')->value('product_id'))->toBe($lama->id);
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

test('semua varian produk A selalu berinduk ke satu produk A — urutan baris & SKU kembar tidak mengganggu', function () {
    \App\Models\Game::factory()->create();

    // Varian ditulis SEBELUM baris induknya — tidak boleh tercecer.
    // Baris produk dengan SKU sama muncul dua kali — varian tetap satu induk.
    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar\n"
        ."variation,Varian Satu,VAR-1,A,,100,tersedia,,,,,,\n"
        ."variation,Varian Dua,VAR-2,A,,120,tersedia,,,,,,\n"
        ."variable,Produk A,A,,100,200,tersedia,draft,,,,,\n"
        ."variable,Produk A Duplikat,A,,100,200,tersedia,draft,,,,,\n";

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'));

    $indukPertama = Product::where('sku', 'A')->value('id'); // salinan pertama pegang SKU apa adanya
    $indukDuplikat = Product::where('sku', 'A-2')->value('id'); // salinan kedua diberi suffix

    expect(Product::count())->toBe(2)
        ->and(ProductVariant::where('product_id', $indukPertama)->count())->toBe(2)
        ->and(ProductVariant::where('product_id', $indukDuplikat)->count())->toBe(0)
        ->and(ProductVariant::where('sku', 'VAR-1')->value('product_id'))->toBe($indukPertama)
        ->and(ProductVariant::where('sku', 'VAR-2')->value('product_id'))->toBe($indukPertama);
});

test('impor membawa atribut: nilai bersih di DB, varian nempel nilai atributnya', function () {
    \App\Models\Game::factory()->create();

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar,atribut1_nama,atribut1_nilai,atribut2_nama,atribut2_nilai,atribut3_nama,atribut3_nilai\n"
        ."variable,Reog,REOG-3,,100,200,tersedia,draft,,,,,,Karakter,Phainon|Mydei,,,,\n"
        ."variation,Phainon,REOG-3-PH,REOG-3,120,300,tersedia,,,,,,,Karakter,Phainon,,,,\n"
        // Guard data kotor: sel gabungan "Karakter=Phainon" tanpa kolom nama.
        ."variation,Mydei,REOG-3-MD,REOG-3,140,300,tersedia,,,,,,,Karakter=Mydei,,,,\n";

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'));

    $product = Product::where('sku', 'REOG-3')->firstOrFail();

    // Nilai atribut bersih — TIDAK ada "Karakter=Phainon" di DB.
    $attr = $product->attributes()->where('name', 'Karakter')->firstOrFail();
    expect($attr->values->pluck('value')->sort()->values()->all())->toEqual(['Mydei', 'Phainon'])
        ->and(Product::query()->where('sku', 'REOG-3')->get())
        ->and(ProductVariant::where('sku', 'REOG-3-PH')->firstOrFail()->attributeValues()->count())->toBe(1)
        ->and(ProductVariant::where('sku', 'REOG-3-PH')->firstOrFail()->attributeValues()->first()->value)->toBe('Phainon')
        // Varian dari sel gabungan tetap bersih & tertaut.
        ->and(ProductVariant::where('sku', 'REOG-3-MD')->firstOrFail()->attributeValues()->first()->value)->toBe('Mydei')
        ->and(ProductVariant::where('sku', 'REOG-3-MD')->firstOrFail()->name)->toBe('Mydei');

    // Generate Varian kini MENGAKUI varian impor (ada pivot) — gak dihapus.
    $this->actingAs($this->admin)->postJson("/office/products/{$product->id}/generate-variations")
        ->assertOk()
        ->assertJson(['created' => 0, 'kept' => 2, 'deleted' => 0]);
});

test('berat varian kosong ikut berat induk (ala WooCommerce)', function () {
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'weight_gram' => 250]);
    $variant = $product->variants()->create(['name' => 'Chibi', 'price_rmb' => 10, 'availability' => 'tersedia']);

    expect($variant->effectiveWeight())->toBe(250);

    // Berat varian terisi → miliknya yang dipakai.
    $variant->update(['weight_gram' => 400]);
    expect($variant->fresh()->effectiveWeight())->toBe(400);
});
