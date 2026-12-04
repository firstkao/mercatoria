<?php

use App\Models\Customer;
use App\Models\Order;
use App\Models\User;

use function Pest\Laravel\actingAs;

// Hapus massal halaman Pengguna: guard sama dengan destroy() per user.
// Akun sendiri, super_admin, dan user berriwayat order dilewati — sisanya terhapus.

it('hapus massal users: yang boleh terhapus, yang beraturan dilewati', function () {
    $admin = User::factory()->admin()->create();
    $super = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

    $bersih = User::factory()->create();
    $punyaOrder = User::factory()->create();
    Order::factory()->create(['user_id' => $punyaOrder->id]);

    $res = actingAs($admin)
        ->postJson(route('office.users.bulk-destroy'), ['ids' => [$bersih->id, $punyaOrder->id, $super->id, $admin->id]])
        ->assertOk();

    // Urutan skipped mengikuti urutan query — bandingkan isi, bukan urutan.
    expect($res->json('deleted'))->toBe(1)
        ->and($res->json('skipped'))->toHaveCount(3)
        ->and($res->json('skipped'))->each->toHaveKeys(['name', 'reason'])
        ->and(collect($res->json('skipped'))->pluck('reason')->values()->sort()->values()->all())
        ->toBe(['Akun Anda sendiri', 'Akun super_admin', 'Punya riwayat order']);

    expect(User::find($bersih->id))->toBeNull()
        ->and(User::find($punyaOrder->id))->not->toBeNull()
        ->and(User::find($super->id))->not->toBeNull()
        ->and(User::find($admin->id))->not->toBeNull();
});

it('hapus massal users menolak payload kosong', function () {
    actingAs(User::factory()->admin()->create())
        ->postJson(route('office.users.bulk-destroy'), ['ids' => []])
        ->assertUnprocessable();
});

it('hapus massal users tidak menyentuh customer state lain', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->create();
    Customer::factory()->create(['user_id' => $target->id, 'current_state' => 'MVP']);

    actingAs($admin)->postJson(route('office.users.bulk-destroy'), ['ids' => [$target->id]])
        ->assertOk()
        ->assertJson(['deleted' => 1, 'skipped' => []]);

    expect(Customer::where('user_id', $target->id)->exists())->toBeFalse();
});
