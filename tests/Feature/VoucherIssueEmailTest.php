<?php

use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Support\Str;

use function Pest\Laravel\actingAs;

/**
 * Umpan pemilik 5 Des: terbitkan voucher ke pelanggan tertentu lewat EMAIL
 * (bukan ID angka), bisa lebih dari satu; email tak terdaftar dilewati.
 */

function voucherForIssueTest(): Voucher
{
    return Voucher::create([
        'code' => 'TES-'.Str::upper(Str::random(6)),
        'name' => 'Voucher Uji',
        'type' => 'fixed',
        'nominal' => 20000,
        'min_belanja' => 0,
        'valid_days' => 30,
        'is_public' => false,
        'is_active' => true,
    ]);
}

test('issue voucher via email ke 2 pelanggan sekaligus', function () {
    $admin = User::factory()->admin()->create();
    $voucher = voucherForIssueTest();
    $a = User::factory()->create(['email' => 'satu@contoh.id']);
    $b = User::factory()->create(['email' => 'dua@contoh.id']);

    actingAs($admin)
        ->post(route('office.vouchers.issue', $voucher), [
            'email' => 'Satu@Contoh.id , dua@contoh.id',
        ])
        ->assertRedirect()
        ->assertSessionHas('status', function ($msg) {
            return str_contains($msg, '2 pelanggan') && str_contains($msg, 'satu@contoh.id') && str_contains($msg, 'dua@contoh.id');
        });

    expect(UserVoucher::where('voucher_id', $voucher->id)->count())->toBe(2)
        ->and(UserVoucher::where('user_id', $a->id)->exists())->toBeTrue()
        ->and(UserVoucher::where('user_id', $b->id)->exists())->toBeTrue()
        // Masa berlaku dari valid_days template.
        ->and(UserVoucher::first()->expires_at)->not->toBeNull();
});

test('email tidak terdaftar dilewati dan dilaporkan, tidak ada voucher terbuang', function () {
    $admin = User::factory()->admin()->create();
    $voucher = voucherForIssueTest();
    $a = User::factory()->create(['email' => 'ada@contoh.id']);

    actingAs($admin)
        ->post(route('office.vouchers.issue', $voucher), [
            'email' => 'ada@contoh.id, hantu@contoh.id',
        ])
        ->assertRedirect()
        ->assertSessionHas('status', function ($msg) {
            return str_contains($msg, '1 pelanggan') && str_contains($msg, 'Email tidak ditemukan: hantu@contoh.id');
        });

    expect(UserVoucher::where('voucher_id', $voucher->id)->count())->toBe(1)
        ->and(UserVoucher::where('user_id', $a->id)->exists())->toBeTrue();
});

test('email kosong/tak dikenal semua = tidak ada penerbitan', function () {
    $admin = User::factory()->admin()->create();
    $voucher = voucherForIssueTest();

    actingAs($admin)
        ->post(route('office.vouchers.issue', $voucher), [
            'email' => 'gakada@contoh.id',
        ])
        ->assertRedirect()
        ->assertSessionHas('status', function ($msg) {
            return str_contains($msg, 'Tidak ada pelanggan yang diterbitkan voucher.');
        });

    expect(UserVoucher::where('voucher_id', $voucher->id)->count())->toBe(0);
});

test('picker penerima: lookup user via nama/email (umpan pemilik 5 Des)', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create(['name' => 'Budi Setiawan', 'email' => 'budi@contoh.id']);

    $res = actingAs($admin)->get(route('office.vouchers.recipients', ['q' => 'budi']))
        ->assertOk()
        ->json();

    expect(collect($res['users'])->pluck('email')->all())->toBe(['budi@contoh.id']);

    // Query pendek tidak memproses apa-apa.
    actingAs($admin)->get(route('office.vouchers.recipients', ['q' => 'b']))->assertOk();
});

test('buat voucher + pilih penerima langsung di form buat (umpan pemilik 5 Des)', function () {
    $admin = User::factory()->admin()->create();
    $budi = User::factory()->create(['email' => 'budi-langsung@contoh.id']);

    actingAs($admin)->post('/office/vouchers', [
        'code' => 'LANGSUNG-1',
        'nominal' => 10000,
        'valid_until' => '2027-03-31',
        'distribusi' => 'pelanggan',
        'email' => 'budi-langsung@contoh.id',
    ])->assertRedirect()->assertSessionHas('status', function ($msg) {
        return str_contains($msg, 'Voucher template dibuat.')
            && str_contains($msg, 'budi-langsung@contoh.id');
    });

    $voucher = Voucher::where('code', 'LANGSUNG-1')->firstOrFail();

    expect($voucher->userVouchers()->count())->toBe(1)
        ->and($voucher->is_public)->toBeFalse()
        ->and($voucher->userVouchers()->first()->user_id)->toBe($budi->id)
        // Kalender: berakhir = batas pakai (endOfDay tanggal berakhir).
        ->and($voucher->userVouchers()->first()->expires_at->format('Y-m-d H:i'))->toBe('2027-03-31 23:59');
});

test('distribusi publik = rak klaim tanpa issue; tanpa distribusi dianggap pelanggan', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)->post('/office/vouchers', [
        'code' => 'PUBLIK-1',
        'nominal' => 5000,
        'distribusi' => 'publik',
    ])->assertRedirect();

    expect(Voucher::where('code', 'PUBLIK-1')->first()->is_public)->toBeTrue()
        ->and(Voucher::where('code', 'PUBLIK-1')->first()->userVouchers()->count())->toBe(0);

    // Tanpa distribusi (POST lama) → default pelanggan → wajib ada penerima.
    actingAs($admin)->post('/office/vouchers', [
        'code' => 'TANPA-DISTRIBUSI',
        'nominal' => 5000,
    ])->assertSessionHasErrors('email');

    expect(Voucher::where('code', 'TANPA-DISTRIBUSI')->exists())->toBeFalse();
});

test('distribusi pelanggan tanpa penerima ditolak dengan pesan jelas', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)->post('/office/vouchers', [
        'code' => 'KOSONG-1',
        'nominal' => 5000,
        'distribusi' => 'pelanggan',
    ])->assertSessionHasErrors('email');

    expect(Voucher::where('code', 'KOSONG-1')->exists())->toBeFalse();
});

test('voucher belum boleh dipakai sebelum tanggal mulai (kalender)', function () {
    $user = User::factory()->create();
    $voucher = Voucher::factory()->create([
        'is_active' => true,
        'valid_from' => now()->addDay()->toDateString(),
    ]);
    $uv = UserVoucher::factory()->create([
        'user_id' => $user->id,
        'voucher_id' => $voucher->id,
        'status' => 'active',
    ]);

    expect($uv->fresh()->isUsable())->toBeFalse();

    $voucher->update(['valid_from' => now()->subDay()->toDateString()]);

    expect($uv->fresh()->isUsable())->toBeTrue();
});
