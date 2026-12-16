<?php

use App\Models\Customer;
use App\Models\IndonesiaRegion;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

function writeCustomerCsv(string $path, array $rows): string
{
    $fh = fopen($path, 'wb');
    fwrite($fh, "\xEF\xBB\xBF");
    // Header = export WooCommerce Customers terbaru (14 Des 2026): tanpa
    // "Wilayah"/"Nomor Telepon Penagihan" — provinsi di-resolve dari region.
    fputcsv($fh, ['Nama', 'Mendaftar', 'Email', 'Total Pengeluaran', 'Kota', 'Kode Pos', 'Nomor Telepon Pengiriman']);
    foreach ($rows as $row) {
        fputcsv($fh, $row);
    }
    fclose($fh);

    return $path;
}

afterEach(function () {
    foreach (glob(sys_get_temp_dir().'/users-import-*.csv') ?: [] as $f) {
        @unlink($f);
    }
});

test('users:import membuat user arsip terverifikasi + customer snapshot + region Kemendagri', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    $path = writeCustomerCsv(sys_get_temp_dir().'/users-import-a.csv', [
        // "Wonogiri" = Kabupaten Wonogiri (prefix resmi ditambahkan resolver).
        ['Abygail Jordyn', '2026-01-19 16:19:15', 'abygail@example.com', '590000', 'Wonogiri', '57612', '0812-3456-789'],
    ]);

    $this->artisan('users:import', ['file' => $path])->assertSuccessful();

    $user = User::where('email', 'abygail@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->no_hp)->toBe('628123456789')
        ->and($user->kota)->toBe('Kabupaten Wonogiri')
        ->and($user->provinsi)->toBe('Jawa Tengah')
        ->and($user->kota_id)->toBe(IndonesiaRegion::where('type', 'kota')->where('name', 'Kabupaten Wonogiri')->value('id'))
        ->and($user->is_migrated)->toBeTrue()
        ->and($user->role)->toBe(User::ROLE_CUSTOMER)
        // Hash acak tak terpakai (PRD 48.4) — bukan password dari CSV.
        ->and($user->password)->not->toBe('')
        ->and(Customer::where('user_id', $user->id)->where('current_state', 'customer')->where('total_belanja', 590000.0)->exists())->toBeTrue();
});

test('users:import idempoten — password user lama & verifikasinya tidak disentuh', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    $path = writeCustomerCsv(sys_get_temp_dir().'/users-import-b.csv', [
        // "Bogor Timur" = kecamatan di Kota Bogor → naik ke kota induk.
        ['Agnes Silvana', '2026-01-19 16:19:58', 'agnes@example.com', '195000', 'Bogor Timur', '16111', '0813-111-222'],
    ]);
    $this->artisan('users:import', ['file' => $path])->assertSuccessful();

    $hash = User::where('email', 'agnes@example.com')->value('password');

    // User mendaftar lagi sendiri di staging dengan password sendiri — lalu arsip diimport ulang.
    $user = User::where('email', 'agnes@example.com')->first();
    $manualAt = now();
    $user->forceFill(['password' => Hash::make('Password-Baru#1'), 'email_verified_at' => $manualAt])->save();

    $this->artisan('users:import', ['file' => $path])->assertSuccessful();

    $user->refresh();

    expect($user->password)->not->toBe($hash)
        ->and(Hash::check('Password-Baru#1', $user->password))->toBeTrue()
        // Verifikasi manual tetap — import tidak meng-unverify / menggeser tanggal.
        ->and($user->email_verified_at->format('Y-m-d H:i:s'))->toBe($manualAt->format('Y-m-d H:i:s'))
        // Telepon kosong di CSV tidak menghapus telepon yang sudah ada di DB.
        ->and($user->no_hp)->not->toBeNull()
        ->and($user->kota)->toBe('Kota Bogor')
        ->and($user->provinsi)->toBe('Jawa Barat');
});

test('users:import mengisi telepon dari CSV bila ada — baris tanpa telepon tetap dibuat', function () {
    $this->seed(IndonesiaRegionsSeeder::class);

    $path = writeCustomerCsv(sys_get_temp_dir().'/users-import-d.csv', [
        ['Tanpa Telepon', '2026-03-01 09:00:00', 'tanpa-hp@example.com', '100000', 'Bandung', '40111', ''],
    ]);

    $this->artisan('users:import', ['file' => $path])->assertSuccessful();

    $user = User::where('email', 'tanpa-hp@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->no_hp)->toBeNull()
        // "Mendaftar" terisi = terverifikasi di toko lama.
        ->and($user->email_verified_at)->not->toBeNull();
});

test('users:import baris tanpa email dilewati — dry-run tidak menulis', function () {
    $path = writeCustomerCsv(sys_get_temp_dir().'/users-import-c.csv', [
        ['Tanpa Email', '2026-02-01 10:00:00', '', '100000', 'Bandung', '40111', ''],
        ['Sah Satu', '2026-02-01 11:00:00', 'sah@example.com', '250000', 'Semarang', '50111', '0812-999-888'],
    ]);

    $this->artisan('users:import', ['file' => $path, '--dry-run' => true])->assertSuccessful();

    expect(User::where('email', 'sah@example.com')->exists())->toBeFalse()
        ->and(User::count())->toBe(0);

    $this->artisan('users:import', ['file' => $path])->assertSuccessful();

    expect(User::where('email', 'sah@example.com')->exists())->toBeTrue()
        ->and(User::count())->toBe(1);
});

test('impor customer via UI admin: pilih berkas CSV → user & customer terbentuk', function () {
    $this->seed(IndonesiaRegionsSeeder::class);
    $admin = User::factory()->admin()->create();

    $csv = writeCustomerCsv(sys_get_temp_dir().'/users-import-ui.csv', [
        ['Pembeli UI', '2026-01-05 00:00:00', 'ui-import@example.com', '150.000', 'Yogyakarta', '55111', '081234567890'],
    ]);
    $upload = new \Illuminate\Http\Testing\File('customers.csv', fopen($csv, 'rb'));

    $this->actingAs($admin)->post(route('office.users.import'), ['file' => $upload])
        ->assertRedirect(route('office.users.index'))
        ->assertSessionHas('status');

    $user = User::where('email', 'ui-import@example.com')->firstOrFail();
    expect($user->is_migrated)->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('password', $user->password))->toBeFalse() // hash acak, bukan password default
        ->and($user->customer()->first()->current_state)->toBe('customer');
});

test('impor customer via UI menolak berkas yang bukan CSV', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('office.users.import'), [
        'file' => \Illuminate\Http\Testing\File::fake()->createWithContent('palsu.exe', 'MZ...'),
    ])->assertSessionHasErrors('file');
});

test('impor customer via UI ditolak untuk non-admin', function () {
    $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);

    $this->actingAs($customer)->post(route('office.users.import'), [
        'file' => \Illuminate\Http\Testing\File::fake()->createWithContent('c.csv', "Nama,Email\nA,a@b.co\n"),
    ])->assertForbidden();
});
