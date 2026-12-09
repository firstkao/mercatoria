<?php

use App\Models\AdminLog;
use App\Models\Page;
use App\Models\User;

test('admin dapat membuat dan mengubah halaman cms', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/pages', [
        'title' => 'Tentang Kami',
        'slug' => 'tentang-kami',
        'content' => 'Kami adalah toko merch.',
        'status' => 'publish',
    ])->assertRedirect();

    $page = Page::where('slug', 'tentang-kami')->firstOrFail();

    $this->actingAs($admin)->put("/office/pages/{$page->id}", [
        'title' => 'Tentang Kami',
        'slug' => 'tentang-kami',
        'content' => 'Teks baru.',
        'status' => 'publish',
    ])->assertRedirect();

    expect($page->fresh()->content)->toBe('<p>Teks baru.</p>');
});

test('konten cms panjang berformat html tersimpan utuh tanpa strip tags', function () {
    $admin = User::factory()->admin()->create();
    $content = '<h2>Judul Panduan</h2>'.str_repeat(
        '<p>Paragraf dengan <strong>tebal</strong>, <em>miring</em>, dan <a href="/tnc">tautan</a>.</p>',
        200
    );

    $this->actingAs($admin)->post('/office/pages', [
        'title' => 'Panduan Panjang',
        'slug' => 'panduan-panjang',
        'content' => $content,
        'status' => 'publish',
    ])->assertRedirect();

    $stored = (string) Page::where('slug', 'panduan-panjang')->firstOrFail()->content;

    expect(strlen($content))->toBeGreaterThan(10000)
        ->and($stored)->toContain('<strong>tebal</strong>')
        ->and($stored)->toContain('href="/tnc"');
});

test('konten cms di-sanitasi: tag script dan javascript dibuang', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/pages', [
        'title' => 'Uji XSS',
        'slug' => 'uji-xss',
        'content' => '<p>aman</p><script>alert(1)</script><a href="javascript:alert(1)">klik</a>',
        'status' => 'publish',
    ])->assertRedirect();

    $content = (string) Page::where('slug', 'uji-xss')->firstOrFail()->content;

    expect($content)->not->toContain('<script')
        ->and($content)->not->toContain('javascript:')
        ->and($content)->toContain('<p>aman</p>');
});

test('halaman cms aktif tampil di halaman publik', function () {
    Page::factory()->create([
        'slug' => 'tentang-kami',
        'title' => 'Tentang Kami',
        'content' => 'Kami adalah toko merch terpercaya.',
        'status' => 'publish',
    ]);

    $this->get('/tentang-kami')
        ->assertOk()
        ->assertSee('Tentang Kami')
        ->assertSee('toko merch terpercaya');
});

test('halaman cms custom dirender sebagai rich text pada slug yang dipublikasikan', function () {
    // Slug 'reseller' kini rute fitur reseller.show (PRD §52 v4.20) — bukan CMS.
    Page::factory()->create([
        'slug' => 'informasi-karir',
        'title' => 'Informasi Karir',
        'content' => '<p>Hubungi <strong>tim karir</strong>.</p>',
        'status' => 'publish',
    ]);

    $this->actingAs(User::factory()->create())
        ->get('/informasi-karir')
        ->assertOk()
        ->assertSee('<strong>tim karir</strong>', false);
});

test('halaman cms nonaktif tidak tampil', function () {
    Page::factory()->create([
        'slug' => 'faq',
        'title' => 'FAQ',
        'content' => 'Isi FAQ',
        'status' => 'draft',
    ]);

    $this->get('/faq')->assertNotFound();
});

test('halaman publik tetap placeholder bila belum ada di cms', function () {
    $this->get('/cara-belanja')->assertOk()->assertSee('Menyusul');
});

test('perubahan halaman tercatat di admin logs', function () {
    $admin = User::factory()->admin()->create();
    $page = Page::factory()->create(['slug' => 'tnc', 'content' => 'Lama', 'status' => 'publish']);

    $this->actingAs($admin)->put("/office/pages/{$page->id}", [
        'title' => $page->title,
        'slug' => $page->slug,
        'content' => 'Baru',
        'status' => 'publish',
    ]);

    expect(AdminLog::where('model', 'Page')->exists())->toBeTrue();
});

test('admin dapat menghapus halaman cms', function () {
    $admin = User::factory()->admin()->create();
    $page = Page::factory()->create(['slug' => 'dihapus']);

    $this->actingAs($admin)->delete("/office/pages/{$page->id}")->assertRedirect();

    expect(Page::where('slug', 'dihapus')->exists())->toBeFalse();
});

test('penghapusan halaman tercatat di admin logs', function () {
    $admin = User::factory()->admin()->create();
    $page = Page::factory()->create(['slug' => 'dihapus-log']);

    $this->actingAs($admin)->delete("/office/pages/{$page->id}");

    expect(AdminLog::where('model', 'Page')->where('action', 'delete')->exists())->toBeTrue();
});

test('non-admin ditolak 403 menghapus halaman', function () {
    $customer = User::factory()->create();
    $page = Page::factory()->create();

    $this->actingAs($customer)->delete("/office/pages/{$page->id}")->assertForbidden();

    expect(Page::whereKey($page->id)->exists())->toBeTrue();
});

test('guest tidak bisa menghapus halaman', function () {
    $page = Page::factory()->create();

    $this->delete("/office/pages/{$page->id}")->assertRedirect('/login');

    expect(Page::whereKey($page->id)->exists())->toBeTrue();
});
