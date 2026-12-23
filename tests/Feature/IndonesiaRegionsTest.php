<?php

use App\Models\IndonesiaRegion;
use App\Models\User;
use Database\Seeders\IndonesiaRegionsSeeder;

test('api regions memberi data berantai sesuai parent', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    $provinces = $this->getJson('/api/regions/provinces')->assertOk()->json();
    expect(count($provinces))->toBe(38);

    $jakarta = collect($provinces)->firstWhere('nama', 'DKI Jakarta');
    expect($jakarta)->not->toBeNull();

    $regencies = $this->getJson('/api/regions/regencies/'.$jakarta['id'])->assertOk()->json();
    $namaKota = collect($regencies)->pluck('nama');
    expect($namaKota)->toContain('Kota Jakarta Pusat')
        ->and(collect($regencies)->every(fn ($r) => in_array($r['tipe'], ['kota', 'kabupaten'], true)))->toBeTrue();

    $jakpus = collect($regencies)->firstWhere('nama', 'Kota Jakarta Pusat');
    $districts = $this->getJson('/api/regions/districts/'.$jakpus['id'])->assertOk()->json();
    expect(collect($districts)->pluck('nama'))->toContain('Menteng');

    $menteng = collect($districts)->firstWhere('nama', 'Menteng');
    $villages = $this->getJson('/api/regions/villages/'.$menteng['id'])->assertOk()->json();
    expect(collect($villages)->pluck('kode'))->toContain('10310')
        ->and(collect($villages)->every(fn ($v) => filled($v['desa']) && filled($v['kode'])))->toBeTrue();

    // Satu kode pos dipakai banyak desa: dulu endpoint membuang duplikatnya
    // (`unique('name')`) sehingga 7 desa Bakongan menyusut jadi 1 baris zip.
    $bakongan = IndonesiaRegion::type('kecamatan')->where('code', '110101')->firstOrFail();
    $desaBakongan = collect($this->getJson('/api/regions/villages/'.$bakongan->id)->assertOk()->json());
    expect($desaBakongan)->not->toBeEmpty()
        ->and($desaBakongan->pluck('desa'))->toContain('Keude Bakongan')
        ->and($desaBakongan->pluck('kode')->unique()->all())->toBe(['23773'])
        // `label` inilah yang tampil di dropdown: nama desa + kode posnya.
        ->and($desaBakongan->firstWhere('desa', 'Keude Bakongan')['label'])->toBe('Keude Bakongan — 23773');

    // Nama desa kini tersimpan di `name`, bukan kode pos yang menimpanya.
    $keude = IndonesiaRegion::type('desa')->where('code', '1101012001')->firstOrFail();
    expect($keude->name)->toBe('Keude Bakongan')
        ->and($keude->postal_code)->toBe('23773')
        ->and($keude->subtype)->toBe('desa');
});

test('register dengan data dropdown menyimpan id dan nama alamat', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    $prov = IndonesiaRegion::type('provinsi')->where('name', 'DKI Jakarta')->firstOrFail();
    $kota = IndonesiaRegion::type('kota')->where('name', 'Kota Jakarta Pusat')->firstOrFail();
    $kec = IndonesiaRegion::type('kecamatan')->where('name', 'Menteng')->firstOrFail();

    $this->post('/register', registerPayload([
        'email' => 'dropdown@example.com',
        'no_hp' => '081234567041',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Kota Jakarta Pusat',
        'kecamatan' => 'Menteng',
        'kode_pos' => '10310',
        'provinsi_id' => $prov->id,
        'kota_id' => $kota->id,
        'kecamatan_id' => $kec->id,
    ]))->assertRedirect();

    $user = User::where('email', 'dropdown@example.com')->firstOrFail();

    expect($user->provinsi)->toBe('DKI Jakarta')
        ->and($user->kota)->toBe('Kota Jakarta Pusat')
        ->and($user->kecamatan)->toBe('Menteng')
        ->and($user->provinsi_id)->toBe($prov->id)
        ->and($user->kota_id)->toBe($kota->id)
        ->and($user->kecamatan_id)->toBe($kec->id);
});

test('rantai alamat tidak valid ditolak saat register dan edit profil', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    $jakarta = IndonesiaRegion::type('provinsi')->where('name', 'DKI Jakarta')->firstOrFail();
    $medan = IndonesiaRegion::type('kota')->where('name', 'Kota Medan')->firstOrFail();

    $this->post('/register', registerPayload([
        'email' => 'ranti-salah@example.com',
        'no_hp' => '081234567042',
        'provinsi_id' => $jakarta->id,
        'kota_id' => $medan->id,
    ]))->assertSessionHasErrors('kota_id');

    // Edit profil: kota tidak sesuai provinsi → ditolak
    $user = User::factory()->create();
    $this->actingAs($user)->put('/profile/edit', [
        'name' => 'Ranti Salah',
        'email' => $user->email,
        'no_hp' => $user->no_hp,
        'provinsi' => 'Sumatera Utara',
        'kota' => 'Kota Medan',
        'kecamatan' => 'Medan Kota',
        'alamat' => 'Jl. Anggrek No. 1, Jakarta',
        'kode_pos' => '20111',
        'provinsi_id' => $jakarta->id,
        'kota_id' => $medan->id,
    ])->assertSessionHasErrors('kota_id');
});

test('edit profil dengan rantai valid memperbarui id dan nama alamat', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    $prov = IndonesiaRegion::type('provinsi')->where('name', 'Sumatera Utara')->firstOrFail();
    $kota = IndonesiaRegion::type('kota')->where('name', 'Kota Medan')->firstOrFail();
    $kec = IndonesiaRegion::type('kecamatan')->where('name', 'Medan Kota')->firstOrFail();

    $user = User::factory()->create();
    $this->actingAs($user)->put('/profile/edit', [
        'name' => 'Profil Baru',
        'email' => $user->email,
        'no_hp' => $user->no_hp,
        'provinsi' => 'Sumatera Utara',
        'kota' => 'Kota Medan',
        'kecamatan' => 'Medan Kota',
        'alamat' => 'Jl. Baru No. 1, Jakarta',
        'kode_pos' => '20111',
        'provinsi_id' => $prov->id,
        'kota_id' => $kota->id,
        'kecamatan_id' => $kec->id,
    ])->assertRedirect();

    $user->refresh();

    expect($user->provinsi)->toBe('Sumatera Utara')
        ->and($user->kota)->toBe('Kota Medan')
        ->and($user->kecamatan)->toBe('Medan Kota')
        ->and($user->provinsi_id)->toBe($prov->id)
        ->and($user->kota_id)->toBe($kota->id)
        ->and($user->kecamatan_id)->toBe($kec->id)
        ->and($user->kode_pos)->toBe('20111');
});

test('data wilayah lengkap: 38 provinsi, lebih dari 500 kota, lebih dari 5000 kecamatan', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    expect(IndonesiaRegion::type('provinsi')->count())->toBe(38)
        ->and(IndonesiaRegion::type('kota')->count())->toBeGreaterThan(500)
        ->and(IndonesiaRegion::type('kecamatan')->count())->toBeGreaterThan(5000)
        ->and(IndonesiaRegion::type('desa')->count())->toBeGreaterThan(80000)
        // Kelurahan tetap dikenali dari `subtype`, tidak dilebur jadi desa biasa.
        ->and(IndonesiaRegion::type('desa')->where('subtype', IndonesiaRegion::SUBTYPE_KELURAHAN)->count())->toBeGreaterThan(8000)
        ->and(IndonesiaRegion::type('desa')->whereNull('postal_code')->count())->toBe(0);
});

test('chain check data lengkap menolak kota Jakarta dengan kecamatan Medan', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    $jakarta = IndonesiaRegion::type('provinsi')->where('name', 'DKI Jakarta')->firstOrFail();
    $jakpus = IndonesiaRegion::type('kota')->where('name', 'Kota Jakarta Pusat')->firstOrFail();
    $medanKota = IndonesiaRegion::type('kecamatan')->where('name', 'Medan Kota')->firstOrFail();

    expect(IndonesiaRegion::chainErrors($jakarta->id, $jakpus->id, $medanKota->id))
        ->toHaveKey('kecamatan_id');

    $this->post('/register', registerPayload([
        'email' => 'rantai-berantai@example.com',
        'no_hp' => '081234567043',
        'provinsi_id' => $jakarta->id,
        'kota_id' => $jakpus->id,
        'kecamatan_id' => $medanKota->id,
    ]))->assertSessionHasErrors('kecamatan_id');
});
