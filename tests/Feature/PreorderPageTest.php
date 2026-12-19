<?php

use App\Http\Controllers\Admin\PreorderPageController;
use App\Models\PreorderPage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

test('tiap simpan dari form buat = entri banner baru dengan slug unik', function () {
    $admin = User::factory()->admin()->create();
    $content = '<section><h2>Preorder Baru</h2><p>Detail produk.</p></section>';

    $this->actingAs($admin)->post('/office/preorder', [
        'content' => $content,
        'meta_description' => 'Informasi preorder terbaru.',
        'status' => 'draft',
    ])->assertRedirect();

    $first = PreorderPage::firstOrFail();

    expect($first->title)->toBe(PreorderPageController::SINGLE_TITLE)
        ->and($first->slug)->toStartWith('preorder-')
        ->and($first->slug)->not->toBe('preorder-baru')
        ->and($first->content)->toBe(clean_html($content, 'preorder'))
        ->and(PreorderPage::count())->toBe(1);

    // Simpan lagi = entri kedua (sendiri-sendiri), bukan menimpa.
    $this->actingAs($admin)->post('/office/preorder', [
        'content' => $content,
        'meta_description' => 'Info baru.',
        'status' => 'publish',
    ])->assertRedirect();

    expect(PreorderPage::count())->toBe(2)
        ->and(PreorderPage::orderByDesc('id')->first()->status)->toBe('publish')
        ->and($first->fresh()->status)->toBe('draft');
});

test('sunting banner tidak mengubah slug', function () {
    $admin = User::factory()->admin()->create();
    $page = PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-abc12345',
        'content' => json_encode(['v' => 4, 'blocks' => []]),
        'status' => 'draft',
    ]);

    $this->actingAs($admin)->put("/office/preorder/{$page->id}", [
        'content' => '<p>Isi baru.</p>',
        'status' => 'publish',
    ])->assertRedirect();

    expect($page->fresh()->slug)->toBe('preorder-abc12345')
        ->and($page->fresh()->title)->toBe(PreorderPageController::SINGLE_TITLE);
});

test('daftar admin diurut dari tanggal berakhir terdekat, status dihitung dari tanggal', function () {
    $admin = User::factory()->admin()->create();
    $today = now('Asia/Jakarta')->toDateString();
    $block = fn (string $banner, string $start, string $end) => json_encode([
        'v' => 4,
        'blocks' => [['banner' => $banner, 'start' => $start, 'end' => $end, 'bonus' => ['nominal' => 500, 'items' => 0], 'tiers' => []]],
    ]);

    // Urutan submit sengaja dibalik agar sort daftar benar-benar teruji.
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-bbb', 'status' => 'publish', 'content' => $block('preorder/b.webp', $today, now('Asia/Jakarta')->addDays(10)->toDateString())]);
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-aaa', 'status' => 'publish', 'content' => $block('preorder/a.webp', '2020-01-01', now('Asia/Jakarta')->subDays(5)->toDateString())]);
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-ccc', 'status' => 'publish', 'content' => $block('preorder/c.webp', $today, now('Asia/Jakarta')->addDays(3)->toDateString())]);
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-ddd', 'status' => 'draft', 'content' => $block('preorder/d.webp', now('Asia/Jakarta')->addDays(11)->toDateString(), now('Asia/Jakarta')->addDays(20)->toDateString())]);

    $html = $this->actingAs($admin)->get('/office/preorder')->assertOk()->getContent();

    // Urutan A (end terdekat) → C → B → D.
    $posA = mb_strpos($html, 'preorder/a.webp');
    $posC = mb_strpos($html, 'preorder/c.webp');
    $posB = mb_strpos($html, 'preorder/b.webp');
    $posD = mb_strpos($html, 'preorder/d.webp');

    expect($posA)->toBeLessThan($posC)
        ->and($posC)->toBeLessThan($posB)
        ->and($posB)->toBeLessThan($posD)
        // Status: A selesai, C & B aktif, D masih draf.
        ->and($html)->toContain('Selesai')
        ->and($html)->toContain('Aktif')
        ->and($html)->toContain('Draf')
        // Tiap entri punya sunting & hapus sendiri.
        ->and(str_contains($html, 'office/preorder/'))->toBeTrue();
});

test('hapus banner: entri hilang, fotonya ikut dibersihkan kecuali dipakai entri lain', function () {
    $admin = User::factory()->admin()->create();
    Storage::disk('local')->put('preorder/satu.webp', 'x');
    Storage::disk('local')->put('preorder/bersama.webp', 'x');

    $make = fn (string $banner) => json_encode(['v' => 4, 'blocks' => [
        ['banner' => $banner, 'start' => '2020-01-01', 'end' => now('Asia/Jakarta')->addYear()->toDateString(), 'bonus' => ['nominal' => 0, 'items' => 0], 'tiers' => []],
    ]]);

    $a = PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-a', 'status' => 'publish', 'content' => $make('preorder/satu.webp')]);
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-b', 'status' => 'publish', 'content' => $make('preorder/bersama.webp')]);

    $this->actingAs($admin)->delete("/office/preorder/{$a->id}")->assertRedirect();

    expect(PreorderPage::count())->toBe(1)
        ->and(PreorderPage::find($a->id))->toBeNull()
        // Foto khusus entri A terhapus...
        ->and(Storage::disk('local')->exists('preorder/satu.webp'))->toBeFalse()
        // ...tapi foto yang masih dipakai entri B tetap ada.
        ->and(Storage::disk('local')->exists('preorder/bersama.webp'))->toBeTrue();
});

test('form preorder tidak lagi punya input title & slug', function () {
    $admin = User::factory()->admin()->create();
    $page = PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-abc',
        'content' => null,
        'status' => 'draft',
    ]);

    $html = $this->actingAs($admin)->get("/office/preorder/{$page->id}/edit")->assertOk()->getContent();

    expect(str_contains($html, 'name="title"'))->toBeFalse()
        ->and(str_contains($html, 'name="slug"'))->toBeFalse()
        ->and(str_contains($html, 'name="content"'))->toBeTrue();
});

test('semua banner aktif dari entri berbeda tampil gabung di /preorder-baru, diurut dari end', function () {
    $today = now('Asia/Jakarta');
    $block = fn (string $banner, ?string $start, ?string $end, int $nominal = 100) => json_encode([
        'v' => 4,
        'blocks' => [['banner' => $banner, 'start' => $start, 'end' => $end, 'bonus' => ['nominal' => $nominal, 'items' => 0], 'tiers' => []]],
    ]);

    // Urutan submit: B dulu, baru A — publik tetap diurut dari end.
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-b', 'status' => 'publish', 'content' => $block('preorder/b.webp', $today->toDateString(), $today->copy()->addDays(10)->toDateString(), 900)]);
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-a', 'status' => 'publish', 'content' => $block('preorder/a.webp', $today->copy()->subDay()->toDateString(), $today->copy()->addDays(3)->toDateString(), 500)]);
    // Draf & lewat end tidak ikut.
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-d', 'status' => 'draft', 'content' => $block('preorder/draft.webp', null, null)]);
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-e', 'status' => 'publish', 'content' => $block('preorder/lampau.webp', '2020-01-01', '2020-01-10')]);

    $html = $this->actingAs(User::factory()->create())->get('/preorder-baru')->assertOk()->getContent();

    $posA = mb_strpos($html, 'preorder/a.webp');
    $posB = mb_strpos($html, 'preorder/b.webp');

    expect($posA)->toBeLessThan($posB)
        ->and(str_contains($html, 'preorder/draft.webp'))->toBeFalse()
        ->and(str_contains($html, 'preorder/lampau.webp'))->toBeFalse()
        ->and(str_contains($html, 'Ketentuan Bonus'))->toBeTrue();
});

test('tidak ada banner aktif di /preorder-baru = halaman menyusul (bukan error)', function () {
    PreorderPage::create([
        'title' => 'PO',
        'slug' => 'preorder-lama',
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/lampau.webp', 'start' => '2020-01-01', 'end' => '2020-01-10', 'bonus' => ['nominal' => 100, 'items' => 0], 'tiers' => []],
        ]]),
    ]);

    $this->actingAs(User::factory()->create())->get('/preorder-baru')->assertOk()->assertSee('Menyusul', false);
});

test('halaman preorder publish dengan konten legacy html tampil via slug langsung', function () {
    PreorderPage::create([
        'title' => 'Pre-order Baru',
        'slug' => 'preorder-baru',
        'content' => '<section><h2>Preorder</h2><p><strong>Detail produk.</strong></p></section>',
        'meta_description' => 'Informasi preorder terbaru.',
        'status' => 'publish',
    ]);

    $this->actingAs(User::factory()->create())->get('/preorder-baru')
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

    // Slug tunggal = halaman gabungan; entri draf diabaikan → menyusul.
    // Preorder publik: tamu maupun akun sama-sama dapat halaman "Menyusul".
    $this->get('/preorder-baru')->assertOk()->assertSee('Menyusul', false);
    $this->actingAs(User::factory()->create())->get('/preorder-baru')->assertOk()->assertSee('Menyusul', false);
});

test('guest dapat melihat halaman preorder-baru yang aktif', function () {
    $today = now('Asia/Jakarta');
    PreorderPage::create([
        'title' => 'PO',
        'slug' => 'preorder-aktif',
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/guest-banner.webp', 'start' => $today->toDateString(), 'end' => $today->copy()->addDays(5)->toDateString(), 'bonus' => ['nominal' => 500, 'items' => 0], 'tiers' => []],
        ]]),
    ]);

    $this->get('/preorder-baru')
        ->assertOk()
        ->assertSee('preorder/guest-banner.webp')
        ->assertSee('Ketentuan Bonus');

    $this->flushSession();
    $this->actingAs(User::factory()->create())->get('/preorder-baru')
        ->assertOk()
        ->assertSee('preorder/guest-banner.webp');
});

test('slug preorder individual diarahkan ke halaman gabungan /preorder-baru', function () {
    $today = now('Asia/Jakarta');
    PreorderPage::create([
        'title' => 'PO',
        'slug' => 'preorder-guest123',
        'status' => 'publish',
        'content' => json_encode(['v' => 4, 'blocks' => [
            ['banner' => 'preorder/individual.webp', 'start' => $today->toDateString(), 'end' => $today->copy()->addDays(5)->toDateString(), 'bonus' => ['nominal' => 100, 'items' => 0], 'tiers' => []],
        ]]),
    ]);

    // Preorder publik — tamu pun ikut dialihkan ke halaman gabungan.
    $this->get('/preorder-guest123')->assertRedirect('/preorder-baru');
    $this->flushSession();

    $this->actingAs(User::factory()->create())->get('/preorder-guest123')->assertRedirect('/preorder-baru');
});

test('guest tidak dapat mengelola halaman preorder', function () {
    $this->get('/office/preorder')->assertRedirect('/login');
});

test('perintah preorder:expire hapus entri lewat end + fotonya, entri lain tetap (anti orphan)', function () {
    Storage::disk('local')->put('preorder/selesai.webp', 'x');
    Storage::disk('local')->put('preorder/aktif.webp', 'x');
    Storage::disk('local')->put('preorder/pakai-bersama.webp', 'x');
    Storage::disk('local')->put('preorder/lupa-upload.webp', 'x');

    $block = fn (string $banner, string $end, ?array $tier = null) => json_encode(['v' => 4, 'blocks' => [
        ['banner' => $banner, 'start' => '2020-01-01', 'end' => $end, 'bonus' => ['nominal' => 100, 'items' => 0], 'tiers' => $tier ? [$tier] : []],
    ]]);

    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-lama', 'status' => 'publish', 'content' => $block(
        'preorder/selesai.webp',
        now('Asia/Jakarta')->subDay()->toDateString(),
        ['min' => 1000, 'cols' => 1, 'items' => [['img' => 'preorder/pakai-bersama.webp', 'note' => null]]]
    )]);
    PreorderPage::create(['title' => 'PO', 'slug' => 'preorder-baru', 'status' => 'publish', 'content' => $block(
        'preorder/aktif.webp',
        now('Asia/Jakarta')->addYear()->toDateString(),
        ['min' => 500, 'cols' => 1, 'items' => [['img' => 'preorder/pakai-bersama.webp', 'note' => null]]]
    )]);

    $this->artisan('preorder:expire')->assertExitCode(0);

    expect(PreorderPage::count())->toBe(1)
        ->and(PreorderPage::first()->slug)->toBe('preorder-baru')
        // Foto yang masih dipakai entri lain tetap ada.
        ->and(Storage::disk('local')->exists('preorder/pakai-bersama.webp'))->toBeTrue()
        ->and(Storage::disk('local')->exists('preorder/aktif.webp'))->toBeTrue()
        // Foto entri selesai + file lupa di-upload = disapu.
        ->and(Storage::disk('local')->exists('preorder/selesai.webp'))->toBeFalse()
        ->and(Storage::disk('local')->exists('preorder/lupa-upload.webp'))->toBeFalse();

    // Jalankan lagi = tanpa efek.
    $this->artisan('preorder:expire')->assertExitCode(0);
});

test('konten lama v3/v2 tampil sebagai satu banner (kompatibel lama)', function () {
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

    $html = $this->actingAs(User::factory()->create())->get('/preorder-baru')->assertOk()->getContent();

    expect(str_contains($html, 'Ketentuan Bonus'))->toBeTrue()
        ->and(str_contains($html, 'Januari 2027'))->toBeTrue()
        ->and(str_contains($html, 'item bonus'))->toBeFalse();
});

test('blok chat admin di preorder memakai wa_admin dan hilang saat kosong', function () {
    // Dulu tautannya dari `url_whatsapp` (default "#") sehingga jadi tautan mati.
    $today = now('Asia/Jakarta');
    PreorderPage::create([
        'title' => 'PO',
        'slug' => 'preorder-wa',
        'status' => 'publish',
        'content' => json_encode([
            'v' => 4,
            'blocks' => [[
                'banner' => 'preorder/wa.webp',
                'start' => $today->toDateString(),
                'end' => $today->copy()->addDays(5)->toDateString(),
                'bonus' => ['nominal' => 500, 'items' => 0],
                'tiers' => [],
            ]],
        ]),
    ]);

    $user = User::factory()->create();

    // wa_admin kosong → ajakan chat tidak dirender (tidak ada tautan mati).
    $this->actingAs($user)->get('/preorder-baru')->assertOk()
        ->assertDontSee('Chat admin lewat WhatsApp', false);

    Setting::updateOrCreate(['key' => 'wa_admin'], ['value' => '0812-3456-7890', 'type' => 'string', 'group' => 'social']);
    Cache::forget('app_settings_all');

    $this->flushSession();
    $html = $this->actingAs($user)->get('/preorder-baru')->assertOk()->getContent();

    expect($html)->toContain('Chat admin lewat WhatsApp')
        ->toContain('https://wa.me/6281234567890?text=')
        ->toContain(rawurlencode('Halo Admin, saya mau tanya soal preorder ini.'));
});

test('dashboard menandai preorder yang segera berakhir (<= 3 hari)', function () {
    $admin = User::factory()->admin()->create();
    $today = now('Asia/Jakarta')->toDateString();
    $block = fn (string $slug, string $status, string $end) => PreorderPage::create([
        'title' => 'PO',
        'slug' => $slug,
        'status' => $status,
        'content' => json_encode([
            'v' => 4,
            'blocks' => [['banner' => 'preorder/x.webp', 'start' => $today, 'end' => $end, 'bonus' => ['nominal' => 0, 'items' => 0], 'tiers' => []]],
        ]),
    ]);

    // keputusan desain: kartu "Butuh Perhatian" + baris "Preorder Segera Berakhir".
    $block('preorder-soon', 'publish', now('Asia/Jakarta')->addDays(2)->toDateString());
    $block('preorder-later', 'publish', now('Asia/Jakarta')->addDays(30)->toDateString());
    $block('preorder-draft', 'draft', now('Asia/Jakarta')->addDays(1)->toDateString());

    $res = $this->actingAs($admin)->get(route('office.dashboard'))->assertOk();

    expect($res->getContent())->toContain('Preorder Segera Berakhir')
        ->and($res->viewData('pesananMenungguAksi')['preorder_segera'])->toBe(1); // draft tidak dihitung
});
