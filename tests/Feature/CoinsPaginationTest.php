<?php

use App\Models\CoinTransaction;
use App\Models\User;

test('riwayat koin dipaginasi 30 per halaman, bukan memuat semua transaksi', function () {
    $user = User::factory()->create();

    // Buat 35 transaksi (lebih dari satu halaman).
    for ($i = 1; $i <= 35; $i++) {
        CoinTransaction::factory()->for($user)->create(['balance_after' => $i]);
    }

    $html = $this->actingAs($user)->get('/profile/koin')->getContent();

    expect(substr_count($html, '<tr data-coin-row'))->toBe(30) // satu halaman penuh
        ->and($html)->toContain('rel="next"'); // pager katalog tampil
});

test('halaman kedua riwayat koin tetap memuat transaksi berikutnya', function () {
    $user = User::factory()->create();

    for ($i = 1; $i <= 35; $i++) {
        CoinTransaction::factory()->for($user)->create(['balance_after' => $i]);
    }

    $html = $this->actingAs($user)->get('/profile/koin?page=2')->getContent();

    expect(substr_count($html, '<tr data-coin-row'))->toBe(5);
});
