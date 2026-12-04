<?php

use App\Livewire\SplitBoxManager;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\SplitBoxBatch;
use App\Models\User;
use App\Services\Payment\RefundService;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('cron splitbox check batches berjalan', function () {
    $fx = splitBoxFixture();
    $fx['batch']->update(['closes_at' => now()->subDay(), 'status' => 'open']);

    $this->artisan('splitbox:check-batches')->assertSuccessful();
});

test('tutup kloter dan refund semua mengembalikan status order', function () {
    $fx = splitBoxFixture(stockPerSlot: 2);
    [$userA, $orderA] = placeSplitBoxOrder($fx['user'], $fx['product'], [$fx['hot'], $fx['normalA']]);

    // Upload → lock slot (status Ditahan)
    $this->actingAs($userA)->post("/profile/orders/{$orderA->no_order}/payments", [
        'proof' => UploadedFile::fake()->image('bukti.jpg'),
    ]);

    // Cap refund (aturan A revisi): bukti harus terverifikasi sebelum close-refund.
    $orderA->payments()->update(['status' => Payment::STATUS_VERIFIED, 'verified_by' => 1, 'verified_at' => now()]);

    $admin = User::factory()->admin()->create();

    $this->flushSession();
    $this->actingAs($admin)->post("/office/split-box-batches/{$fx['batch']->id}/close-refund");

    // PRD 49.11: tutup kloter membuat PERMINTAAN refund (transfer manual admin).
    $refund = Refund::where('order_id', $orderA->id)->firstOrFail();

    expect($fx['batch']->fresh()->status)->toBe('cancelled')
        ->and($refund->status)->toBe(Refund::STATUS_REQUESTED);

    // Setelah admin menyelesaikan refund -> status order menjadi dana_dikembalikan.
    app(RefundService::class)->complete($refund, $admin);

    expect($orderA->fresh()->status)->toBe('dana_dikembalikan');
});

test('komponen SplitBoxManager dapat dirender dan menutup kloter sebagai permintaan refund', function () {
    $admin = User::factory()->admin()->create();
    $fx = splitBoxFixture(stockPerSlot: 1);

    $batch = SplitBoxBatch::where('split_box_id', $fx['splitBox']->id)->firstOrFail();

    Livewire::actingAs($admin)
        ->test(SplitBoxManager::class, ['product' => $fx['product']])
        ->assertOk()
        ->call('closeRefund', $batch->id)
        ->assertSet('statusMessage', fn ($message) => str_contains($message, 'Kloter ditutup'));

    expect($batch->fresh()->status)->not->toBe(SplitBoxBatch::STATUS_OPEN);
});

test('setClosesAt memperpanjang dan mengosongkan batas tutup kloter', function () {
    $admin = User::factory()->admin()->create();
    $fx = splitBoxFixture(stockPerSlot: 1);
    $batch = SplitBoxBatch::where('split_box_id', $fx['splitBox']->id)->firstOrFail();

    Livewire::actingAs($admin)
        ->test(SplitBoxManager::class, ['product' => $fx['product']])
        ->call('setClosesAt', $batch->id, now()->addDays(3)->format('Y-m-d\TH:i'))
        ->assertSet('statusMessage', 'Batas tutup kloter diperbarui.');

    expect($batch->fresh()->closes_at)->not->toBeNull();

    Livewire::actingAs($admin)
        ->test(SplitBoxManager::class, ['product' => $fx['product']])
        ->call('setClosesAt', $batch->id, null);

    expect($batch->fresh()->closes_at)->toBeNull();
});

test('form edit produk split box me-mount SplitBoxManager', function () {
    $fx = splitBoxFixture(stockPerSlot: 1);

    \Pest\Laravel\actingAs(\App\Models\User::factory()->admin()->create(['no_hp' => '628000000002', 'alamat' => 'Jl. Admin 2']))
        ->get(route('office.products.edit', $fx['product']))
        ->assertOk()
        ->assertSee('Split Box — Slot &amp; Kloter', false);
});

test('close-refund kloter yang sama dua kali tidak membuat refund ganda (guard LOW audit)', function () {
    // Replay deterministik race audit: panggilan kedua memakai instance batch
    // STALE (masih OPEN di memori) — persis kondisi dua admin menutup serentak.
    $fx = splitBoxFixture();
    $admin = User::factory()->admin()->create();
    [$user, $order] = placeSplitBoxOrder($fx['user'], $fx['product'], [$fx['hot'], $fx['normalA']]);

    // Cap refund (aturan A revisi) butuh pembayaran terverifikasi.
    App\Models\Payment::create([
        'order_id' => $order->id, 'type' => App\Models\Payment::TYPE_FULL, 'method' => 'bca',
        'amount' => (float) $order->tagihan_web, 'file_path' => 'test/'.$order->no_order.'.jpg',
        'status' => App\Models\Payment::STATUS_VERIFIED, 'verified_by' => 1,
        'verified_at' => now(), 'uploaded_at' => now(),
    ]);

    app(App\Services\SplitBox\SplitBoxService::class)->lockSlotsForOrder($order);

    $batch = App\Models\SplitBoxBatch::where('split_box_id', $fx['splitBox']->id)
        ->where('status', App\Models\SplitBoxBatch::STATUS_OPEN)
        ->firstOrFail();

    $stale = (clone $batch)->refresh();

    expect(app(App\Services\SplitBox\SplitBoxService::class)->closeBatchAndRefund($stale, $admin))->toBe(1)
        ->and(Refund::where('order_id', $order->id)->count())->toBe(1);

    // Panggilan kedua dengan status lama (OPEN) di memori → 0 refund baru.
    expect(app(App\Services\SplitBox\SplitBoxService::class)->closeBatchAndRefund($stale, $admin))->toBe(0)
        ->and(Refund::where('order_id', $order->id)->count())->toBe(1);
});
