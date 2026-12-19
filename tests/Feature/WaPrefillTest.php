<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

test('waUrlPrefill memuat pesan sesuai state crush dan blocked', function () {
    // Prefill disusun dari `wa_admin` (nomor tombol WA mengapung), bukan dari
    // `url_whatsapp` yang default-nya "#" — dulu menghasilkan tautan rusak "#?text=".
    Setting::create(['key' => 'wa_admin', 'value' => '6281234567890', 'type' => 'string', 'group' => 'social', 'description' => 'test']);
    Cache::forget('app_settings_all');

    // Keputusan pemilik 19 Des 2026: prefill reset ikut syarat kuota habis
    // (reset cuma 1x per bulan) — Crush yang masih punya kuota tak ditawari.
    $crushKosong = User::factory()->create(['role' => 'crush']);
    $this->actingAs($crushKosong)->get('/dashboard')->assertOk()
        ->assertViewHas('waUrlPrefill', null);

    $crush = User::factory()->create(['role' => 'crush']);
    foreach (Product::factory()->count(10)->create() as $product) {
        ProductView::create(['user_id' => $crush->id, 'product_id' => $product->id, 'viewed_at' => now()]);
    }

    $this->flushSession();
    $this->actingAs($crush)->get('/dashboard')->assertOk()
        ->assertViewHas('waUrlPrefill', fn ($url) => is_string($url)
            && str_contains($url, 'https://wa.me/6281234567890?text=')
            && str_contains($url, rawurlencode('Halo Admin, saya mau minta reset view produk.')));

    $blocked = User::factory()->create();
    Customer::factory()->create(['user_id' => $blocked->id, 'current_state' => 'blocked']);
    $this->flushSession();
    $this->actingAs($blocked)->get('/dashboard')->assertOk()
        ->assertViewHas('waUrlPrefill', fn ($url) => is_string($url)
            && str_contains($url, 'https://wa.me/6281234567890?text=')
            && str_contains($url, rawurlencode('Halo Admin, saya mau minta unblock akun.')));
});
