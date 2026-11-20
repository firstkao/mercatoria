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