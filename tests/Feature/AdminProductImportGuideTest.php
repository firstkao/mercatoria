<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\User;

/**
 * Panduan impor CSV = MODAL di halaman produk (bukan route/halaman sendiri) +
 * berkas contoh yang bisa diunduh lalu langsung diimpor.
 */
beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

/** CSV template dengan BOM dibuang — Excel-style parsing yang bersih. */
function parseTemplateCsv(string $csv): array
{
    $bersih = preg_replace('/^'."\xEF\xBB\xBF".'/', '', $csv);

    return array_map('str_getcsv', array_values(array_filter(
        explode("\n", str_replace("\r", '', $bersih))
    )));
}

test('halaman produk memuat panduan impor sebagai modal, bukan tautan halaman baru', function () {
    $html = $this->actingAs($this->admin)->get('/office/products')
        ->assertOk()
        ->assertSee('id="import-csv-guide"', false)
        ->assertSee('id="import-guide-modal"', false)
        // Panduannya berbahasa manusia, bukan istilah teknis mentah.
        ->assertSee('Cara Impor Produk dari Excel')
        ->assertSee('Produk pilihan')
        ->assertSee('Unduh Contoh Berkasnya')
        ->assertSee('Aman dicoba')
        // Kolom yang sengaja dihapus tidak didokumentasikan lagi.
        ->assertDontSee('kategori_merch')
        ->assertDontSee('deskripsi_gambar')
        ->getContent();

    // Tidak ada lagi halaman panduan terpisah.
    expect($html)->not->toContain('/products/import-guide');
});

test('modal panduan murni panduan — aksi impor tidak diduplikasi di dalamnya', function () {
    $this->actingAs($this->admin)->get('/office/products')
        ->assertOk()
        ->assertSee(route('office.products.import-template'), false)
        ->assertSee('Unduh Contoh Berkasnya')
        // Tombol impor cukup satu: di header halaman, bukan di modal.
        ->assertDontSee('Sudah Siap — Pilih Berkas')
        ->assertDontSee('data-import-guide-pick', false);
});

test('modal memperingatkan data lama yang variannya tanpa atribut', function () {
    $rusak = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'RUSAK-9']);
    $rusak->variants()->create(['name' => 'Phainon', 'sku' => 'RUSAK-9-PH']);

    $this->actingAs($this->admin)->get('/office/products')
        ->assertOk()
        ->assertSee('products:repair-attributes');
});

test('modal tidak menampilkan peringatan kalau semua produk sehat', function () {
    $sehat = Product::factory()->create(['type' => Product::TYPE_VARIABLE, 'sku' => 'SEHAT-9']);
    $sehat->attributes()->create(['name' => 'Karakter']);

    $this->actingAs($this->admin)->get('/office/products')
        ->assertOk()
        ->assertDontSee('products:repair-attributes');
});

test('template CSV bisa diunduh, berisi header yang dikenali importer', function () {
    Game::factory()->create();

    $csv = $this->actingAs($this->admin)->get('/office/products/import-template')->streamedContent();
    $lines = parseTemplateCsv($csv);
    $header = array_shift($lines);

    expect($csv)->toStartWith("\xEF\xBB\xBF") // BOM: Excel Windows aman
        ->and($header)->toContain('tipe')
        ->and($header)->toContain('sku_induk')
        ->and($header)->toContain('atribut1_nama')
        ->and($header)->toContain('atribut1_nilai')
        ->and($header)->not->toContain('induk')            // diganti sku_induk
        ->and($header)->not->toContain('atribut1_nama_produk')
        // Harga/berat/stok cuma satu kolom, dibaca menurut `tipe` barisnya.
        ->and($header)->not->toContain('price_rmb_varian')
        ->and($header)->not->toContain('berat_gram_varian')
        ->and($header)->not->toContain('ketersediaan_varian');

    // Setiap baris punya jumlah kolom yang sama dengan header.
    foreach ($lines as $row) {
        expect($row)->toHaveCount(count($header));
    }

    // Ada baris produk variable + baris varian yang merujuk SKU induknya.
    $produk = collect($lines)->firstWhere(0, 'variable');
    $varian = collect($lines)->firstWhere(0, 'variation');
    $kolomInduk = array_search('sku_induk', $header, true);
    $kolomSkuProduk = array_search('sku_produk', $header, true);

    expect($produk)->not->toBeNull()
        ->and($varian)->not->toBeNull()
        ->and($varian[$kolomInduk])->toBe($produk[$kolomSkuProduk]);
});

test('template selalu berisi dua contoh: produk pilihan & barang biasa', function () {
    // Template TIDAK lagi mengambil baris dari katalog (bisa bocor data &
    // jadi berkas aneh) — isinya contoh tetap yang ringkas & enak dibaca.
    Product::factory()->create(['name' => 'Reog Asli Katalog', 'sku' => 'ASLI-1', 'type' => Product::TYPE_VARIABLE]);

    $csv = $this->actingAs($this->admin)->get('/office/products/import-template')->streamedContent();

    expect($csv)->toContain('Standee Karakter (CONTOH)')
        ->and($csv)->toContain('Stiker Photocard (CONTOH)')
        ->and($csv)->toContain('STANDEE-001')
        ->and($csv)->toContain('Phainon')
        // Katalog asli TIDAK ikut terbawa ke template.
        ->and($csv)->not->toContain('ASLI-1')
        ->and($csv)->not->toContain('Reog Asli Katalog');
});

test('TEMPLATE YANG DIUNDUH BISA LANGSUNG DIIMPOR — menghasilkan atribut + varian', function () {
    // Kontrak paling penting: berkas contoh tidak boleh menghasilkan produk rusak.
    Game::factory()->create();
    $csv = $this->actingAs($this->admin)->get('/office/products/import-template')->streamedContent();

    $path = tempnam(sys_get_temp_dir(), 'tmpl').'.csv';
    file_put_contents($path, $csv);

    $this->actingAs($this->admin)
        ->post('/office/products/import', [
            'file' => new \Illuminate\Http\UploadedFile($path, 'template.csv', 'text/csv', null, true),
        ])
        ->assertRedirect(route('office.products.index'));

    $contoh = Product::where('sku', 'STANDEE-001')->firstOrFail();

    expect($contoh->attributes)->toHaveCount(1)
        ->and($contoh->attributes->first()->name)->toBe('Karakter')
        // Template sengaja TIDAK menulis daftar nilai — disimpulkan dari baris varian.
        ->and($contoh->attributes->first()->values->pluck('value')->sort()->values()->all())
        ->toEqual(['Mydei', 'Phainon'])
        ->and($contoh->variants()->count())->toBe(2)
        ->and($contoh->variants()->has('attributeValues')->count())->toBe(2)
        // Produk simple dari template juga masuk.
        ->and(Product::where('sku', 'STIKER-001')->exists())->toBeTrue();
});

test('template ditolak untuk non-admin', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)->get('/office/products/import-template')->assertForbidden();
});
