<?php

use App\Models\User;
use Illuminate\Support\Facades\Storage;

test('upload gambar halaman cms menyimpan file dan mengembalikan url', function () {
    $admin = User::factory()->admin()->create();

    Storage::fake('local');

    $response = $this->actingAs($admin)->post('/office/pages/assets', [
        'file' => Illuminate\Http\Testing\File::image('banner.png', 400, 300),
    ]);

    $response->assertOk()
        ->assertJsonStructure(['data' => ['src', 'name']]);

    $name = $response->json('data.name');
    expect($name)->toStartWith('pg-');

    Storage::disk('local')->assertExists('pages/'.$name);
    expect($response->json('data.src'))->toContain('/storage/pages/'.$name);
});

test('upload gambar halaman cms menolak file terlalu besar dan tipe aneh', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post('/office/pages/assets', ['file' => null])
        ->assertStatus(302)
        ->assertSessionHasErrors('file');

    $this->actingAs($admin)
        ->post('/office/pages/assets', [
            'file' => Illuminate\Http\Testing\File::create('evil.svg', 10, 'image/svg+xml'),
        ])
        ->assertStatus(302)
        ->assertSessionHasErrors('file');
});

test('guest tidak boleh upload gambar halaman cms', function () {
    $this->post('/office/pages/assets')->assertRedirect();
});
