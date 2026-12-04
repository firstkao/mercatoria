<?php

use App\Models\User;

/**
 * Security audit run-1 — fix temuan CONFIRMED HIGH:
 * admin.blade.js.innerHTML.unescaped-user-name
 *
 * Nama pelanggan bebas-text (termasuk markup HTML) tidak boleh tereknatesi
 * ke string HTML yang di-assign ke innerHTML di admin. Fix: escHtml() di
 * kedua sink (user picker inject-order + top-search admin) dan
 * JSON_HEX_* pada embed $userList.
 */
test('inject-order: embed user list memakai JSON_HEX flags + sink memakai escHtml', function () {
    $admin = User::factory()->admin()->create();
    $victim = User::factory()->create([
        'name' => '<img src=x onerror=alert(1)>',
    ]);

    $html = $this->actingAs($admin)->get('/office/orders/inject')->getContent();

    // JSON embed di-hex-encode sehingga payload <img ...> tidak utuh di sumber JS:
    // '<' muncul sebagai \u003C, bukan markup mentah yang menembus konteks <script>.
    expect($html)->toContain('escHtml')
        ->and($html)->toContain('\\u003Cimg');
});

test('top-search admin renderer mengonsumsi title/url ter-escape, bukan name mentah', function () {
    $admin = User::factory()->admin()->create();

    $html = $this->actingAs($admin)->get('/office')->getContent();

    // escHtml didefinisikan dan dipakai di ketiga section hasil search.
    expect($html)->toContain('function escHtml(')
        ->and($html)->toContain("escHtml(x.title || '')")
        ->and($html)->toContain("escHtml(x.url)");

    // Pola lama yang rentan (konkatenasi nama mentah) sudah tidak ada.
    expect($html)->not->toContain("(x.name || x.email || '')");
});

test('office.search tetap mengembalikan title mentah (escape di sisi konsumen)', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => 'Nyar Uri <b>tebal</b>', 'email' => 'nyar@contoh.test']);

    $response = $this->actingAs($admin)->getJson('/office/search?q=nyar')->getContent();

    expect($response)->toContain('Nyar Uri');
});
