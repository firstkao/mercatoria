<?php

use App\Models\Developer;
use App\Models\Game;
use App\Models\Product;
use App\Models\User;

test('bulk game memperbarui yang ada dan membuat yang baru', function () {
    $admin = User::factory()->admin()->create();
    $existing = Game::factory()->create(['name' => 'Game Lama']);

    $this->actingAs($admin)->post('/office/games/bulk', [
        'games' => [
            ['id' => $existing->id, 'name' => 'Game Lama Baru', 'is_active' => 1],
            ['name' => 'Game Baru Bulk', 'is_active' => 1],
        ],
    ])->assertRedirect(route('office.games.index'));

    expect(Game::count())->toBe(2)
        ->and($existing->fresh()->name)->toBe('Game Lama Baru')
        ->and(Game::where('name', 'Game Baru Bulk')->exists())->toBeTrue();
});

test('bulk delete game menolak game dengan produk dan menghapus yang kosong', function () {
    $admin = User::factory()->admin()->create();
    $bersih = Game::factory()->create();
    $bermasalah = Game::factory()->create();
    Product::factory()->create(['game_id' => $bermasalah->id]);

    $this->actingAs($admin)->post('/office/games/bulk-delete', ['ids' => [$bersih->id, $bermasalah->id]])
        ->assertSessionHasErrors('ids');

    expect(Game::count())->toBe(2);

    $this->actingAs($admin)->post('/office/games/bulk-delete', ['ids' => [$bersih->id]])
        ->assertRedirect(route('office.games.index'));

    expect(Game::find($bersih->id))->toBeNull()
        ->and(Game::count())->toBe(1);
});

test('bulk-assign: set toko & tambah developer ke banyak game sekaligus', function () {
    $admin = User::factory()->admin()->create();
    $store = App\Models\Store::factory()->create();
    $devA = \App\Models\Developer::factory()->create();
    $devB = \App\Models\Developer::factory()->create();

    $g1 = Game::factory()->create();
    $g2 = Game::factory()->create();
    $g1->developers()->sync([$devA->id]);

    $this->actingAs($admin)->postJson('/office/games/bulk-assign', [
        'ids' => [$g1->id, $g2->id],
        'store_mode' => 'set',
        'default_store_id' => $store->id,
        'dev_mode' => 'add',
        'developers' => [$devB->id],
    ])->assertOk()->assertJson(['ok' => true, 'updated' => 2]);

    expect($g1->fresh()->default_store_id)->toBe($store->id)
        ->and($g2->fresh()->default_store_id)->toBe($store->id)
        // add: yang lama bertahan, yang baru nempel — di KEDUA game.
        ->and($g1->fresh()->developers->pluck('id')->toArray())->toBe([$devA->id, $devB->id])
        ->and($g2->fresh()->developers->pluck('id')->toArray())->toBe([$devB->id]);
});

test('bulk-assign: ganti semua developer & kosongkan toko', function () {
    $admin = User::factory()->admin()->create();
    $devLama = \App\Models\Developer::factory()->create();
    $devBaru = \App\Models\Developer::factory()->create();

    $game = Game::factory()->create(['default_store_id' => App\Models\Store::factory()->create()->id]);
    $game->developers()->sync([$devLama->id]);

    $this->actingAs($admin)->postJson('/office/games/bulk-assign', [
        'ids' => [$game->id],
        'store_mode' => 'clear',
        'dev_mode' => 'replace',
        'developers' => [$devBaru->id],
    ])->assertOk()->assertJson(['ok' => true]);

    expect($game->fresh()->default_store_id)->toBeNull()
        ->and($game->fresh()->developers->pluck('id')->toArray())->toBe([$devBaru->id]);
});

test('bulk-assign: mode jangan-ubah & validasi', function () {
    $admin = User::factory()->admin()->create();
    $game = Game::factory()->create();

    // Tidak ada aksi apa pun → tetap 200, tidak berubah.
    $this->actingAs($admin)->postJson('/office/games/bulk-assign', ['ids' => [$game->id]])
        ->assertOk()->assertJson(['ok' => true, 'updated' => 1]);
    expect($game->fresh()->default_store_id)->toBeNull()->and($game->fresh()->developers)->toHaveCount(0);

    // store_mode set tanpa toko → gagal validasi.
    $this->actingAs($admin)->postJson('/office/games/bulk-assign', [
        'ids' => [$game->id], 'store_mode' => 'set',
    ])->assertStatus(422)->assertJsonValidationErrors('default_store_id');

    // dev_mode tanpa developer → gagal validasi.
    $this->actingAs($admin)->postJson('/office/games/bulk-assign', [
        'ids' => [$game->id], 'dev_mode' => 'add',
    ])->assertStatus(422)->assertJsonValidationErrors('developers');
});
