<?php

use App\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;

/*
| role bukan atribut fillable (app/Models/User.php $fillable). Semua penulisan role
| harus eksplisit lewat forceFill, dan input user tidak boleh bisa menaikkannya.
*/

test('admin biasa tidak bisa mengirim role super_admin untuk user lain', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create(['role' => 'customer']);

    $this->actingAs($admin)->put("/office/users/{$target->id}", [
        'name' => $target->name,
        'email' => $target->email,
        'role' => 'super_admin',
    ])->assertForbidden();

    expect($target->fresh()->role)->toBe('customer');
});

test('register mengabaikan role yang dikirim dari form', function () {
    $this->post('/register', registerPayload([
        'email' => 'naik-pangkat@example.com',
        'role' => 'super_admin',
    ]))->assertRedirect(route('verification.notice'));

    expect(User::where('email', 'naik-pangkat@example.com')->firstOrFail()->role)->toBe('crush');
});

test('edit profil mengabaikan role yang dikirim dari form', function () {
    $user = User::factory()->create(['role' => 'customer']);

    $this->actingAs($user)->put('/profile/edit', [
        'name' => 'Nama Baru',
        'email' => $user->email,
        'no_hp' => '081234567890',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Melati No. 10',
        'kode_pos' => '12120',
        'role' => 'super_admin',
    ])->assertRedirect();

    expect($user->fresh()->role)->toBe('customer')
        ->and($user->fresh()->name)->toBe('Nama Baru');
});

test('admin create menolak role di luar customer', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post('/office/users', [
        'name' => 'Siti Aminah',
        'email' => 'siti-baru@example.com',
        'password' => 'password123',
        'role' => 'admin',
        'tgl_lahir' => '1995-05-05',
        'no_hp' => '081298765432',
        'provinsi' => 'DKI Jakarta',
        'kota' => 'Jakarta Selatan',
        'kecamatan' => 'Kebayoran Baru',
        'alamat' => 'Jl. Melati No. 10',
        'kode_pos' => '12120',
    ])->assertSessionHasErrors('role');

    expect(User::where('email', 'siti-baru@example.com')->exists())->toBeFalse();
});

test('mass-assign role lewat model ditolak, forceFill tetap boleh', function () {
    expect(fn () => User::create([
        'name' => 'Penyusup',
        'email' => 'penyusup@example.com',
        'password' => 'password123',
        'role' => 'super_admin',
    ]))->toThrow(MassAssignmentException::class);

    expect(User::where('email', 'penyusup@example.com')->exists())->toBeFalse();

    $user = User::factory()->create();
    $user->forceFill(['role' => User::ROLE_ADMIN])->save();

    expect($user->fresh()->role)->toBe('admin');
});
