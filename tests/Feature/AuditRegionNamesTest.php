<?php

use App\Models\IndonesiaRegion;
use App\Models\User;

function regionChainFixture(): void
{
    $prov = IndonesiaRegion::create(['parent_id' => null, 'type' => 'provinsi', 'name' => 'DKI Jakarta']);
    $kota = IndonesiaRegion::create(['parent_id' => $prov->id, 'type' => 'kota', 'name' => 'Kota Jakarta Selatan', 'subtype' => 'kota']);
    $kec = IndonesiaRegion::create(['parent_id' => $kota->id, 'type' => 'kecamatan', 'name' => 'Kebayoran Baru']);
    // Level terbawah kini desa/kelurahan: nama desa di `name`, kode pos di
    // kolom `postal_code` (lihat IndonesiaRegionImporter::desaRows()).
    IndonesiaRegion::create([
        'parent_id' => $kec->id, 'type' => 'desa', 'subtype' => 'kelurahan',
        'name' => 'Gunung', 'postal_code' => '12120',
    ]);
    IndonesiaRegion::create([
        'parent_id' => $kec->id, 'type' => 'desa', 'subtype' => 'kelurahan',
        'name' => 'Melawai', 'postal_code' => '12130',
    ]);
}

test('regions:audit melaporkan nama wilayah lama + kandidat penggantinya', function () {
    regionChainFixture();

    // Nama versi lama: kota gak match daftar baru ("Kota Jakarta Selatan").
    $stale = User::factory()->create([
        'name' => 'User Basi',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'kode_pos' => '12120',
    ]);

    // Catatan: expectsOutputToContain() memakai satu ekspektasi per write() —
    // makanya baris masalah & baris kandidat ditulis terpisah oleh command.
    $this->artisan('regions:audit', ['--user' => $stale->email])
        ->expectsOutputToContain('1 masalah ditemukan:')
        ->expectsOutputToContain('kota: "Jakarta Selatan"')
        ->expectsOutputToContain('kandidat: Kota Jakarta Selatan')
        ->assertSuccessful();
});

test('regions:audit user sehat & kode pos salah keduanya tertangani', function () {
    regionChainFixture();

    $ok = User::factory()->create([
        'provinsi' => 'DKI Jakarta',
        'provinsi_id' => IndonesiaRegion::type('provinsi')->where('name', 'DKI Jakarta')->value('id'),
        'kota' => 'Kota Jakarta Selatan',
        'kota_id' => IndonesiaRegion::type('kota')->where('name', 'Kota Jakarta Selatan')->value('id'),
        'kecamatan' => 'Kebayoran Baru',
        'kecamatan_id' => IndonesiaRegion::type('kecamatan')->where('name', 'Kebayoran Baru')->value('id'),
        'kode_pos' => '12120',
    ]);

    $this->artisan('regions:audit', ['--user' => $ok->email])
        ->expectsOutputToContain('Semua alamat user cocok')
        ->assertSuccessful();

    // Kode pos tidak ada di bawah kecamatan tsb.
    $wrongPos = User::factory()->create([
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Kota Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'kode_pos' => '99999',
    ]);

    $this->artisan('regions:audit', ['--user' => $wrongPos->email])
        ->expectsOutputToContain('kode_pos: "99999"')
        ->assertSuccessful();
});
