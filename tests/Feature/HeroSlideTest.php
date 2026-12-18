<?php

use App\Models\AdminLog;
use App\Models\HeroSlide;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('hero slide aktif tampil di landing dengan struktur image url', function () {
    $path = 'hero-slides/hero-promo-'.uniqid().'.jpg';
    Storage::disk('local')->put($path, 'x');

    HeroSlide::factory()->create([
        'image' => $path,
        'url' => '/promo/merch-sale',
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $html = $this->get('/')->getContent();

    expect($html)->toContain($path)
        ->toContain('/promo/merch-sale');
});

test('landing menampilkan placeholder saat belum ada hero slide aktif', function () {
    $html = $this->get('/')->getContent();

    expect($html)->toContain('img/placeholder/placeholder-lanskap-1200x400.png');
});

test('hero slide dengan file gambar hilang menampilkan placeholder', function () {
    HeroSlide::factory()->create([
        'image' => 'hero-slides/hilang-'.uniqid().'.jpg',
        'url' => '/promo-hilang',
        'is_active' => true,
    ]);

    $html = $this->get('/')->getContent();

    expect($html)->toContain('img/placeholder/placeholder-lanskap-1200x400.png')
        ->toContain('/promo-hilang');
});

test('hero slide nonaktif tidak tampil di landing', function () {
    HeroSlide::factory()->create([
        'image' => '/images/hero-mati.jpg',
        'url' => '/promo-mati',
        'is_active' => false,
    ]);

    $html = $this->get('/')->getContent();

    expect($html)->not->toContain('/images/hero-mati.jpg');
});

test('controller landing mengirim heroSlides berstruktur image url terurut', function () {
    HeroSlide::factory()->create(['image' => '/img/kedua.jpg', 'url' => '/a', 'sort_order' => 2, 'is_active' => true]);
    HeroSlide::factory()->create(['image' => '/img/pertama.jpg', 'url' => '/b', 'sort_order' => 1, 'is_active' => true]);

    $response = $this->get('/')->assertOk();
    $heroSlides = collect($response->viewData('heroSlides'));

    // Contract: kumpulan {image, url} terurut sort_order
    expect($heroSlides->pluck('image')->all())->toBe(['/img/pertama.jpg', '/img/kedua.jpg'])
        ->and($heroSlides->pluck('url')->all())->toBe(['/b', '/a']);
});

test('admin hero slide memakai placeholder saat file gambar hilang', function () {
    $admin = User::factory()->admin()->create();
    HeroSlide::factory()->create(['image' => 'hero-slides/hilang-'.uniqid().'.jpg']);

    $html = $this->actingAs($admin)->get('/office/hero-slides')->assertOk()->getContent();

    expect($html)->toContain('img/placeholder/placeholder-lanskap-1200x400.png');
});

test('admin dapat membuat mengubah dan menghapus hero slide', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/hero-slides', [
        'image' => UploadedFile::fake()->image('hero-1.jpg'),
        'sort_order' => 1,
        'is_active' => 1,
    ])->assertRedirect();

    $slide = HeroSlide::firstOrFail();
    $pathAwal = (string) $slide->image;

    $this->actingAs($admin)->put("/office/hero-slides/{$slide->id}", [
        'image' => UploadedFile::fake()->image('hero-1-baru.jpg'),
        'sort_order' => 2,
        'is_active' => 1,
    ])->assertRedirect();

    expect($slide->fresh()->image)->toStartWith('hero-slides/')
        ->and($slide->fresh()->image)->not->toBe($pathAwal);

    $this->actingAs($admin)->delete("/office/hero-slides/{$slide->id}")->assertRedirect();

    expect(HeroSlide::whereKey($slide->id)->exists())->toBeFalse();
});

test('kelola hero slide tercatat di admin logs', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/hero-slides', [
        'image' => UploadedFile::fake()->image('hero-log.jpg'),
        'is_active' => 1,
    ]);

    $slide = HeroSlide::firstOrFail();

    $this->actingAs($admin)->delete("/office/hero-slides/{$slide->id}");

    expect(AdminLog::where('model', 'HeroSlide')->where('action', 'create')->exists())->toBeTrue()
        ->and(AdminLog::where('model', 'HeroSlide')->where('action', 'delete')->exists())->toBeTrue();
});

test('non-admin ditolak 403 kelola hero slide', function () {
    $customer = User::factory()->create();
    $slide = HeroSlide::factory()->create();

    $this->actingAs($customer)->post('/office/hero-slides', ['image' => '/x.jpg'])->assertForbidden();
    $this->actingAs($customer)->put("/office/hero-slides/{$slide->id}", ['image' => '/x.jpg'])->assertForbidden();
    $this->actingAs($customer)->delete("/office/hero-slides/{$slide->id}")->assertForbidden();

    expect(HeroSlide::whereKey($slide->id)->exists())->toBeTrue();
});

test('image hero slide wajib diisi', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/hero-slides', ['url' => '/'])
        ->assertSessionHasErrors('image');
});
