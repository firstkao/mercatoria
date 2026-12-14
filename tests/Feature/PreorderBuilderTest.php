<?php

use App\Models\PreorderPage;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('profil purifier preorder mempertahankan style & class, membuang script', function () {
    $html = '<section class="preorder-banner"><h2 class="preorder-banner__title">Banner PO</h2></section>'
        .'<div class="preorder-gallery preorder-gallery--3">'
        .'<img src="/storage/preorder/a.webp" alt="a"><img src="/storage/preorder/b.webp" alt="b">'
        .'</div>'
        .'<script>alert(1)</script>'
        .'<p onclick="alert(2)">teks</p>'
        .'<style>.preorder-gallery--3{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem}@import url(evil.css);</style>';

    $clean = clean_html($html, 'preorder');

    expect($clean)->toContain('preorder-banner')
        ->and($clean)->toContain('preorder-gallery--3')
        ->and($clean)->toContain('<style data-cms-editor-style>')
        ->and($clean)->toContain('grid-template-columns')
        ->and($clean)->not->toContain('alert(1)')
        ->and($clean)->not->toContain('onclick')
        ->and($clean)->not->toContain('@import')
        ->and(substr_count($clean, '<img'))->toBe(2);
});

test('simpan halaman preorder memakai purifier profile preorder', function () {
    $admin = User::factory()->admin()->create();

    $content = '<section class="preorder-banner"><h2>Halo PO</h2></section>'
        .'<script>alert("xss")</script>'
        .'<style>.preorder-banner{padding:40px;background-size:cover}</style>';

    $this->actingAs($admin)->post('/office/preorder', [
        'status' => 'draft',
        'content' => $content,
    ])->assertRedirect();

    $page = PreorderPage::firstOrFail();

    expect($page->content)->toContain('preorder-banner')
        ->and($page->content)->toContain('<style data-cms-editor-style>')
        ->and($page->content)->toContain('background-size')
        ->and($page->content)->not->toContain('<script');
});

test('upload gambar preorder mengembalikan format asset GrapesJS', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->postJson('/office/preorder/assets', [
        'files' => [noisyUploadedImage('banner-po.jpg', 400, 400)],
    ])->assertOk();

    $data = $response->json('data');

    expect($data)->toHaveCount(1)
        ->and($data[0]['src'])->not->toBeEmpty()
        ->and($data[0]['src'])->toContain('/storage/preorder/');

    $relative = ltrim(str_replace('/storage/', '', parse_url($data[0]['src'], PHP_URL_PATH)), '/');

    expect(is_file(storage_path('app/private/'.$relative)))->toBeTrue();

    // Gambar privat tetap bisa disajikan lewat route /storage/*.
    $this->get('/storage/'.$relative)->assertOk();
});

test('upload gambar preorder menolak file bukan gambar', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->postJson('/office/preorder/assets', [
        'files' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
    ])->assertUnprocessable();
});

test('form editor galeri: blok banner berulang, tanpa editor teks', function () {
    $admin = User::factory()->admin()->create();
    $page = PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'content' => null,
        'status' => 'draft',
    ]);

    $html = $this->actingAs($admin)->get("/office/preorder/{$page->id}/edit")->assertOk()->getContent();

    expect(str_contains($html, 'id="pe-banner"'))->toBeTrue()
        ->and(str_contains($html, 'id="pe-rows"'))->toBeTrue()
        ->and(str_contains($html, 'id="pe-add-row"'))->toBeTrue()
        // Root editor + periode dirender lewat Vite/JS.
        ->and(str_contains($html, 'id="preorder-editor"'))->toBeTrue()
        ->and(str_contains($html, 'id="pe-start"'))->toBeTrue()
        ->and(str_contains($html, 'id="pe-end"'))->toBeTrue()
        // Judul kecil & meta SEO dihapus (keputusan desain).
        ->and(str_contains($html, 'id="pe-title"'))->toBeFalse()
        ->and(str_contains($html, 'name="meta_description"'))->toBeFalse()
        // Tidak ada lagi editor teks/blok GrapesJS.
        ->and(str_contains($html, 'id="gjs"'))->toBeFalse()
        ->and(str_contains($html, 'id="gjs-blocks"'))->toBeFalse()
        ->and(str_contains($html, 'data-upload-url="'))->toBeTrue()
        ->and(str_contains($html, 'name="title"'))->toBeFalse()
        ->and(str_contains($html, 'name="slug"'))->toBeFalse();
});

test('simpan galeri preorder: JSON dikanonikalisasi, path di luar preorder/ ditolak', function () {
    $admin = User::factory()->admin()->create();

    $payload = [
        'status' => 'publish',
        'content' => json_encode([
            'v' => 4,
            'blocks' => [
                [
                    'banner' => 'preorder/po-banner.webp',
                    'start' => '2026-12-10',
                    'end' => '2026-12-24',
                    'bonus' => ['nominal' => 1340, 'items' => 5],
                    'tiers' => [
                        ['min' => 1000, 'cols' => 3, 'items' => [
                            ['img' => 'preorder/po-1.webp', 'note' => 'random <b>item</b>'],
                            ['img' => 'preorder/po-2.webp', 'note' => null],
                            ['img' => 'preorder/po-3.webp', 'note' => ''],
                        ]],
                        ['min' => 0, 'cols' => 2, 'items' => [
                            ['img' => 'preorder/po-5.webp', 'note' => null],
                            ['img' => null, 'note' => 'tanpa foto'],
                        ]],
                    ],
                ],
            ],
        ]),
    ];

    $this->actingAs($admin)->post('/office/preorder', $payload)->assertRedirect();

    $page = PreorderPage::firstOrFail();
    $decoded = json_decode((string) $page->content, true);

    expect(($decoded['v'] ?? 0))->toBe(4)
        ->and(count($decoded['blocks']))->toBe(1);

    $block = $decoded['blocks'][0];

    expect($block['banner'])->toBe('preorder/po-banner.webp')
        ->and($block['start'])->toBe('2026-12-10')
        ->and($block['end'])->toBe('2026-12-24')
        ->and($block['bonus']['nominal'])->toBe(1340)
        ->and($block['bonus']['items'])->toBe(5)
        ->and(count($block['tiers']))->toBe(2)
        ->and(count($block['tiers'][0]['items']))->toBe(3)
        // Catatan dibersihkan dari HTML.
        ->and($block['tiers'][0]['items'][0]['note'])->toBe('random item')
        ->and($block['tiers'][0]['items'][1]['note'])->toBeNull()
        ->and($block['tiers'][0]['items'][2]['note'])->toBeNull()
        // Slot tanpa foto tetap null rapi.
        ->and($block['tiers'][1]['items'][1]['img'])->toBeNull();
});

test('konten lama v3 yang disimpan ulang berubah jadi satu blok v4', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/preorder', [
        'status' => 'publish',
        'content' => json_encode([
            'v' => 3,
            'bonus' => ['nominal' => 1340, 'items' => 5, 'start' => '2026-12-10', 'end' => '2026-12-24'],
            'banner' => 'preorder/po-banner.webp',
            'tiers' => [['min' => 1000, 'cols' => 1, 'items' => [['img' => 'preorder/po-1.webp', 'note' => null]]]],
        ]),
    ])->assertRedirect();

    $decoded = json_decode((string) PreorderPage::firstOrFail()->content, true);

    expect(($decoded['v'] ?? 0))->toBe(4)
        ->and(count($decoded['blocks']))->toBe(1)
        ->and($decoded['blocks'][0]['banner'])->toBe('preorder/po-banner.webp')
        ->and($decoded['blocks'][0]['start'])->toBe('2026-12-10')
        ->and($decoded['blocks'][0]['end'])->toBe('2026-12-24')
        ->and($decoded['blocks'][0]['bonus']['nominal'])->toBe(1340)
        ->and($decoded['blocks'][0]['tiers'][0]['items'][0]['img'])->toBe('preorder/po-1.webp');
});

test('path gambar di luar preorder/ ditolak', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/preorder', [
        'status' => 'draft',
        'content' => json_encode([
            'v' => 4,
            'blocks' => [
                ['banner' => 'payment-proofs/rahasia.jpg', 'start' => null, 'end' => null, 'bonus' => ['nominal' => 0, 'items' => 0], 'tiers' => []],
            ],
        ]),
    ])->assertSessionHasErrors('content');

    expect(str_contains((string) (PreorderPage::query()->latest('id')->first()?->content ?? ''), 'payment-proofs'))->toBeFalse();
});

test('foto preorder yang dilepas saat sunting banner dihapus LANGSUNG (keputusan 11 Des)', function () {
    $admin = User::factory()->admin()->create();
    Storage::disk('local')->put('preorder/po-old.webp', 'x');
    Storage::disk('local')->put('preorder/po-old-compressed.webp', 'x');

    $page = PreorderPage::create([
        'title' => 'PO', 'slug' => 'preorder-test1', 'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/po-old.webp', 'tiers' => []],
        ]]),
    ]);

    // Sunting: banner diganti ke foto lain → foto lama harus lenyap (beserta turunannya).
    $this->actingAs($admin)->put("/office/preorder/{$page->id}", [
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/po-new.webp', 'tiers' => []],
        ]]),
    ])->assertRedirect();

    expect(Storage::disk('local')->exists('preorder/po-old.webp'))->toBeFalse()
        ->and(Storage::disk('local')->exists('preorder/po-old-compressed.webp'))->toBeFalse()
        ->and(Storage::disk('local')->exists('preorder/po-new.webp'))->toBeFalse(); // tidak pernah ada, tak dihapus salah sasaran
});

test('foto preorder yang dipakai banner lain TIDAK dihapus saat sunting satu banner', function () {
    $admin = User::factory()->admin()->create();
    Storage::disk('local')->put('preorder/po-shared.webp', 'x');

    PreorderPage::create([
        'title' => 'PO A', 'slug' => 'preorder-test2', 'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/po-shared.webp', 'tiers' => []],
        ]]),
    ]);
    $pageB = PreorderPage::create([
        'title' => 'PO B', 'slug' => 'preorder-test3', 'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/po-shared.webp', 'tiers' => []],
        ]]),
    ]);

    // Lepas foto dari B — masih dipakai A → file tetap ada.
    $this->actingAs($admin)->put("/office/preorder/{$pageB->id}", [
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => null, 'tiers' => []],
        ]]),
    ])->assertRedirect();

    expect(Storage::disk('local')->exists('preorder/po-shared.webp'))->toBeTrue();
});
