<?php

use App\Models\Page;
use App\Models\User;

test('clean html profil default mempertahankan heading blockquote dan marker faq-q', function () {
    $out = clean_html('<h2>Struktur</h2><blockquote>catatan penting</blockquote><p>isi</p><h4 class="faq-q">Berapa ongkir?</h4><p>Gratis.</p>');

    expect($out)->toContain('<h2>Struktur</h2>')
        ->and($out)->toContain('<blockquote>catatan penting</blockquote>')
        ->and($out)->toContain('h4 class="faq-q"')
        ->and($out)->toContain('<p>Gratis.</p>');
});

test('faq_to_details mengubah pasangan faq-q menjadi accordion details', function () {
    $html = '<p>pengantar</p><h4 class="faq-q">Berapa ongkirnya?</h4><p>Gratis.</p><p>Untuk sementara.</p><h4 class="faq-q">Bisa COD?</h4><p>Belum.</p><p>penutup</p>';

    $out = faq_to_details($html);

    expect($out)->toContain('pengantar')
        ->and($out)->toContain('<details class="faq-item">')
        ->and($out)->toContain('<summary>Berapa ongkirnya?</summary>')
        ->and($out)->toContain('<div class="faq-a"><p>Gratis.</p><p>Untuk sementara.</p></div>')
        ->and($out)->toContain('<summary>Bisa COD?</summary>')
        ->and($out)->toContain('<p>penutup</p>')
        ->and($out)->not->toContain('faq-q');
});

test('faq_to_details loloskan konten tanpa blok q&a tanpa mengubah apa pun', function () {
    $html = '<h2>Ikhtisar</h2><p>tanpa accordion</p>';

    expect(faq_to_details($html))->toBe($html)
        ->and(faq_to_details(null))->toBe('');
});

test('halaman publik merender blok q&a sebagai accordion', function () {
    $page = Page::create([
        'title' => 'FAQ',
        'slug' => 'faq',
        'content' => '<p>pengantar</p><h4 class="faq-q">Berapa lama pre-order dibuka?</h4><p>Sebulan.</p>',
        'meta_description' => 'FAQ Mercatoria',
        'status' => 'publish',
    ]);

    $html = $this->get('/faq')->getContent();

    expect($html)->toContain('<details class="faq-item">')
        ->and($html)->toContain('<summary>Berapa lama pre-order dibuka?</summary>')
        ->and($html)->toContain('faq-a');
});
