<?php

use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\User;
use App\Models\UserVoucher;

test('bonus ulang tahun memberi 5000 koin untuk semua user (PRD 9.2)', function () {
    $this->travelTo(now()); // kunci waktu: tanggal lahir "hari ini" tidak boleh lintas tengah malam

    [$user] = tierUser(['tgl_lahir' => now()->subYears(25)->toDateString()]);

    $this->artisan('user:birthday-bonus')->assertSuccessful();

    expect(Coin::where('user_id', $user->id)->value('balance'))->toBe(5000)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_birthday')->exists())->toBeTrue();
});

test('hanya user berulang tahun hari ini yang dapat', function () {
    $this->travelTo(now()); // kunci waktu: tanggal lahir "hari ini" tidak boleh lintas tengah malam

    [$birthdayToday] = tierUser(['tgl_lahir' => now()->subYears(20)->toDateString()]);
    [$other] = tierUser(['tgl_lahir' => now()->subYears(20)->addMonth()->toDateString()]);

    $this->artisan('user:birthday-bonus')->assertSuccessful();

    expect(Coin::where('user_id', $birthdayToday->id)->value('balance'))->toBe(5000)
        ->and(CoinTransaction::where('user_id', $other->id)->where('type', 'earned_birthday')->exists())->toBeFalse();
});

test('bonus ulang tahun tidak dobel di hari yang sama', function () {
    $this->travelTo(now()); // kunci waktu: tanggal lahir "hari ini" tidak boleh lintas tengah malam

    [$user] = tierUser(['tgl_lahir' => now()->subYears(22)->toDateString()]);

    $this->artisan('user:birthday-bonus');
    $this->artisan('user:birthday-bonus');

    expect(Coin::where('user_id', $user->id)->value('balance'))->toBe(5000)
        ->and(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_birthday')->count())->toBe(1);
});

test('voucher ulang tahun naik nominal per tier; classic tanpa voucher (PRD 50.1)', function () {
    $this->travelTo(now());

    // Classic baseline: kado ultahnya koin saja — tanpa voucher
    [$classic] = tierUser(['tgl_lahir' => now()->subYears(25)->toDateString()]);

    // Silver MVP: voucher 15.000, min belanja 100.000, berlaku 60 hari
    [$silver, $silverCustomer] = tierUser(['tgl_lahir' => now()->subYears(27)->toDateString()]);
    $silverCustomer->update(['tier' => 'silver']);

    $this->artisan('user:birthday-bonus')->assertSuccessful();

    $silverVoucher = UserVoucher::where('user_id', $silver->id)->first();

    expect(UserVoucher::where('user_id', $classic->id)->count())->toBe(0)
        ->and(UserVoucher::where('user_id', $silver->id)->count())->toBe(1)
        ->and($silverVoucher->voucher->nominal)->toBe('15000.00')
        ->and($silverVoucher->voucher->min_belanja)->toBe('100000.00')
        ->and($silverVoucher->voucher->code)->toBe('BDAY-S-'.now()->format('Y').'-'.$silver->id)
        ->and($silverVoucher->expires_at->isAfter(now()->addDays(59)))->toBeTrue();
});

test('platinum dapat voucher ultah lebih besar + voucher terima kasih', function () {
    $this->travelTo(now());

    [$platinum, $platinumCustomer] = tierUser(['tgl_lahir' => now()->subYears(28)->toDateString()]);
    $platinumCustomer->update(['tier' => 'platinum']);

    $this->artisan('user:birthday-bonus')->assertSuccessful();

    $codes = UserVoucher::where('user_id', $platinum->id)->get()->map(fn ($uv) => $uv->voucher->code)->all();

    expect(count($codes))->toBe(2)
        ->and($codes)->toContain('BDAY-P-'.now()->format('Y').'-'.$platinum->id)
        ->and($codes)->toContain('TERIMA-'.now()->format('Y').'-'.$platinum->id);
});

test('voucher tier tidak dobel di hari yang sama dan tidak untuk state non-MVP', function () {
    $this->travelTo(now());

    // Gold tapi state Ex → gate reward: tanpa voucher
    [$ex] = tierUser(['tgl_lahir' => now()->subYears(30)->toDateString()]);
    $ex->customer->update(['tier' => 'gold', 'current_state' => 'Ex']);
    // Gold MVP → voucher
    [$gold, $goldCustomer] = tierUser(['tgl_lahir' => now()->subYears(31)->toDateString()]);
    $goldCustomer->update(['tier' => 'gold']);

    $this->artisan('user:birthday-bonus');
    $this->artisan('user:birthday-bonus');

    expect(UserVoucher::where('user_id', $ex->id)->count())->toBe(0)
        ->and(UserVoucher::where('user_id', $gold->id)->count())->toBe(1);
});
