<?php

use App\Models\ActivityLog;
use App\Models\AdminLog;
use App\Models\User;

test('user download invoice tercatat di activity log (umpan pemilik 4 Des)', function () {
    [$user, $order] = placeTestOrder();

    $this->actingAs($user)->get(route('orders.invoice', $order->no_order))
        ->assertOk();

    $log = ActivityLog::where('user_id', $user->id)->where('action', 'download_invoice')->first();

    expect($log)->not->toBeNull()
        ->and($log->metadata['no_order'] ?? null)->toBe($order->no_order);
});

test('admin download invoice tercatat di admin log (paritas packing list)', function () {
    [$user, $order] = placeTestOrder();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get(route('office.orders.invoice', $order->no_order))
        ->assertOk();

    $log = AdminLog::where('admin_id', $admin->id)->where('action', 'download_invoice')->first();

    expect($log)->not->toBeNull()
        ->and($log->model_id)->toBe($order->id);
});
