<?php

use App\Models\PreorderPage;
use App\Models\User;

test('admin dapat membuat dan mengubah halaman preorder', function () {
    $admin = User::factory()->admin()->create();
    $content = '<section><h2>Preorder Baru</h2><p>Detail produk.</p></section>';

    $this->actingAs($admin)->post('/office/preorder', [
        'title' => 'Preorder Baru',
        'slug' => 'preorder-baru',
        'content' => $content,
        'meta_description' => 'Informasi preorder terbaru.',
        'status' => 'draft',
    ])->assertRedirect(route('office.preorder.index'));

    $page = PreorderPage::where('slug', 'preorder-baru')->firstOrFail();

    // Konten disimpan sebagai hasil sanitasi (XSS) — tag berbahaya hilang, format dipertahankan.
    expect($page->content)->toBe(clean_html($content, 'preorder'))
        ->and($page->status)->toBe('draft');

    $this->actingAs($admin)->put("/office/preorder/{$page->id}", [
        'title' => 'Preorder Baru',
        'slug' => 'preorder-baru',
        'content' => $content,
        'meta_description' => 'Informasi preorder terbaru.',
        'status' => 'publish',
    ])->assertRedirect(route('office.preorder.index'));

    expect($page->fresh()->status)->toBe('publish');
});

test('halaman preorder publish tampil secara publik dengan html dan meta seo', function () {
    PreorderPage::create([
        'title' => 'Preorder Baru',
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
        'title' => 'Preorder Draft',
        'slug' => 'preorder-draft',
        'content' => '<p>Belum dipublish.</p>',
        'status' => 'draft',
    ]);

    $this->get('/preorder-draft')->assertNotFound();
});

test('guest tidak dapat mengelola halaman preorder', function () {
    $this->get('/office/preorder')->assertRedirect('/login');
});

test('konten preorder dengan css grid tidak memicu error 500', function () {
    $admin = User::factory()->admin()->create();

    $content = '<style>.grid-hero{display:grid;grid-template-columns:1fr 1fr;gap:20px}</style>'
        .'<section class="grid-hero" style="display:grid;grid-template-columns:repeat(2,1fr)">'
        .'<div class="col"><h2>Kiri</h2></div><div class="col"><p>Kanan</p></div></section>';

    $this->actingAs($admin)->post('/office/preorder', [
        'title' => 'Preorder Grid',
        'slug' => 'preorder-grid',
        'content' => $content,
        'meta_description' => 'Konten dengan CSS grid.',
        'status' => 'draft',
    ])->assertRedirect(route('office.preorder.index'));

    $page = PreorderPage::where('slug', 'preorder-grid')->firstOrFail();

    // CSS grid tetap tersimpan di blok <style>, atribut style inline dibuang.
    expect($page->content)->toContain('grid-template-columns')
        ->and($page->content)->not->toContain('style="display:grid');
});