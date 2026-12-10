<?php

use App\Models\AdminLog;
use App\Models\User;

test('probe admin invoice log', function () {
    [$user, $order] = placeTestOrder();
    $admin = User::factory()->admin()->create();

    $res = $this->actingAs($admin)->get(route('orders.invoice', $order->no_order));
    dump('status: '.$res->status());
    $logs = AdminLog::orderByDesc('id')->limit(5)->get(['id', 'admin_id', 'action', 'model', 'model_id', 'description']);
    dump($logs->toJson());
    expect(true)->toBeTrue();
});
