<?php

use App\Models\Order;
use App\Models\Setting;
use App\Models\User;

test('admin dapat membuka dan menyimpan desain dokumen', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->get('/office/document-design')->assertOk();

    $this->actingAs($admin)->post('/office/document-design', [
        'brand_name' => 'Toko Uji',
        'accent_color' => '#2E7D32',
        'email_cs' => 'cs@toko.test',
        'whatsapp' => '08123456789',
        'invoice_tagline' => 'Bukti Pembayaran Resmi',
        'footer_text' => 'Terima kasih sudah belanja.',
        'watermark_text' => 'TOKO UJI',
        'watermark_enabled' => 0,
    ])->assertRedirect();

    expect(setting('doc_brand_name'))->toBe('Toko Uji')
        ->and(setting('doc_accent_color'))->toBe('#2E7D32')
        ->and(setting('doc_footer_text'))->toBe('Terima kasih sudah belanja.');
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
