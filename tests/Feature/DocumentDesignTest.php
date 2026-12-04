<?php

use App\Models\Order;
use Illuminate\Http\UploadedFile;
use App\Models\Setting;
use App\Models\User;

test('admin dapat membuka dan menyimpan desain dokumen', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/office/document-design')->assertOk();

    $this->actingAs($admin)->post('/office/document-design', [
        'brand_name' => 'Toko Uji',
        'email_cs' => 'cs@toko.test',
        'whatsapp' => '08123456789',
        'watermark_text' => 'TOKO UJI',
        'watermark_enabled' => 0,
        'logo_size' => 40,
    ])->assertRedirect();

    expect(setting('doc_brand_name'))->toBe('Toko Uji')
        ->and(setting('doc_accent_color'))->toBe('#202585') // tanpa logo: fallback Royal (comp)
        ->and(setting('doc_logo_size'))->toBe('40')
        ->and(setting('doc_footer_text'))->toBeNull(); // seksi Teks dihapus, setting tidak diubah dari alat
});

test('upload logo tersimpan permanen: file, setting, dan logo lama dibuang', function () {
    $admin = User::factory()->admin()->create();

    // Logo pertama
    $this->actingAs($admin)->post('/office/document-design', [
        'brand_name' => 'Toko Uji',
        'logo' => UploadedFile::fake()->image('logo-a.png', 200, 80),
        'logo_size' => 56,
        'watermark_enabled' => 1,
    ])->assertRedirect();

    $pathA = setting('doc_logo_path');
    expect($pathA)->toStartWith('documents/')
        ->and(is_file(storage_path('app/private/'.$pathA)))->toBeTrue()
        ->and(setting('doc_logo_path'))->toBe($pathA); // kebaca balik dari setting() (bukan cache basi)

    // Logo kedua: path berganti dan file pertama dibuang
    $this->actingAs($admin)->post('/office/document-design', [
        'brand_name' => 'Toko Uji',
        'logo' => UploadedFile::fake()->image('logo-b.png', 200, 80),
        'logo_size' => 64,
        'watermark_enabled' => 1,
    ])->assertRedirect();

    $pathB = setting('doc_logo_path');
    expect($pathB)->toStartWith('documents/')
        ->and($pathB)->not->toBe($pathA)
        ->and(is_file(storage_path('app/private/'.$pathB)))->toBeTrue()
        ->and(is_file(storage_path('app/private/'.$pathA)))->toBeFalse();
});

test('desain dokumen terpakai di invoice pdf', function () {
    Setting::updateOrCreate(['key' => 'doc_brand_name'], ['value' => 'Toko Uji', 'type' => 'string', 'group' => 'document']);
    Setting::updateOrCreate(['key' => 'doc_accent_color'], ['value' => '#9E2B25', 'type' => 'string', 'group' => 'document']);

    $buyer = User::factory()->create();
    $order = Order::factory()->for($buyer)->create();

    $html = view('frontend.order.invoice', ['order' => $order->load(['items.snapshot', 'user'])])->render();

    expect($html)->toContain('Toko Uji')
        ->and($html)->toContain('#9E2B25');
});

test('label platform packing list dari setting doc_platform_label; platform tak dikenal tetap tampil', function () {
    Setting::updateOrCreate(['key' => 'doc_platform_label'], ['value' => 'Toco=Toco App,shopee=Shopee ID', 'type' => 'string', 'group' => 'document']);

    $buyer = User::factory()->create();
    $order = Order::factory()->for($buyer)->create(['platform' => 'toco']);

    $html = view('admin.orders.packing-list', ['order' => $order->load(['items.snapshot', 'user'])])->render();
    expect($html)->toContain('Toco App')->and($html)->not->toContain('Toco</span>');

    // Platform yang tidak terdaftar di setting tetap tampil (ucfirst), bukan kosong.
    Setting::updateOrCreate(['key' => 'doc_platform_label'], ['value' => 'Toco=Toco App', 'type' => 'string', 'group' => 'document']);
    $orderLain = Order::factory()->for($buyer)->create(['platform' => 'tokopedia']);
    $html2 = view('admin.orders.packing-list', ['order' => $orderLain->load(['items.snapshot', 'user'])])->render();
    expect($html2)->toContain('Tokopedia');
});
