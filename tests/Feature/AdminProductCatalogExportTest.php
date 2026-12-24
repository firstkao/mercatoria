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

/**
 * Baris CSV hasil ekspor sebagai array asosiatif (header -> nilai), supaya test
 * bisa memeriksa isi tanpa peduli urutan kolom.
 *
 * @return list<array<string, string>>
 */
function csvBarisEkspor(string $csv): array
{
    $lines = array_values(array_filter(explode("\n", str_replace("\r", '', $csv))));
    $header = array_map(fn ($h) => trim((string) $h, "\xEF\xBB\xBF"), str_getcsv(array_shift($lines)));

    return array_map(
        fn (string $line) => array_combine($header, array_pad(str_getcsv($line), count($header), '')),
        $lines
    );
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

test('ekspor tidak pernah menghasilkan varian yatim: tiap baris varian menunjuk induk yang ada di berkas', function () {
    // Penjaga kontrak yang paling penting: CSV hasil ekspor harus SELALU lolos
    // gerbang impor. Kalau suatu saat logika ekspor berubah dan menulis baris
    // varian tanpa induk yang cocok, test ini merah sebelum CSV-nya dipakai.
    $a = Product::factory()->create(['name' => 'Standee A', 'sku' => 'IND-A', 'type' => Product::TYPE_VARIABLE]);
    $a->variants()->create(['name' => 'Phainon', 'sku' => 'IND-A-PH', 'price_rmb' => 100, 'weight_gram' => 300]);
    $a->variants()->create(['name' => 'Mydei', 'sku' => 'IND-A-MD', 'price_rmb' => 120, 'weight_gram' => 300]);

    $b = Product::factory()->create(['name' => 'Standee B', 'sku' => 'IND-B', 'type' => Product::TYPE_VARIABLE]);
    $b->variants()->create(['name' => 'Phainon', 'sku' => 'IND-B-PH', 'price_rmb' => 100, 'weight_gram' => 300]);

    $baris = csvBarisEkspor(exportedCsv($this->admin));

    $skusProduk = [];
    $urutProduk = [];

    foreach ($baris as $i => $data) {
        if (! str_starts_with(strtolower($data['tipe']), 'variation')) {
            $skusProduk[$data['sku_produk']] = true;
            $urutProduk[$data['sku_produk']] = $i;

            continue;
        }

        // 1. Induk selalu ditulis, tidak pernah kosong.
        expect(trim($data['sku_induk']))->not->toBe('', 'baris varian tanpa sku_induk');

        // 2. Induk itu benar-benar ada sebagai baris produk di berkas yang sama.
        expect($skusProduk)->toHaveKey($data['sku_induk']);

        // 3. Baris produk induknya sudah ditulis lebih dulu (importer boleh
        //    tak peduli urutan, tapi berkasnya harus enak dibaca manusia).
        expect($urutProduk[$data['sku_induk']])->toBeLessThan($i);
    }

    expect(array_keys($skusProduk))->toEqualCanonicalizing(['IND-A', 'IND-B']);
});

test('kasus tepi: SKU varian kembar antar produk, dan varian tanpa identitas jadi batasan yang jujur', function () {
    // SKU varian boleh kosong (kolom DB nullable) dan boleh sama antar produk
    // (ala WooCommerce) — yang membedakan hanya induknya. Ekspor tetap harus
    // menulis induk yang benar untuk masing-masing.
    $a = Product::factory()->create(['sku' => 'KEMBAR-A', 'type' => Product::TYPE_VARIABLE]);
    $a->variants()->create(['name' => 'Tanpa SKU', 'sku' => null, 'price_rmb' => 10, 'weight_gram' => 50]);

    $b = Product::factory()->create(['sku' => 'KEMBAR-B', 'type' => Product::TYPE_VARIABLE]);
    $b->variants()->create(['name' => 'Sama', 'sku' => 'SAMA-1', 'price_rmb' => 20, 'weight_gram' => 60]);
    $a->variants()->create(['name' => 'Sama', 'sku' => 'SAMA-1', 'price_rmb' => 30, 'weight_gram' => 70]);

    // Produk tanpa varian sama sekali: tidak boleh memunculkan baris varian.
    Product::factory()->create(['sku' => 'SIMPLE-1', 'type' => Product::TYPE_SINGLE]);

    $varian = collect(csvBarisEkspor(exportedCsv($this->admin)))
        ->filter(fn ($d) => str_starts_with(strtolower($d['tipe']), 'variation'));

    // Dua varian ber-SKU SAMA-1 harus menunjuk induk masing-masing, bukan salah satu.
    $sama = $varian->filter(fn ($d) => $d['sku_varian'] === 'SAMA-1')->pluck('sku_induk')->all();
    expect($sama)->toEqualCanonicalizing(['KEMBAR-A', 'KEMBAR-B']);

    // Varian tanpa SKU tetap membawa induk yang sah.
    $tanpaSku = $varian->first(fn ($d) => $d['sku_varian'] === '');
    expect($tanpaSku)->not->toBeNull()
        ->and($tanpaSku['sku_induk'])->toBe('KEMBAR-A');

    expect($varian->where('sku_induk', 'SIMPLE-1'))->toBeEmpty();

    // Batasan yang diketahui (dan disepakati): varian LAMA yang tidak punya SKU
    // sekaligus tidak punya nilai atribut tidak bisa dipasangkan kembali saat
    // diimpor — tidak ada satu pun kolom yang menandainya. Yang dijaga: impor
    // tetap jalan, produk lain masuk, dan baris itu dilaporkan dengan alasan
    // yang bisa dicari (nomor baris + sebab), bukan hilang diam-diam.
    \App\Models\Game::factory()->create();

    $this->actingAs($this->admin)
        ->from('/office/products')
        ->post('/office/products/import', ['file' => csvUpload(exportedCsv($this->admin))])
        ->assertRedirect(route('office.products.index'))
        ->assertSessionHas('error', fn ($pesan) => str_contains($pesan, 'tanpa SKU dan tanpa pilihan atribut'));

    // 3 produk lama + 3 salinan hasil impor; varian SAMA-1 jadi 4 (2 lama + 2 baru).
    expect(Product::count())->toBe(6)
        ->and(ProductVariant::query()->where('sku', 'SAMA-1')->count())->toBe(4);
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

test('induk bertipe simple di berkas yang sama menolak seluruh berkas', function () {
    // Varian hanya sah untuk produk variable. Induk yang ditulis sebagai
    // `simple` di berkas yang sama sudah cukup untuk membatalkan impor —
    // tanpa perlu bertanya ke katalog.
    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status
"
        ."simple,Produk Simple,SIMPLE-INDUK,,100,200,tersedia,draft
"
        ."variation,Varian Nakal,VAR-SIMPLE-1,SIMPLE-INDUK,10,100,tersedia,
";

    $this->actingAs($this->admin)
        ->from('/office/products')
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect('/office/products')
        ->assertSessionHas('error');

    $pesan = (string) session('error');

    expect($pesan)->toContain('Impor dibatalkan')
        ->and($pesan)->toContain('baris 3')
        ->and($pesan)->toContain('VAR-SIMPLE-1')
        ->and($pesan)->toContain('bertipe simple');

    // Tidak ada yang masuk sama sekali — produk induknya pun tidak.
    expect(Product::count())->toBe(0)
        ->and(ProductVariant::count())->toBe(0);
});

test('induk simple yang sudah ada di katalog juga menolak seluruh berkas', function () {
    // Jalur kedua: induk tidak ada di berkas, tapi di katalog bertipe single.
    Product::factory()->create(['sku' => 'SIMPLE-LAMA', 'type' => Product::TYPE_SINGLE]);

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status
"
        ."variation,Varian Nakal,VAR-SIMPLE-2,SIMPLE-LAMA,10,100,tersedia,
";

    $this->actingAs($this->admin)
        ->from('/office/products')
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect('/office/products')
        ->assertSessionHas('error');

    $pesan = (string) session('error');

    expect($pesan)->toContain('bertipe single')
        ->and(ProductVariant::where('sku', 'VAR-SIMPLE-2')->exists())->toBeFalse();
});

test('varian ditolak saat ditambahkan ke produk simple lewat halaman produk', function () {
    // Penjagaan lapis kedua di sisi UI: walaupun tidak lewat CSV, varian tidak
    // boleh menempel ke produk simple.
    $simple = Product::factory()->create(['sku' => 'UI-SIMPLE', 'type' => Product::TYPE_SINGLE]);

    $this->actingAs($this->admin)
        ->from("/office/products/{$simple->id}/edit")
        ->post(route('office.products.variants.store', $simple), [
            'name' => 'Nakal', 'sku' => 'NAKAL-1', 'price_rmb' => 10, 'weight_gram' => 10,
            'availability' => 'tersedia',
        ])
        ->assertSessionHasErrors('name');

    expect($simple->refresh()->variants()->count())->toBe(0);

    // Simpan massal juga menolak.
    $this->flushSession();
    $this->actingAs($adminSimple = $this->admin)
        ->post(route('office.products.variants-save', $simple), [
            'variants' => [['name' => 'Nakal', 'sku' => 'NAKAL-2', 'price_rmb' => 10]],
        ])
        ->assertStatus(422);

    expect($simple->refresh()->variants()->count())->toBe(0);
});

test('Split Box tidak bisa dibuat lewat impor CSV', function () {
    // Split Box itu one-time/limited dan hanya lahir dari halaman produk
    // (duplikasi produk sumber). Impor sengaja tidak pernah membaca kolom
    // Split Box: kalau CSV membawanya, flag itu diabaikan dan produknya masuk
    // sebagai produk biasa.
    \App\Models\Game::factory()->create();

    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,is_split_box
"
        ."variable,Produk Split Palsu,SPLIT-CSV,,100,200,tersedia,draft,1
"
        ."variation,Variannya,VAR-SPLIT-1,SPLIT-CSV,10,100,tersedia,,1
";

    $this->actingAs($this->admin)
        ->from('/office/products')
        ->post('/office/products/import', ['file' => csvUpload($csv)])
        ->assertRedirect(route('office.products.index'))
        ->assertSessionMissing('error');

    $produk = Product::where('sku', 'SPLIT-CSV')->firstOrFail();

    // Produknya masuk normal, tapi TIDAK jadi Split Box.
    expect((bool) $produk->is_split_box)->toBeFalse()
        ->and($produk->splitBox)->toBeNull()
        ->and($produk->type)->toBe(Product::TYPE_VARIABLE)
        // Variannya tetap ikut, karena induknya variable.
        ->and($produk->variants()->count())->toBe(1)
        ->and(Product::where('is_split_box', true)->count())->toBe(0);
});
