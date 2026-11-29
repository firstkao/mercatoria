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
