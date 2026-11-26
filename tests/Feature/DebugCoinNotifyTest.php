<?php

use App\Models\CoinTransaction;
use App\Models\User;
use App\Models\UserNotification;

test('debug refund notify 2 lot', function () {
    $user = User::factory()->create();

    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'refund_returned',
        'amount' => 500,
        'balance_after' => 500,
        'expired_at' => today()->addDays(30),
    ]);
    CoinTransaction::create([
        'user_id' => $user->id,
        'type' => 'admin_gift',
        'amount' => 250,
        'balance_after' => 750,
        'expired_at' => today()->addDays(1),
    ]);

    dump('lots:', CoinTransaction::all()->map(fn ($t) => [$t->type, $t->expired_at?->format('Y-m-d')])->all());

    $exit = $this->artisan('coin:expiry-notify')->run();

    dump('exit:', $exit);
    dump('notifs:', UserNotification::all()->map(fn ($n) => [$n->type, $n->title])->all());

    expect(true)->toBeTrue();
});
