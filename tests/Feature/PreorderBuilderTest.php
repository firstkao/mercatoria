<?php

use App\Models\PreorderPage;
use App\Models\User;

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
        'title' => 'PO Spesial',
        'slug' => 'po-spesial',
        'status' => 'draft',
        'content' => $content,
    ])->assertRedirect();

    $page = PreorderPage::where('slug', 'po-spesial')->firstOrFail();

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
        'files' => [Illuminate\Http\UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
    ])->assertUnprocessable();
});
