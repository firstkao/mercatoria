<?php

use App\Console\Commands\ExpirePreorderPage;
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

test('menu admin preorder menampilkan daftar blok diurut dari tanggal berakhir', function () {
    $admin = User::factory()->admin()->create();
    $today = now('Asia/Jakarta')->toDateString();
    $endA = now('Asia/Jakarta')->subDays(5)->toDateString();
    $endC = now('Asia/Jakarta')->addDays(3)->toDateString();
    $endB = now('Asia/Jakarta')->addDays(10)->toDateString();
    $page = PreorderPage::create([
        'title' => PreorderPageController::SINGLE_TITLE,
        'slug' => PreorderPageController::SINGLE_SLUG,
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            // Banner A selesai lebih dulu, Banner B paling akhir, D dijadwalkan.
            ['banner' => 'preorder/a.webp', 'start' => '2020-01-01', 'end' => $endA, 'bonus' => ['nominal' => 500, 'items' => 2], 'tiers' => []],
            ['banner' => 'preorder/b.webp', 'start' => $today, 'end' => $endB, 'bonus' => ['nominal' => 900, 'items' => 0], 'tiers' => []],
            ['banner' => 'preorder/c.webp', 'start' => $today, 'end' => $endC, 'bonus' => ['nominal' => 700, 'items' => 1], 'tiers' => []],
            ['banner' => 'preorder/d.webp', 'start' => now('Asia/Jakarta')->addDays(1)->toDateString(), 'end' => now('Asia/Jakarta')->addDays(20)->toDateString(), 'bonus' => ['nominal' => 0, 'items' => 0], 'tiers' => []],
        ]]),
    ]);

    $html = $this->actingAs($admin)->get('/office/preorder')->assertOk()->getContent();

    // Urutan A (end terdekat) → C → B → D (dijadwalkan, paling akhir).
    $posA = mb_strpos($html, 'preorder/a.webp');
    $posC = mb_strpos($html, 'preorder/c.webp');
    $posB = mb_strpos($html, 'preorder/b.webp');
    $posD = mb_strpos($html, 'preorder/d.webp');

    expect($posA)->toBeLessThan($posC)
        ->and($posC)->toBeLessThan($posB)
        ->and($posB)->toBeLessThan($posD)
        // Status blok dihitung dari tanggalnya.
        ->and($html)->toContain('Selesai')
        ->and($html)->toContain('Aktif')
        ->and($html)->toContain('Dijadwalkan')
        // Nominal bonusan tampil di daftar.
        ->and($html)->toContain('¥700')
        // Menuju editor, bukan entri terpisah.
        ->and($html)->toContain('/office/preorder/'.$page->id.'/edit');
});

test('menu admin preorder kosong tidak membuat halaman otomatis', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/office/preorder')->assertOk();

    expect(PreorderPage::count())->toBe(0);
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

test('halaman preorder publish tampil secara publik dengan html dan meta seo (konten legacy)', function () {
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

test('halaman preorder galeri (JSON v4) tampil: banyak blok, tiap blok punya banner + bonusan sendiri', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            [
                'banner' => 'preorder/po-banner-a.webp',
                'start' => now('Asia/Jakarta')->subDay()->toDateString(),
                'end' => now('Asia/Jakarta')->addDays(19)->toDateString(),
                'bonus' => ['nominal' => 1340, 'items' => 5],
                'tiers' => [
                    ['min' => 1000, 'cols' => 2, 'items' => [
                        ['img' => 'preorder/a.webp', 'note' => 'random item'],
                        ['img' => 'preorder/b.webp', 'note' => null],
                    ]],
                ],
            ],
            [
                'banner' => 'preorder/po-banner-b.webp',
                'start' => null,
                'end' => null,
                'bonus' => ['nominal' => 900, 'items' => 0],
                'tiers' => [
                    ['min' => 3000, 'cols' => 1, 'items' => [
                        ['img' => 'preorder/c.webp', 'note' => null],
                    ]],
                ],
            ],
        ]]),
    ]);

    $html = $this->get('/preorder-baru')->assertOk()->getContent();

    // Blok A: ketentuan bonus lengkap + rentang tanggal sebulan.
    expect(str_contains($html, 'Ketentuan Bonus'))->toBeTrue()
        ->and(substr_count($html, 'Ketentuan Bonus'))->toBe(2)
        ->and(str_contains($html, '¥1.340'))->toBeTrue()
        ->and(str_contains($html, 'maksimal <strong>5 item bonus</strong>'))->toBeTrue()
        ->and(str_contains($html, 'Desember 2026'))->toBeTrue()
        ->and(str_contains($html, 'storage/preorder/po-banner-a.webp'))->toBeTrue()
        ->and(str_contains($html, 'storage/preorder/po-banner-b.webp'))->toBeTrue()
        // Tahap minimum per blok.
        ->and(str_contains($html, '¥1.000'))->toBeTrue()
        ->and(str_contains($html, '¥3.000'))->toBeTrue()
        ->and(str_contains($html, 'random item'))->toBeTrue()
        ->and(str_contains($html, 'data-cols="2"'))->toBeTrue();
});

test('blok di luar periode tidak tampil di publik; blok tanpa tanggal selalu aktif', function () {
    $today = now('Asia/Jakarta');
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/lampau.webp', 'start' => '2020-01-01', 'end' => $today->copy()->subDay()->toDateString(), 'bonus' => ['nominal' => 100, 'items' => 0], 'tiers' => []],
            ['banner' => 'preorder/akan-datang.webp', 'start' => $today->copy()->addDay()->toDateString(), 'end' => $today->copy()->addYear()->toDateString(), 'bonus' => ['nominal' => 100, 'items' => 0], 'tiers' => []],
            ['banner' => 'preorder/aktif.webp', 'start' => $today->copy()->subDay()->toDateString(), 'end' => $today->copy()->addDay()->toDateString(), 'bonus' => ['nominal' => 200, 'items' => 0], 'tiers' => []],
            ['banner' => 'preorder/tanpa-tanggal.webp', 'start' => null, 'end' => null, 'bonus' => ['nominal' => 300, 'items' => 0], 'tiers' => []],
        ]]),
    ]);

    $html = $this->get('/preorder-baru')->assertOk()->getContent();

    expect(str_contains($html, 'preorder/lampau.webp'))->toBeFalse()
        ->and(str_contains($html, 'preorder/akan-datang.webp'))->toBeFalse()
        ->and(str_contains($html, 'preorder/aktif.webp'))->toBeTrue()
        ->and(str_contains($html, 'preorder/tanpa-tanggal.webp'))->toBeTrue();
});

test('semua blok lewat end + halaman publish = 404 di publik', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/po-banner.webp', 'start' => '2020-01-01', 'end' => '2020-01-10', 'bonus' => ['nominal' => 1340, 'items' => 5], 'tiers' => []],
        ]]),
    ]);

    $this->get('/preorder-baru')->assertNotFound();
});

test('perintah preorder:expire hapus blok lewat end + fotonya, blok lain tetap (anti orphan)', function () {
    Storage::disk('local')->put('preorder/selesai.webp', 'x');
    Storage::disk('local')->put('preorder/aktif.webp', 'x');
    Storage::disk('local')->put('preorder/pakai-bersama.webp', 'x');
    Storage::disk('local')->put('preorder/lupa-upload.webp', 'x');

    $page = PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/selesai.webp', 'start' => '2020-01-01', 'end' => now('Asia/Jakarta')->subDay()->toDateString(), 'bonus' => ['nominal' => 100, 'items' => 0], 'tiers' => [
                ['min' => 1000, 'cols' => 1, 'items' => [['img' => 'preorder/pakai-bersama.webp', 'note' => null]]],
            ]],
            ['banner' => 'preorder/aktif.webp', 'start' => '2020-01-01', 'end' => now('Asia/Jakarta')->addYear()->toDateString(), 'bonus' => ['nominal' => 100, 'items' => 0], 'tiers' => [
                ['min' => 500, 'cols' => 1, 'items' => [['img' => 'preorder/pakai-bersama.webp', 'note' => null]]],
            ]],
        ]]),
    ]);

    $this->artisan('preorder:expire')->assertExitCode(0);

    $page->refresh();
    $decoded = json_decode((string) $page->content, true);

    expect(count($decoded['blocks']))->toBe(1)
        ->and($decoded['blocks'][0]['banner'])->toBe('preorder/aktif.webp')
        // Foto blok selesai yang masih dipakai blok lain = tetap ada.
        ->and(Storage::disk('local')->exists('preorder/pakai-bersama.webp'))->toBeTrue()
        ->and(Storage::disk('local')->exists('preorder/aktif.webp'))->toBeTrue()
        // Foto blok selesai + file lupa di-upload = disapu.
        ->and(Storage::disk('local')->exists('preorder/selesai.webp'))->toBeFalse()
        ->and(Storage::disk('local')->exists('preorder/lupa-upload.webp'))->toBeFalse();

    // Jalankan lagi = tanpa efek.
    $this->artisan('preorder:expire')->assertExitCode(0);
});

test('perintah preorder:expire kosongkan konten saat semua blok selesai', function () {
    Storage::disk('local')->put('preorder/po-banner.webp', 'x');

    $page = PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/po-banner.webp', 'start' => '2020-01-01', 'end' => now('Asia/Jakarta')->subDay()->toDateString(), 'bonus' => ['nominal' => 1340, 'items' => 5], 'tiers' => []],
        ]]),
    ]);

    $this->artisan('preorder:expire')->assertExitCode(0);

    $page->refresh();
    expect($page->content)->toBeNull()
        ->and($page->status)->toBe('draft')
        ->and(Storage::disk('local')->files('preorder'))->toBe([]);
});

test('konten lama v3 tampil sebagai satu blok & ikut aturan periode', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'status' => 'publish',
        'content' => json_encode([
            'v' => 3,
            'bonus' => ['nominal' => 900, 'items' => 0, 'start' => now('Asia/Jakarta')->subDay()->toDateString(), 'end' => '2027-01-05'],
            'banner' => null,
            'tiers' => [],
        ]),
    ]);

    $html = $this->get('/preorder-baru')->assertOk()->getContent();

    expect(str_contains($html, 'Januari 2027'))->toBeTrue()
        ->and(str_contains($html, 'item bonus'))->toBeFalse();
});

test('konten lama v3 yang sudah lewat end tidak tampil (404) dan cron membersihkan', function () {
    Storage::disk('local')->put('preorder/po-banner.webp', 'x');

    $page = PreorderPage::create([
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

    $this->artisan('preorder:expire')->assertExitCode(0);

    $page->refresh();
    expect($page->content)->toBeNull()
        ->and(Storage::disk('local')->files('preorder'))->toBe([]);
});
