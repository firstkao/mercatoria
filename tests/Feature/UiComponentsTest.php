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

        expect($html)->toContain('rounded-md')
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

test('card merender header, body, footer sesuai slot dan padding', function () {
    // Slot bernama harus ditulis sesudah konten default (konstrain Blade yang
    // didokumentasikan di komponen). Urutan render tetap header -> body -> footer.
    $html = (string) $this->blade(
        '<x-card padding="lg">Isi Kartu<x-slot name="header">Judul Kartu</x-slot><x-slot name="footer">Kaki Kartu</x-slot></x-card>'
    );

    expect($html)->toContain('Judul Kartu')
        ->and($html)->toContain('Isi Kartu')
        ->and($html)->toContain('Kaki Kartu')
        ->and($html)->toContain('p-8')
        ->and($html)->toContain('border-rule')
        ->and($html)->not->toContain('@endslot')
        ->and(strpos($html, 'Judul Kartu'))->toBeLessThan(strpos($html, 'Isi Kartu'));

    $plain = (string) $this->blade('<x-card>Hanya Isi</x-card>');

    expect($plain)->toContain('Hanya Isi')
        ->and($plain)->toContain('p-5')
        ->and($plain)->not->toContain('border-b')
        ->and($plain)->not->toContain('border-t');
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

test('alert merender 4 variant dan tombol tutup saat dismissible', function () {
    $variants = [
        'error' => 'bg-red-50',
        'warning' => 'bg-amber-50',
        'info' => 'bg-sky-50',
        'success' => 'bg-emerald-50',
    ];

    foreach ($variants as $variant => $class) {
        $html = (string) $this->blade('<x-alert variant="'.$variant.'">Pesan '.$variant.'</x-alert>');

        expect($html)->toContain($class)
            ->and($html)->toContain('Pesan '.$variant)
            ->and($html)->toContain('role="alert"');
    }

    $plain = (string) $this->blade('<x-alert>Tanpa tombol</x-alert>');
    expect($plain)->toContain('Tanpa tombol')
        ->and($plain)->not->toContain('aria-label="Tutup"');

    $dismissible = (string) $this->blade('<x-alert dismissible>Bisa ditutup</x-alert>');
    expect($dismissible)->toContain('Bisa ditutup')
        ->and($dismissible)->toContain('aria-label="Tutup"');
});
