<?php

use App\Models\Coin;
use App\Models\CoinTransaction;
use App\Models\Setting;
use App\Models\User;

/** Umpan pemilik 11 Des: modal ajakan follow sosmed (X, Threads, FB, channel WA, IG)
 *  — opsional, +1 koin per platform sekali guard, tutup = gak muncul lagi. */

function followUser(bool $verified = true): User
{
    return User::factory()->create([
        'email_verified_at' => $verified ? now() : null,
    ]);
}

test('user terverifikasi melihat modal follow sosmed dengan semua platform', function () {
    $user = followUser();

    $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

    expect($html)->toContain('social-follow-modal')
        ->and($html)->toContain('Follow +1 Koin')
        ->and(substr_count($html, 'Follow +1 Koin'))->toBe(5);
});

test('user belum verifikasi email TIDAK melihat modal', function () {
    $user = followUser(verified: false);

    $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

    expect($html)->not->toContain('social-follow-modal');
});

test('klaim follow = +1 koin & tercatat; klaim ulang platform sama tidak dobel', function () {
    $user = followUser();

    $this->actingAs($user)->post('/profile/social-follow/instagram')->assertRedirect();
    $this->actingAs($user)->post('/profile/social-follow/instagram')->assertRedirect();

    $tx = CoinTransaction::where('user_id', $user->id)->where('type', 'earned_social_follow')->get();
    expect($tx)->toHaveCount(1)
        ->and($tx->first()->amount)->toBe(1)
        ->and((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(1);
});

test('kelima platform bisa diklaim masing-masing +1 (total +5)', function () {
    $user = followUser();

    foreach (['instagram', 'x', 'threads', 'facebook', 'wa_channel'] as $p) {
        $this->actingAs($user)->post("/profile/social-follow/{$p}")->assertRedirect();
    }

    expect(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_social_follow')->count())->toBe(5)
        ->and((int) Coin::where('user_id', $user->id)->value('balance'))->toBe(5)
        ->and($user->fresh()->socialFollowUnclaimed())->toBe([]);
});

test('menutup modal (Lewati) = flag terisi, gak muncul lagi, tanpa koin', function () {
    $user = followUser();

    $this->actingAs($user)->post('/profile/social-follow-seen')->assertRedirect();

    expect($user->fresh()->social_follow_seen_at)->not->toBeNull()
        ->and($user->fresh()->shouldSeeSocialFollowPrompt())->toBeFalse()
        ->and(Coin::where('user_id', $user->id)->exists())->toBeFalse();
});

test('klaim SETELAH modal ditutup tidak membayar koin (guard seen)', function () {
    $user = followUser();
    $user->forceFill(['social_follow_seen_at' => now()])->save();

    $this->actingAs($user)->post('/profile/social-follow/instagram')->assertRedirect();

    expect(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_social_follow')->count())->toBe(0);
});

test('platform tak dikenal ditolak tanpa koin', function () {
    $user = followUser();

    $this->actingAs($user)->post('/profile/social-follow/tiktok')->assertRedirect();

    expect(CoinTransaction::where('user_id', $user->id)->where('type', 'earned_social_follow')->count())->toBe(0);
});

test('link platform diambil dari setting (termasuk channel WhatsApp)', function () {
    Setting::updateOrCreate(['key' => 'url_wa_channel'], ['value' => 'https://whatsapp.com/channel/mercs', 'type' => 'string', 'group' => 'social', 'description' => 'test']);
    cache()->forget('app_settings_all');

    $user = followUser();

    $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();

    expect($html)->toContain('https://whatsapp.com/channel/mercs');
});
