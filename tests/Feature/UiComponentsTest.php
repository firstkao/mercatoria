<?php

use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

function firstElement(string $html, string $tag): DOMElement
{
    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML('<!DOCTYPE html><html><body>'.$html.'</body></html>');
    libxml_clear_errors();

    return $dom->getElementsByTagName($tag)->item(0);
}

test('button merender 4 variant, disabled, dan type submit', function () {
    $variants = [
        'primary' => 'bg-ink',
        'secondary' => 'bg-white',
        'danger' => 'bg-danger',
        'ghost' => 'text-link',
    ];

    foreach ($variants as $variant => $class) {
        $html = (string) $this->blade('<x-button variant="'.$variant.'">Simpan</x-button>');

        expect($html)->toContain('rounded-lg')
            ->and($html)->toContain($class)
            ->and($html)->toContain('Simpan');
    }

    $enabled = firstElement((string) $this->blade('<x-button>Kirim</x-button>'), 'button');
    expect($enabled->hasAttribute('disabled'))->toBeFalse()
        ->and($enabled->getAttribute('type'))->toBe('button');

    $disabled = firstElement((string) $this->blade('<x-button disabled>Kirim</x-button>'), 'button');
    expect($disabled->hasAttribute('disabled'))->toBeTrue();

    $submit = firstElement((string) $this->blade('<x-button type="submit">Bayar</x-button>'), 'button');
    expect($submit->getAttribute('type'))->toBe('submit');
});

test('input merender label, hint, error, dan membaca $errors otomatis', function () {
    $base = (string) $this->blade('<x-input name="email" label="Email" hint="Pakai email aktif" />');

    expect($base)->toContain('Email')
        ->and($base)->toContain('Pakai email aktif')
        ->and($base)->toContain('name="email"')
        ->and($base)->toContain('type="text"')
        ->and($base)->toContain('for="field-email"');

    // Error eksplisit menang atas hint.
    $withError = (string) $this->blade('<x-input name="email" label="Email" hint="Pakai email aktif" error="Email wajib diisi." />');

    expect($withError)->toContain('Email wajib diisi.')
        ->and($withError)->toContain('border-danger')
        ->and($withError)->not->toContain('Pakai email aktif');

    // $errors->first() otomatis dari ViewErrorBag.
    View::share('errors', (new ViewErrorBag)->put('default', new MessageBag([
        'email' => ['Format email tidak valid.'],
    ])));

    $fromBag = (string) $this->blade('<x-input name="email" label="Email" />');

    expect($fromBag)->toContain('Format email tidak valid.')
        ->and($fromBag)->toContain('border-danger');
});

test('tidak ada teks menempel langsung setelah </x-slot> (bug Blade 13 #61992)', function () {
    // Bug framework laravel/framework#61992 (ditutup tanpa di-merge): teks
    // non-whitespace tepat setelah tag penutup slot membuat `@endslot` bocor
    // ke output dan slot jadi kosong. Guard ini gagal bila pola itu muncul
    // lagi — tulis selalu multi-baris (newline setelah `</x-slot...>`).
    $bad = [];
    foreach (glob(resource_path('views').'/**/*.blade.php', GLOB_BRACE | GLOB_NOSORT) as $file) {
        $path = str_replace(chr(92), '/', $file);
        if (! str_contains($path, '/views/')) {
            continue;
        }
        // Buang komentar Blade dulu — dokumentasi pola bug tidak dihitung.
        $source = preg_replace('/\{\{--[\s\S]*?--\}\}/', '', (string) file_get_contents($file));
        if (preg_match('/<\/x-slot[^>]*>\S/', $source)) {
            $bad[] = $path;
        }
    }

    expect($bad)->toBe([]);
});

test('halaman non-game tidak membuat item navbar Games menyala (bug /preorder-baru)', function () {
    // Route catch-all /{slug} bernama 'catalog.game' (nama itu dibutuhkan
    // route('catalog.game') untuk link game). Halaman statis & preorder kini punya
    // route bernama sendiri SEBELUM catch-all, jadi routeIs('catalog.game') tidak
    // lagi menyala di /faq, /preorder-baru, dst.
    foreach (['preorder-baru', 'tentang-kami', 'faq', 'cara-belanja', 'tnc', 'kebijakan-privasi'] as $slug) {
        $matched = app('router')->getRoutes()->match(
            Illuminate\Http\Request::create('/'.$slug)
        );

        expect($matched->getName())->not->toBe('catalog.game')
            ->and(str_starts_with((string) $matched->getName(), 'catalog.game'))->toBeFalse();
    }

    // Slug game tetap lewat catch-all 'catalog.game' — link game tetap jalan.
    $game = App\Models\Game::factory()->create(['slug' => 'demo-nav-game']);
    $matched = app('router')->getRoutes()->match(
        Illuminate\Http\Request::create('/demo-nav-game')
    );
    expect($matched->getName())->toBe('catalog.game');
});

test('form auth memakai validasi inline & aturan password sesuai server (fase 1, umpan pemilik 6 Des)', function () {
    // Register: data-validate + aturan no_hp & password & match, label min 10.
    $register = $this->get('/register');
    $register->assertOk();
    $html = $register->getContent();
    expect($html)->toContain('data-validate')
        ->and($html)->toContain('data-validate-phone')
        ->and($html)->toContain('data-validate-password')
        ->and($html)->toContain('data-match="#password"')
        ->and($html)->toContain('Min 10 karakter')
        ->and($html)->not->toContain('Min 8 karakter');

    foreach (['/login', '/forgot-password', route('password.reset', ['token' => 'x'])] as $url) {
        expect($this->get($url)->getContent())->toContain('data-validate');
    }
});

test('form profil & ganti password memakai validasi inline (fase 2, umpan pemilik 6 Des)', function () {
    $user = App\Models\User::factory()->create();
    $html = $this->actingAs($user)->get('/profile/edit')->getContent();

    expect(preg_match_all('/data-validate(?![-a-z])/i', $html))->toBe(2)
        ->and($html)->toContain('id="profile-phone"')
        ->and($html)->toContain('data-validate-phone')
        ->and($html)->toContain('data-validate-password')
        ->and($html)->toContain('data-match="#new-password"')
        ->and($html)->toContain('Min 10 karakter')
        ->and($html)->not->toContain('minlength="8"');
});

test('form admin (user/game/developer/kategori/hero/voucher) memakai validasi inline (fase 3)', function () {
    App\Models\Game::factory()->create();
    $admin = App\Models\User::factory()->superAdmin()->create();
    $voucher = App\Models\Voucher::factory()->create();

    $checks = [
        ['/office/users/create', ['data-validate', 'data-err-class="fv-err"', 'data-validate-phone', 'data-validate-password']],
        ['/office/games', ['data-validate']],
        ['/office/developers', ['data-validate']],
        ['/office/merch-categories', ['data-validate']],
        ['/office/hero-slides', ['data-validate']],
        ['/office/vouchers', ['data-validate']],
    ];

    foreach ($checks as [$url, $needles]) {
        $resp = $this->actingAs($admin)->get($url);
        expect($resp->status())->toBe(200, "status {$url}: {$resp->status()}");
        $html = $resp->getContent();
        foreach ($needles as $needle) {
            // Catatan: toContain Pest variadic — argumen kedua jadi needle kedua,
            // bukan pesan, jadi jangan kasih pesan custom di sini.
            expect($html)->toContain($needle);
        }
    }
});

test('flash error halaman akun jadi kartu, bukan pita ac-note (umpan pemilik 7 Des)', function () {
    session()->flash('error', 'Voucher ini sudah kamu klaim.');
    $html = view('frontend.partials._ac-flash')->render();

    expect($html)->toContain('border-radius:8px')
        ->and($html)->toContain('#9E2B25')
        ->and($html)->not->toContain('ac-note')
        ->and($html)->toContain('Voucher ini sudah kamu klaim.');
});
