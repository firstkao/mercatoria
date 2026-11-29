<?php

use App\Models\CoinTransaction;
use App\Models\ShareClick;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

function setSetting(string $key, string $value): void
{
    Setting::updateOrCreate(
        ['key' => $key],
        ['value' => $value, 'type' => 'bool', 'group' => 'share', 'description' => 'test']
    );
    Cache::forget('app_settings_all');
}

/**
 * PRD 9.5 + P1 #14: koin share dikredit ke PEMILIK kode referral saat
 * pengunjung membuka ?ref=, per IP unik per link.
 */
test('pengunjung buka ?ref= memberi koin ke pemilik kode, bukan ke dirinya', function () {
    setSetting('share_restrict_id_only', '0');
    $fx = splitBoxFixture();
    $owner = User::factory()->create();

    // Pengunjung = user lain (katalog wajib login, PRD 8.8).
    $visitor = User::factory()->create();

    $this->actingAs($visitor)
        ->get(route('product.show', [$fx['product']->game->slug, $fx['product']->slug, 'ref' => $owner->referral_code]))
        ->assertOk();

    $click = ShareClick::firstOrFail();

    expect($click->user_id)->toBe($owner->id)
        ->and((int) (int) \App\Models\Coin::where('user_id', $owner->id)->value('balance'))->toBe((int) setting('coin_share', 5))
        ->and(DB::table('coin_transactions')
            ->where('user_id', $owner->id)
            ->where('type', CoinTransaction::TYPE_EARNED_SHARE)
            ->exists())->toBeTrue();
});

test('IP yang sama tidak dapat koin dua kali untuk link yang sama', function () {
    setSetting('share_restrict_id_only', '0');
    $fx = splitBoxFixture();
    $owner = User::factory()->create();
    $url = route('product.show', [$fx['product']->game->slug, $fx['product']->slug, 'ref' => $owner->referral_code]);
    $visitor = User::factory()->create();

    $this->actingAs($visitor)->get($url)->assertOk();
    $this->actingAs($visitor)->get($url)->assertOk();

    expect(ShareClick::count())->toBe(1)
        ->and((int) (int) \App\Models\Coin::where('user_id', $owner->id)->value('balance'))->toBe((int) setting('coin_share', 5));
});

test('sharer tidak bisa farm koin dari link sendiri', function () {
    setSetting('share_restrict_id_only', '0');
    $fx = splitBoxFixture();

    $this->actingAs($fx['user'])
        ->get(route('product.show', [$fx['product']->game->slug, $fx['product']->slug, 'ref' => $fx['user']->referral_code]))
        ->assertOk();

    expect(ShareClick::count())->toBe(0)
        ->and((int) \App\Models\Coin::where('user_id', $fx['user']->id)->value('balance'))->toBe(0);
});

test('kode ref invalid diabaikan tanpa error', function () {
    setSetting('share_restrict_id_only', '0');
    $fx = splitBoxFixture();

    $visitor = User::factory()->create();

    $this->actingAs($visitor)
        ->get(route('product.show', [$fx['product']->game->slug, $fx['product']->slug, 'ref' => 'KODE-PALAK']))
        ->assertOk();

    expect(ShareClick::count())->toBe(0)
        ->and(DB::table('coin_transactions')->where('type', CoinTransaction::TYPE_EARNED_SHARE)->count())->toBe(0);
});

test('share_restrict_id_only aktif + IP tanpa geo-IP tidak dapat koin tapi klik tercatat', function () {
    setSetting('share_restrict_id_only', '1');
    $fx = splitBoxFixture();
    $owner = User::factory()->create();

    $visitor = User::factory()->create();

    // Di test, 127.0.0.1 tidak punya data geo -> country kosong -> bukan ID.
    $this->actingAs($visitor)
        ->get(route('product.show', [$fx['product']->game->slug, $fx['product']->slug, 'ref' => $owner->referral_code]))
        ->assertOk();

    expect(ShareClick::count())->toBe(1)
        ->and((int) (int) \App\Models\Coin::where('user_id', $owner->id)->value('balance'))->toBe(0);
});

test('POST share memberi sharer link referral-nya, tanpa kredit koin', function () {
    setSetting('share_restrict_id_only', '0');
    $fx = splitBoxFixture();

    $this->actingAs($fx['user'])
        ->post(route('share.store', $fx['product']->slug))
        ->assertRedirect(route('product.show', [
            $fx['product']->game->slug,
            $fx['product']->slug,
            'ref' => $fx['user']->referral_code,
        ]));

    expect(ShareClick::count())->toBe(0)
        ->and(DB::table('coin_transactions')->where('type', CoinTransaction::TYPE_EARNED_SHARE)->count())->toBe(0);
});
