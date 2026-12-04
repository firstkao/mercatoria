<?php

use App\Http\Controllers\Admin\PreorderPageController;
use App\Models\PreorderPage;
use App\Models\User;

test('preorder builder adalah halaman tunggal: simpan tanpa title/slug', function () {
    $admin = User::factory()->admin()->create();
    $content = '<section><h2>Preorder Baru</h2><p>Detail produk.</p></section>';

    $this->actingAs($admin)->post('/office/preorder', [
        'content' => $content,
        'meta_description' => 'Informasi preorder terbaru.',
        'status' => 'draft',
    ])->assertRedirect();

    $page = PreorderPage::firstOrFail();

    expect($page->title)->toBe(PreorderPageController::SINGLE_TITLE)
        ->and($page->slug)->toBe(PreorderPageController::SINGLE_SLUG)
        ->and($page->content)->toBe(clean_html($content, 'preorder'))
        ->and(PreorderPage::count())->toBe(1);

    // Simpan kedua tidak membuat baris baru.
    $this->actingAs($admin)->post('/office/preorder', [
        'content' => $content,
        'meta_description' => 'Info baru.',
        'status' => 'publish',
    ])->assertRedirect();

    expect(PreorderPage::count())->toBe(1)
        ->and($page->fresh()->status)->toBe('publish');
});

test('update preorder memaksa title & slug tunggal', function () {
    $admin = User::factory()->admin()->create();
    $page = PreorderPage::create([
        'title' => 'Judul Ngawur',
        'slug' => 'slug-ngawur',
        'content' => '<p>Isi.</p>',
        'status' => 'draft',
    ]);

    $this->actingAs($admin)->put("/office/preorder/{$page->id}", [
        'content' => '<p>Isi baru.</p>',
        'status' => 'publish',
    ])->assertRedirect();

    expect($page->fresh()->title)->toBe(PreorderPageController::SINGLE_TITLE)
        ->and($page->fresh()->slug)->toBe(PreorderPageController::SINGLE_SLUG);
});

test('halaman admin preorder langsung membuka editor halaman tunggal', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/office/preorder')->assertOk();

    expect(PreorderPage::count())->toBe(1)
        ->and(PreorderPage::first()->slug)->toBe(PreorderPageController::SINGLE_SLUG);
});

test('form preorder tidak lagi punya input title & slug', function () {
    $admin = User::factory()->admin()->create();
    $page = PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'content' => null,
        'status' => 'draft',
    ]);

    $html = $this->actingAs($admin)->get("/office/preorder/{$page->id}/edit")->assertOk()->getContent();

    expect(str_contains($html, 'name="title"'))->toBeFalse()
        ->and(str_contains($html, 'name="slug"'))->toBeFalse()
        ->and(str_contains($html, 'name="content"'))->toBeTrue();
});

test('halaman preorder publish tampil secara publik dengan html dan meta seo', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'content' => '<section><h2>Preorder</h2><p><strong>Detail produk.</strong></p></section>',
        'meta_description' => 'Informasi preorder terbaru.',
        'status' => 'publish',
    ]);

    $this->get('/preorder-baru')
        ->assertOk()
        ->assertSee('<strong>Detail produk.</strong>', false)
        ->assertSee('name="description" content="Informasi preorder terbaru."', false);
});

test('halaman preorder draft tidak dapat diakses publik', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'content' => '<p>Belum dipublish.</p>',
        'status' => 'draft',
    ]);

    $this->get('/preorder-baru')->assertNotFound();
});

test('guest tidak dapat mengelola halaman preorder', function () {
    $this->get('/office/preorder')->assertRedirect('/login');
});

test('konten preorder dengan css grid tidak memicu error 500', function () {
    $admin = User::factory()->admin()->create();

    $content = '<style>.grid-hero{display:grid;grid-template-columns:repeat(5,1fr);gap:20px}</style>'
        .'<section class="grid-hero"><div class="col"><h2>Kiri</h2></div><div class="col"><p>Kanan</p></div></section>';

    $this->actingAs($admin)->post('/office/preorder', [
        'content' => $content,
        'meta_description' => 'Konten dengan CSS grid.',
        'status' => 'draft',
    ])->assertRedirect();

    $page = PreorderPage::firstOrFail();

    expect($page->content)->toContain('grid-template-columns')
        ->and($page->content)->not->toContain('style="display:grid');
});
test('halaman preorder galeri (JSON v3) tampil: banner + ketentuan bonus + tahap minimum', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode([
            'v' => 3,
            'bonus' => ['nominal' => 1340, 'items' => 5, 'start' => '2026-12-10', 'end' => '2026-12-24'],
            'banner' => 'preorder/po-banner.webp',
            'tiers' => [
                ['min' => 1000, 'cols' => 2, 'items' => [
                    ['img' => 'preorder/a.webp', 'note' => 'random item'],
                    ['img' => 'preorder/b.webp', 'note' => null],
                ]],
                ['min' => 3000, 'cols' => 1, 'items' => [
                    ['img' => 'preorder/c.webp', 'note' => null],
                ]],
            ],
        ]),
    ]);

    $html = $this->get('/preorder-baru')->assertOk()->getContent();

    // Ketentuan bonus: nominal, maks item, rentang tanggal sebulan, kalimat chat tetap.
    expect(str_contains($html, 'Ketentuan Bonus'))->toBeTrue()
        ->and(str_contains($html, '¥1.340'))->toBeTrue()
        ->and(str_contains($html, 'maksimal <strong>5 item bonus</strong>'))->toBeTrue()
        ->and(str_contains($html, '10 – 24 Desember 2026'))->toBeTrue()
        ->and(str_contains($html, 'hubungi kami melalui chat!'))->toBeTrue()
        ->and(str_contains($html, 'preorder-banner'))->toBeTrue()
        ->and(str_contains($html, 'storage/preorder/po-banner.webp'))->toBeTrue()
        // Judul kecil di atas banner sudah tidak ada.
        ->and(str_contains($html, 'PREORDER AKTIF'))->toBeFalse()
        // Tahap minimum: judul + foto + catatan kecil di bawah foto.
        ->and(str_contains($html, 'Minimum Pembelian'))->toBeTrue()
        ->and(str_contains($html, '¥1.000'))->toBeTrue()
        ->and(str_contains($html, '¥3.000'))->toBeTrue()
        ->and(str_contains($html, 'random item'))->toBeTrue()
        ->and(str_contains($html, 'data-cols="2"'))->toBeTrue()
        ->and(substr_count($html, 'preorder/a.webp'))->toBe(1)
        // Grid collapsing di HP via media query.
        ->and(str_contains($html, 'repeat(2, 1fr) !important'))->toBeTrue();
});

test('konten galeri JSON tidak lolos lewat clean_html (tetap valid JSON)', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode(['v' => 3, 'bonus' => [], 'banner' => 'preorder/b.webp', 'tiers' => []]),
    ]);

    $html = $this->get('/preorder-baru')->assertOk()->getContent();

    // Legacy renderer tidak mem-parse JSON — pastikan jalur galeri yang dipakai.
    expect(str_contains($html, 'preorder-banner'))->toBeTrue()
        ->and(str_contains($html, 'preorder-content'))->toBeFalse();
});

test('tanggal preorder beda bulan tampil dengan format singkat', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode([
            'v' => 3,
            'bonus' => ['nominal' => 900, 'items' => 0, 'start' => '2026-12-28', 'end' => '2027-01-05'],
            'banner' => null,
            'tiers' => [],
        ]),
    ]);

    $html = $this->get('/preorder-baru')->assertOk()->getContent();

    expect(str_contains($html, '28 Des 2026 – 5 Januari 2027'))->toBeTrue()
        // Maks item 0 = baris item tidak muncul.
        ->and(str_contains($html, 'item bonus'))->toBeFalse();
});

test('lewat tanggal selesai preorder = 404 di publik', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode([
            'v' => 3,
            'bonus' => ['nominal' => 1340, 'items' => 5, 'start' => '2020-01-01', 'end' => '2020-01-10'],
            'banner' => 'preorder/po-banner.webp',
            'tiers' => [],
        ]),
    ]);

    $this->get('/preorder-baru')->assertNotFound();
});

test('perintah preorder:expire menghapus foto & mengosongkan konten (anti orphan)', function () {
    Storage::disk('local')->put('preorder/po-banner.webp', 'x');
    Storage::disk('local')->put('preorder/po-a.webp', 'x');
    Storage::disk('local')->put('preorder/po-terpakai-lain.webp', 'x');

    $page = PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode([
            'v' => 3,
            'bonus' => ['nominal' => 1340, 'items' => 5, 'start' => '2020-01-01', 'end' => now('Asia/Jakarta')->subDay()->toDateString()],
            'banner' => 'preorder/po-banner.webp',
            'tiers' => [
                ['min' => 1000, 'cols' => 1, 'items' => [['img' => 'preorder/po-a.webp', 'note' => 'random item']]],
            ],
        ]),
    ]);

    $this->artisan('preorder:expire')->assertExitCode(0);

    $page->refresh();
    expect($page->content)->toBeNull()
        ->and($page->status)->toBe('draft')
        ->and(Storage::disk('local')->files('preorder'))->toBe([]);

    // Jalankan lagi = tanpa efek (tidak ada konten).
    $this->artisan('preorder:expire')->assertExitCode(0);
});

test('perintah preorder:expire tidak menyentuh preorder yang masih aktif', function () {
    Storage::disk('local')->put('preorder/po-banner.webp', 'x');

    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode([
            'v' => 3,
            'bonus' => ['nominal' => 1340, 'items' => 5, 'start' => '2026-01-01', 'end' => now('Asia/Jakarta')->addYear()->toDateString()],
            'banner' => 'preorder/po-banner.webp',
            'tiers' => [],
        ]),
    ]);

    $this->artisan('preorder:expire')->assertExitCode(0);

    expect(Storage::disk('local')->files('preorder'))->not->toBe([])
        ->and(PreorderPage::firstOrFail()->content)->not->toBeNull();
});
