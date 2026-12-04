<?php

use App\Models\SplitBox;
use App\Models\SplitBoxBatch;

use function Pest\Laravel\actingAs;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

// PRD 49.11 + backlog teknis butir 5: admin harus punya halaman kloter
// (dulu bell `split_batch_expired` menautkan URL yang 404 dan tombol
// Tutup & Refund tidak bisa dijangkau dari mana pun).

it('halaman daftar kloter admin dirender dengan data kloter', function () {
    $fx = splitBoxFixture();

    actingAs(\App\Models\User::factory()->admin()->create())
        ->get(route('office.split-boxes.batches', $fx['splitBox']))
        ->assertOk()
        ->assertSee('Kloter SplitBox')
        ->assertSee('#1');
});

it('halaman kloter 403 untuk non-admin', function () {
    $fx = splitBoxFixture();

    actingAs(\App\Models\User::factory()->create())
        ->get(route('office.split-boxes.batches', $fx['splitBox']))
        ->assertForbidden();
});

it('tutup kloter dari halaman admin membuat refund (jalur controller lama tetap jalan)', function () {
    $fx = splitBoxFixture();
    $admin = \App\Models\User::factory()->admin()->create();

    [$owner, $order] = placeSplitBoxOrder($admin, $fx['product'], [$fx['hot'], $fx['normalA']]);
    app(\App\Services\SplitBox\SplitBoxService::class)->lockSlotsForOrder($order);

    // Cap refund (aturan A revisi): close-refund butuh pembayaran terverifikasi.
    \App\Models\Payment::create([
        'order_id' => $order->id, 'type' => \App\Models\Payment::TYPE_FULL, 'method' => 'bca',
        'amount' => (float) $order->tagihan_web, 'file_path' => 'test/'.$order->no_order.'.jpg',
        'status' => \App\Models\Payment::STATUS_VERIFIED, 'verified_by' => 1,
        'verified_at' => now(), 'uploaded_at' => now(),
    ]);

    $batch = \App\Models\SplitBoxBatch::where('split_box_id', $fx['splitBox']->id)
        ->where('status', \App\Models\SplitBoxBatch::STATUS_OPEN)
        ->firstOrFail();

    actingAs($admin)
        ->post(route('office.split-box-batches.close-refund', $batch))
        ->assertRedirect();

    // closeBatchAndRefund menandai cancelled (bukan closed).
    expect($batch->fresh()->status)->toBe(\App\Models\SplitBoxBatch::STATUS_CANCELLED);
});
