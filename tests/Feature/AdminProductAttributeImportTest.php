<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * Bug produksi: hasil impor CSV punya varian tetapi TANPA atribut sama sekali
 * (produk variable dengan atribut kosong) — halaman edit produk ikut kosong
 * karena tab Atribut tidak punya apa pun untuk dirender.
 *
 * Dua akar:
 *  1. Import lama hanya membuat atribut dari baris INDUK. Baris produk yang
 *     tidak membawa atribut (atau diekspor sebelum header atribut ada) tetap
 *     menghasilkan varian yatim.
 *  2. Ekspor memotong atribut ke 3 pasang kolom dan tidak menulis atribut di
 *     baris varian kalau variannya belum tertaut — round-trip kehilangan atribut.
 */

function bugCsvUpload(string $content): UploadedFile
{
    $path = tempnam(sys_get_temp_dir(), 'attrbug').'.csv';
    file_put_contents($path, $content);

    return new UploadedFile($path, 'produk.csv', 'text/csv', null, true);
}

// Header format LAMA (13 kolom inti, termasuk kategori_merch/gambar). Importer
// wajib tetap membacanya — berkas produksi & produk.csv pemilik bentuknya ini.
function bugHeader(array $extra = []): string
{
    return implode(',', array_merge([
        'tipe', 'nama', 'sku', 'induk', 'price_rmb', 'berat_gram', 'ketersediaan', 'status',
        'kategori_merch', 'toko', 'tags', 'gambar', 'deskripsi_gambar',
        'atribut1_nama', 'atribut1_nilai', 'atribut2_nama', 'atribut2_nilai', 'atribut3_nama', 'atribut3_nilai',
    ], $extra));
}

// Header kolom-bersama versi lama (nama_produk per-varian) — importer wajib
// tetap membacanya.
function bugHeaderBaru(int $atributProduk = 1): string
{
    $head = ['tipe', 'nama', 'sku', 'induk', 'price_rmb', 'berat_gram', 'ketersediaan', 'status', 'toko', 'tags'];
    for ($i = 1; $i <= $atributProduk; $i++) {
        $head[] = 'atribut'.$i.'_nama_produk';
        $head[] = 'atribut'.$i.'_nilai_produk';
    }
    for ($i = 1; $i <= 3; $i++) {
        $head[] = 'atribut'.$i.'_nama';
        $head[] = 'atribut'.$i.'_nilai';
    }

    return implode(',', $head);
}

// Header format TERBARU: harga/berat/stok cuma satu kolom, nilai atribut di
// baris varian, lalu identitas varian.
function bugHeaderFinal(int $pasangan = 1): string
{
    $head = ['tipe', 'nama_produk', 'sku_produk', 'status', 'ketersediaan', 'price_rmb', 'berat_gram', 'toko', 'tags'];
    for ($i = 1; $i <= $pasangan; $i++) {
        $head[] = 'atribut'.$i.'_nama';
        $head[] = 'atribut'.$i.'_nilai';
    }
    $head = array_merge($head, ['sku_varian', 'sku_induk']);

    return implode(',', $head);
}

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('ATRIBUT DIBUAT DARI BARIS VARIAN walau induk tidak membawa atribut', function () {
    Game::factory()->create();

    // Skenario nyata: baris induk kosong, atribut hanya ada di baris varian.
    $csv = bugHeader()."\n"
        ."variable,Reog,ROG-1,,100,200,tersedia,draft,,,,,,,,,,\n"
        ."variation,Phainon,ROG-1-PH,ROG-1,120,300,tersedia,,,,,,,Karakter,Phainon,,,,\n"
        ."variation,Mydei,ROG-1-MD,ROG-1,140,300,tersedia,,,,,,,Karakter,Mydei,,,,\n";

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $product = Product::where('sku', 'ROG-1')->firstOrFail();

    expect($product->attributes)->toHaveCount(1)
        ->and($product->attributes->first()->name)->toBe('Karakter')
        ->and($product->attributes->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['Mydei', 'Phainon'])
        // Halaman edit produk TIDAK kosong lagi.
        ->and($product->variants()->count())->toBe(2)
        ->and($product->variants()->has('attributeValues')->count())->toBe(2);

    $this->actingAs($this->admin)->get(route('office.products.edit', $product))
        ->assertOk()
        ->assertSee('Karakter')
        ->assertSee('Phainon');
});

test('baris produk variable tanpa atribut tetap menghasilkan atribut yang bisa dipakai', function () {
    Game::factory()->create();

    // CSV tanpa kolom atribut sama sekali (format lama / ekspor versi lama).
    $csv = "tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status\n"
        ."variable,Reog Lama,OLD-1,,100,200,tersedia,draft\n"
        ."variation,Chibi,OLD-1-CH,OLD-1,120,300,tersedia,\n";

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $product = Product::where('sku', 'OLD-1')->firstOrFail();
    $variant = ProductVariant::where('sku', 'OLD-1-CH')->firstOrFail();

    // Varian tetap tertaut ke nilai atribut yang dibangun ulang dari namanya.
    expect($product->attributes)->not->toBeEmpty()
        ->and($variant->attributeValues()->count())->toBe(1)
        ->and($variant->attributeValues()->first()->value)->toBe('Chibi');
});

test('ekspor menulis nilai atribut di baris VARIAN, baris induk hanya nama atributnya', function () {
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'RT-1']);
    $attr = $product->attributes()->create(['name' => 'Karakter', 'position' => 0]);
    $phainon = $attr->values()->create(['value' => 'Phainon', 'position' => 0]);

    $variant = $product->variants()->create(['name' => 'Phainon', 'sku' => 'RT-1-PH', 'price_rmb' => 10]);
    $variant->attributeValues()->attach([$phainon->id]);

    $csv = $this->actingAs($this->admin)->get('/office/products/export')->streamedContent();
    $lines = array_map('str_getcsv', array_values(array_filter(explode("\n", str_replace("\r", '', $csv)))));
    $header = array_shift($lines);
    $induk = collect($lines)->firstWhere(2, 'RT-1');
    $varian = collect($lines)->firstWhere(15, 'RT-1-PH');

    $idxNama = array_search('atribut1_nama', $header, true);
    $idxNilai = array_search('atribut1_nilai', $header, true);

    expect($idxNama)->not->toBeFalse()
        // Baris induk: cuma nama atributnya.
        ->and($induk[$idxNama])->toBe('Karakter')
        ->and($induk[$idxNilai])->toBe('')
        // Baris varian: nilainya — sekaligus nama variannya.
        ->and($varian[$idxNama])->toBe('')
        ->and($varian[$idxNilai])->toBe('Phainon')
        // Nama varian tidak punya kolomnya sendiri.
        ->and($header)->not->toContain('nama_varian')
        // Harga cuma satu kolom, dibaca menurut tipe barisnya.
        ->and($header)->toContain('price_rmb')
        ->and($header)->not->toContain('price_rmb_varian')
        // Kolom yang dihapus tidak ikut diekspor.
        ->and($header)->not->toContain('kategori_merch')
        ->and($header)->not->toContain('gambar')
        ->and($header)->not->toContain('deskripsi_gambar');
});

test('format BARU: header 10 kolom inti + atribut produk + atribut varian diterima', function () {
    Game::factory()->create();

    $csv = bugHeaderBaru()."\n"
        ."variable,Reog,REOG-9,,100,200,tersedia,draft,,,Karakter,Phainon|Mydei,,,,\n"
        ."variation,Phainon,REOG-9-PH,REOG-9,120,300,tersedia,,,,,,Karakter,Phainon,,,,\n";

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $product = Product::where('sku', 'REOG-9')->firstOrFail();

    expect($product->attributes)->toHaveCount(1)
        ->and($product->attributes->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['Mydei', 'Phainon'])
        ->and($product->variants()->has('attributeValues')->count())->toBe(1);
});

test('lebih dari 3 atribut tetap utuh lewat round-trip ekspor → impor', function () {
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'MANY-1']);

    $names = ['Karakter', 'Ukuran', 'Warna', 'Bahan'];
    $variant = null;
    $slots = [];
    foreach ($names as $i => $name) {
        $attr = $product->attributes()->create(['name' => $name, 'position' => $i]);
        $slots[] = ['name' => $name, 'value' => $attr->values()->create(['value' => 'V'.$i, 'position' => 0])->value];
    }

    $variant = $product->variants()->create(['name' => 'Kombinasi', 'sku' => 'MANY-1-A', 'price_rmb' => 9]);
    $variant->attributeValues()->sync($product->attributes->flatMap->values->pluck('id')->all());

    $csv = $this->actingAs($this->admin)->get('/office/products/export')->streamedContent();
    $product->delete();

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $baru = Product::where('sku', 'MANY-1')->firstOrFail();
    $varianBaru = ProductVariant::where('sku', 'MANY-1-A')->firstOrFail();

    expect($baru->attributes->pluck('name')->sort()->values()->all())->toEqual(collect($names)->sort()->values()->all())
        ->and($varianBaru->attributeValues()->count())->toBe(4);
});

// Baris format TERBARU dibangun programatik biar kolomnya tak mungkin silih.
// Urutan kolom: tipe, nama_produk, sku_produk, status, ketersediaan,
// price_rmb, berat_gram, toko, tags, [atributN_nama, atributN_nilai]…,
// sku_varian, sku_induk.
function bugFinalRow(int $pasangan, array $nilaiAtribut = [], ?string $skuVarian = null, ?string $skuInduk = null, array $inti = []): string
{
    $inti = array_pad($inti, 9, '');
    $kolom = array_slice($inti, 0, 9);

    for ($i = 1; $i <= $pasangan; $i++) {
        $kolom[] = $nilaiAtribut[$i - 1]['nama'] ?? '';
        $kolom[] = $nilaiAtribut[$i - 1]['nilai'] ?? '';
    }

    $kolom[] = $skuVarian ?? '';
    $kolom[] = $skuInduk ?? '';

    return implode(',', $kolom);
}

test('format TERBARU: nama varian dibentuk dari nilai atributnya', function () {
    Game::factory()->create();

    // Baris induk cuma menamai atributnya; tiap baris varian mengisi SATU
    // nilai. Nama varian TIDAK ditulis — dibentuk dari nilai itu.
    // Harga/berat/stok pakai kolom yang sama dengan baris produk.
    $csv = bugHeaderFinal()."\n"
        .bugFinalRow(1, [['nama' => 'Karakter']], null, null, ['variable', 'Reog Baru', 'REOG-77', 'draft', 'tersedia', '', '', '', 'last-stock'])."\n"
        .bugFinalRow(1, [['nilai' => 'Karakter A']], 'REOG-77-A', 'REOG-77', ['variation', '', '', '', 'tersedia', '110', '300'])."\n"
        .bugFinalRow(1, [['nilai' => 'Karakter B']], 'REOG-77-B', 'REOG-77', ['variation', '', '', '', 'kosong', '120', '320'])."\n";

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $product = Product::where('sku', 'REOG-77')->firstOrFail();

    expect($product->name)->toBe('Reog Baru')
        ->and($product->attributes)->toHaveCount(1)
        ->and($product->attributes->first()->name)->toBe('Karakter')
        ->and($product->attributes->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['Karakter A', 'Karakter B'])
        ->and($product->variants()->count())->toBe(2);

    $varianA = ProductVariant::where('sku', 'REOG-77-A')->firstOrFail();

    expect($varianA->product_id)->toBe($product->id)
        // Nama varian = nilai atributnya.
        ->and($varianA->name)->toBe('Karakter A')
        ->and((float) $varianA->price_rmb)->toEqual(110.0)
        ->and((int) $varianA->weight_gram)->toBe(300)
        ->and($varianA->availability)->toBe('tersedia')
        ->and($varianA->attributeValues()->pluck('value')->all())->toEqual(['Karakter A'])
        // Generate Varian mengenali kedua varian (tidak dibuat ulang).
        ->and(ProductVariant::where('sku', 'REOG-77-B')->firstOrFail()->attributeValues()->pluck('value')->all())
        ->toEqual(['Karakter B']);
});

test('format TERBARU: dua atribut, nama varian gabungan otomatis', function () {
    Game::factory()->create();

    $csv = bugHeaderFinal(2)."\n"
        .bugFinalRow(2, [['nama' => 'Karakter'], ['nama' => 'Ukuran']], null, null, ['variable', 'Reog Dua Atribut', 'REOG-88', 'published', 'tersedia'])."\n"
        .bugFinalRow(2, [['nilai' => 'Karakter A'], ['nilai' => 'S']], 'REOG-88-AS', 'REOG-88', ['variation', '', '', '', 'tersedia', '110', '300'])."\n"
        .bugFinalRow(2, [], null, null, ['simple', 'Stiker', 'STIKER-5', 'published', 'tersedia', '50', '120'])."\n";

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $product = Product::where('sku', 'REOG-88')->firstOrFail();
    $variant = ProductVariant::where('sku', 'REOG-88-AS')->firstOrFail();

    expect($product->attributes->pluck('name')->sort()->values()->all())->toEqual(['Karakter', 'Ukuran'])
        ->and($variant->attributeValues()->pluck('value')->sort()->values()->all())->toEqual(['Karakter A', 'S'])
        // Dua nilai → nama varian digabung.
        ->and($variant->name)->toBe('Karakter A / S')
        // Produk simple: harga & berat di barisnya sendiri.
        ->and((float) Product::where('sku', 'STIKER-5')->value('price_rmb'))->toEqual(50.0)
        ->and((int) Product::where('sku', 'STIKER-5')->value('weight_gram'))->toBe(120);
});

test('AUTO: varian tanpa SKU tetap tertaut atribut induknya', function () {
    Game::factory()->create();

    // Varian cuma punya nilai atribut — SKU dibiarkan kosong.
    $csv = bugHeaderFinal()."\n"
        .bugFinalRow(1, [['nama' => 'Karakter']], null, null, ['variable', 'Standee', 'STANDEE-8', 'draft', 'tersedia'])."\n"
        .bugFinalRow(1, [['nilai' => 'Karakter A']], null, 'STANDEE-8', ['variation', '', '', '', 'tersedia', '', '300'])."\n"
        .bugFinalRow(1, [['nilai' => 'Karakter B']], null, 'STANDEE-8', ['variation', '', '', '', 'tersedia', '', '300'])."\n";

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $product = Product::where('sku', 'STANDEE-8')->firstOrFail();
    $varian = ProductVariant::where('product_id', $product->id)->with('attributeValues')->get();

    expect($product->attributes()->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['Karakter A', 'Karakter B'])
        ->and($varian->flatMap(fn ($v) => $v->attributeValues->pluck('value'))->sort()->values()->all())
        ->toEqual(['Karakter A', 'Karakter B'])
        // Nama varian dibentuk dari nilainya.
        ->and($varian->pluck('name')->sort()->values()->all())->toEqual(['Karakter A', 'Karakter B'])
        // SKU varian TIDAK dikarang: kosong, effectiveSku() jatuh ke induk.
        ->and($varian->pluck('sku')->filter()->all())->toBe([]);
});

test('produk hasil impor lama yang atributnya hilang bisa diperbaiki dari CSV yang sama', function () {
    Game::factory()->create();

    // Tiruan data rusak di DB: varian ada, atribut tidak sama sekali.
    $product = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'RUSAK-1']);
    $product->variants()->create(['name' => 'Phainon', 'sku' => 'RUSAK-1-PH', 'price_rmb' => 100, 'weight_gram' => 300]);

    expect($product->attributes()->count())->toBe(0);

    $csv = bugHeader()."\n"
        ."variable,Reog,RUSAK-1,,100,200,tersedia,draft,,,,,,Karakter,Phainon|Mydei,,,,\n"
        ."variation,Phainon,RUSAK-1-PH,RUSAK-1,120,300,tersedia,,,,,,,Karakter,Phainon,,,,\n";

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $baru = Product::where('sku', 'RUSAK-1-2')->firstOrFail();

    expect($baru->attributes)->toHaveCount(1)
        ->and($baru->attributes->first()->values)->toHaveCount(2);
});

// ───────────────────── Berkas contoh pemilik (produk.csv) ─────────────────────

/**
 * Baris nyata dari produk.csv yang dilaporkan pemilik: TIDAK ada kolom atribut
 * sama sekali, SKU produk = judul Cina, nama varian Inggris, nilai atribut ada
 * di kolom SKU varian ("variation,Saileach,琴柳,<sku induk>,…").
 */
function contohCsv(): string
{
    return implode("\n", [
        'tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,status,kategori_merch,toko,tags,gambar,deskripsi_gambar',
        'variable,[ARKNIGHTS] Dreamland Series Shikishi Board,签名板-梦源之地系列 琴柳/莱恩哈特/初雪,,20.00,,tersedia,published,Arknights,明日方舟旗舰店,last-stock,,',
        'variation,Saileach,琴柳,签名板-梦源之地系列 琴柳/莱恩哈特/初雪,20.00,300,tersedia,,,,,,',
        'variation,Leonhardt,莱恩哈特,签名板-梦源之地系列 琴柳/莱恩哈特/初雪,20.00,300,tersedia,,,,,,',
        'variation,Pramanix,初雪,签名板-梦源之地系列 琴柳/莱恩哈特/初雪,20.00,300,kosong,,,,,,',
        'variable,[ARKNIGHTS] Character Acrylic Stand - Skadi / Blaze,角色亚克力立牌-斯卡蒂/煌,,50.00,,tersedia,published,Arknights,明日方舟旗舰店,last-stock,,',
        'variation,Skadi,斯卡蒂,角色亚克力立牌-斯卡蒂/煌,50.00,500,tersedia,,,,,,',
        'variation,Blaze,煌,角色亚克力立牌-斯卡蒂/煌,50.00,500,kosong,,,,,,',
        'simple,[ARKNIGHTS] Character Acrylic Stand - Dorothy,角色亚克力立牌-多萝西,,50.00,500,tersedia,published,Arknights,明日方舟旗舰店,last-stock,,',
    ])."\n";
}

test('BERKAS PEMILIK: varian dari kolom induk mendapat atribut — produk tidak kosong', function () {
    Game::factory()->create();

    $this->actingAs($this->admin)
        ->post('/office/products/import', ['file' => bugCsvUpload(contohCsv())])
        ->assertRedirect(route('office.products.index'));

    $dream = Product::where('sku', '签名板-梦源之地系列 琴柳/莱恩哈特/初雪')->firstOrFail();
    $stand = Product::where('sku', '角色亚克力立牌-斯卡蒂/煌')->firstOrFail();

    // Atribut terbentuk dari pasangan nama↔nilai baris varian.
    expect($dream->attributes)->toHaveCount(1)
        ->and($dream->attributes->first()->name)->toBe('Karakter')
        ->and($dream->attributes->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['初雪', '琴柳', '莱恩哈特'])
        ->and($stand->attributes->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['斯卡蒂', '煌']);

    // Setiap varian menempel ke nilainya sendiri — bukan varian yatim.
    $saileach = ProductVariant::where('sku', '琴柳')->firstOrFail();
    expect($saileach->attributeValues)->toHaveCount(1)
        ->and($saileach->attributeValues->first()->value)->toBe('琴柳')
        ->and($dream->variants()->has('attributeValues')->count())->toBe(3);

    // Halaman edit produk benar-benar merender atributnya (dulu kosong).
    $this->actingAs($this->admin)->get(route('office.products.edit', $dream))
        ->assertOk()
        ->assertSee('Karakter')
        ->assertSee('琴柳');
});

test('BERKAS PEMILIK: Generate Varian mengenali varian impor (tidak menghapus/menggandakan)', function () {
    Game::factory()->create();

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload(contohCsv())]);

    $dream = Product::where('sku', '签名板-梦源之地系列 琴柳/莱恩哈特/初雪')->firstOrFail();

    $this->actingAs($this->admin)->postJson("/office/products/{$dream->id}/generate-variations")
        ->assertOk()
        ->assertJson(['created' => 0, 'kept' => 3, 'deleted' => 0]);
});

test('BERKAS PEMILIK: ekspor→impor ulang tetap membawa atribut & nilai yang sama', function () {
    Game::factory()->create();

    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload(contohCsv())]);

    $csv = $this->actingAs($this->admin)->get('/office/products/export')->streamedContent();

    // Katalog dikosongkan lalu dipulihkan dari ekspor.
    Product::query()->delete();
    $this->actingAs($this->admin)->post('/office/products/import', ['file' => bugCsvUpload($csv)]);

    $dream = Product::where('name', '[ARKNIGHTS] Dreamland Series Shikishi Board')->firstOrFail();

    expect($dream->attributes)->toHaveCount(1)
        ->and($dream->attributes->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['初雪', '琴柳', '莱恩哈特'])
        ->and($dream->variants()->has('attributeValues')->count())->toBe(3);
});
