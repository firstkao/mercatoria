<?php

use App\Models\Game;
use App\Models\Product;
use App\Models\User;

/**
 * Panduan impor CSV: pemilik tidak bisa menebak format dari berkas ekspor saja
 * (ekspor selalu menyertakan kolom di luar format minimal), jadi panduan +
 * template unduhan adalah bagian dari fitur impor — bukan dokumentasi terpisah.
 */
beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('halaman panduan impor menjelaskan aturan induk, atribut, dan kolom wajib', function () {
    $this->actingAs($this->admin)->get('/office/products/import-guide')
        ->assertOk()
        ->assertSee('Panduan Impor Produk')
        ->assertSee('induk', false)
        ->assertSee('atribut1_nama')
        ->assertSee('Unduh Template')
        ->assertSee('Tiga aturan yang paling penting')
        // Berkas imigrasi tanpa kolom atribut tetap didokumentasikan.
        ->assertSee('Berkas lama tanpa kolom atribut');
});

test('template CSV bisa diunduh, berisi header yang dikenali importer', function () {
    Game::factory()->create();

    $csv = $this->actingAs($this->admin)->get('/office/products/import-template')->streamedContent();
    $lines = array_map('str_getcsv', array_values(array_filter(explode("\n", str_replace("\r", '', $csv)))));
    $header = array_shift($lines);

    expect($csv)->toStartWith("\xEF\xBB\xBF") // BOM: Excel Windows aman
        ->and($header)->toContain('tipe')
        ->and($header)->toContain('induk')
        ->and($header)->toContain('atribut1_nama_produk');

    // Setiap baris punya jumlah kolom yang sama dengan header.
    foreach ($lines as $row) {
        expect($row)->toHaveCount(count($header));
    }

    // Ada baris produk variable + baris varian yang merujuk SKU induknya.
    $produk = collect($lines)->firstWhere(0, 'variable');
    $varian = collect($lines)->firstWhere(0, 'variation');

    expect($produk)->not->toBeNull()
        ->and($varian)->not->toBeNull()
        ->and($varian[3])->toBe($produk[2]);
});

test('template memuat contoh NYATA dari katalog bila ada produk bervarian ber-atribut', function () {
    $product = Product::factory()->create([
        'name' => 'Reog Asli Katalog',
        'sku' => 'ASLI-1',
        'type' => Product::TYPE_VARIABLE,
    ]);
    $attr = $product->attributes()->create(['name' => 'Karakter']);
    $attr->values()->create(['value' => 'Phainon']);
    $product->variants()->create(['name' => 'Phainon', 'sku' => 'ASLI-1-PH', 'price_rmb' => 10]);

    $csv = $this->actingAs($this->admin)->get('/office/products/import-template')->streamedContent();

    expect($csv)->toContain('ASLI-1')
        ->and($csv)->toContain('Reog Asli Katalog')
        ->and($csv)->toContain('Karakter');
});

test('TEMPLATE YANG DIUNDUH BISA LANGSUNG DIIMPOR — menghasilkan atribut + varian', function () {
    // Kontrak paling penting: berkas contoh tidak boleh menghasilkan produk rusak.
    $csv = $this->actingAs($this->admin)->get('/office/products/import-template')->streamedContent();

    $path = tempnam(sys_get_temp_dir(), 'tmpl').'.csv';
    file_put_contents($path, $csv);

    $this->actingAs($this->admin)
        ->post('/office/products/import', [
            'file' => new \Illuminate\Http\UploadedFile($path, 'template.csv', 'text/csv', null, true),
        ])
        ->assertRedirect(route('office.products.index'));

    $contoh = Product::where('sku', 'CONTOH-VAR-1')->firstOrFail();

    expect($contoh->attributes)->toHaveCount(1)
        ->and($contoh->attributes->first()->name)->toBe('Karakter')
        ->and($contoh->variants()->count())->toBe(2)
        ->and($contoh->variants()->has('attributeValues')->count())->toBe(2)
        // Produk simple dari template juga masuk.
        ->and(Product::where('sku', 'CONTOH-SIMPLE-1')->exists())->toBeTrue();
});

test('panduan & template ditolak untuk non-admin', function () {
    $customer = User::factory()->create();

    $this->actingAs($customer)->get('/office/products/import-guide')->assertForbidden();
    $this->actingAs($customer)->get('/office/products/import-template')->assertForbidden();
});

test('halaman produk punya tautan ke panduan impor', function () {
    $this->actingAs($this->admin)->get('/office/products')
        ->assertOk()
        ->assertSee(route('office.products.import-guide'), false)
        ->assertSee('Panduan');
});
