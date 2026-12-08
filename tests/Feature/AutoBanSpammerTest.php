<?php

use App\Models\Spammer;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/*
| Auto-ban gagal daftar (PRD 10.8) hanya dipicu error identitas: email / no_hp
| yang formatnya rusak pada identitas yang belum terdaftar. Kesalahan form manusia
| dan identitas milik akun lama tidak boleh berujung ban permanen.
*/

test('3x gagal daftar dengan format no hp rusak otomatis jadi spammer', function () {
    $payload = registerPayload([
        'email' => 'bandel@example.com',
        'no_hp' => '12345',
    ]);

    foreach (range(1, 3) as $i) {
        $this->post('/register', $payload)->assertSessionHasErrors('no_hp');
    }

    $spammer = Spammer::where('email', 'bandel@example.com')->firstOrFail();

    expect($spammer->reason)->toBe('auto_ban')
        ->and($spammer->status)->toBe(Spammer::STATUS_BLOCKED)
        ->and($spammer->no_hp)->toBe(normalize_phone('12345'))
        ->and(User::where('email', 'bandel@example.com')->exists())->toBeFalse();
});

test('pemilik akun yang mencoba daftar ulang tidak dibanned', function () {
    User::factory()->create(['email' => 'lupa@example.com', 'no_hp' => '6281234567890']);

    $payload = registerPayload([
        'email' => 'lupa@example.com',
        'no_hp' => '081234567890',
    ]);

    foreach (range(1, 3) as $i) {
        $this->post('/register', $payload)->assertSessionHasErrors('email');
    }

    expect(Spammer::where('email', 'lupa@example.com')->exists())->toBeFalse();
});

test('kesalahan form seperti konfirmasi password dan T&C tidak memicu ban', function () {
    $payload = registerPayload([
        'email' => 'newbie@example.com',
        'no_hp' => '081298765432',
        'password_confirmation' => 'beda-password',
        'agree_tnc' => null,
    ]);

    foreach (range(1, 3) as $i) {
        $this->post('/register', $payload)->assertSessionHasErrors(['password', 'agree_tnc']);
    }

    expect(Spammer::where('email', 'newbie@example.com')->exists())->toBeFalse();
});

test('registrasi yang lolos validasi mereset hitungan gagal identitas', function () {
    $phoneKey = 'register_fail:'.sha1(normalize_phone('081234000111'));
    $emailKey = 'register_fail:'.sha1('reset@example.com');

    Cache::put($phoneKey, 2, now()->addDays(7));
    Cache::put($emailKey, 2, now()->addDays(7));

    // Kapitalisasi berbeda: hitungan email harus tetap satu (lowercase + trim).
    $this->post('/register', registerPayload([
        'email' => ' RESET@Example.com ',
        'no_hp' => '081234000111',
    ]))->assertRedirect(route('verification.notice'));

    // Email disimpan huruf kecil (normalisasi RegisterRequest) — satu identitas.
    expect(User::where('email', 'reset@example.com')->exists())->toBeTrue()
        ->and(Cache::get($emailKey))->toBeNull()
        ->and(Cache::get($phoneKey))->toBeNull();
});

test('kapitalisasi email berbeda tetap satu counter', function () {
    $first = registerPayload(['email' => 'Budi@@x.com', 'no_hp' => '081234000222']);
    $second = registerPayload(['email' => 'budi@@x.com', 'no_hp' => '081234000222']);

    $this->post('/register', $first)->assertSessionHasErrors('email');
    $this->post('/register', $first)->assertSessionHasErrors('email');
    expect(Spammer::where('email', 'budi@@x.com')->exists())->toBeFalse();

    $this->post('/register', $second)->assertSessionHasErrors('email');

    expect(Spammer::where('email', 'budi@@x.com')->exists())->toBeTrue();
});
