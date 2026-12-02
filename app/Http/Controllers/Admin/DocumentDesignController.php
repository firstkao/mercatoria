<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DocumentDesignController extends Controller
{
    public const KEYS = [
        'doc_brand_name' => 'MERCATORIA',
        'doc_logo_path' => '',
        'doc_accent_color' => '#202585',
        'doc_email_cs' => 'info@mercatoria.id',
        'doc_whatsapp' => '',
        'doc_invoice_tagline' => 'Invoice = Bukti Pembayaran',
        'doc_footer_text' => 'Terima kasih telah berbelanja di Mercatoria. Dengan melanjutkan transaksi kamu menyetujui Syarat & Ketentuan yang berlaku di mercatoria.id.',
        'doc_watermark_text' => 'MERCATORIA',
        'doc_social_ig' => '@mercatoria_id',
        'doc_social_threads' => '',
        'doc_social_x' => '',
        'doc_social_fb' => '',
    ];

    public function index(): View
    {
        $design = [];
        foreach (self::KEYS as $key => $default) {
            $design[$key] = setting($key, $default);
        }

        return view('admin.document-design.index', [
            'design' => $design,
            'accent' => doc_accent_from_logo(),
            'logoDataUri' => $this->logoDataUri((string) ($design['doc_logo_path'] ?? '')),
            'watermarkEnabled' => (bool) setting('invoice_watermark_enabled', true),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:60'],
            'email_cs' => ['nullable', 'string', 'max:100'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'invoice_tagline' => ['nullable', 'string', 'max:120'],
            'footer_text' => ['nullable', 'string', 'max:300'],
            'watermark_text' => ['nullable', 'string', 'max:60'],
            'watermark_enabled' => ['nullable', 'boolean'],
            'social_ig' => ['nullable', 'string', 'max:60'],
            'social_threads' => ['nullable', 'string', 'max:60'],
            'social_x' => ['nullable', 'string', 'max:60'],
            'social_fb' => ['nullable', 'string', 'max:60'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('logo') && $request->file('logo')->isValid()) {
            $old = setting('doc_logo_path');
            if ($old && str_starts_with($old, 'documents/')) {
                @unlink(storage_path('app/private/'.$old));
            }
            $ext = strtolower($request->file('logo')->getClientOriginalExtension() ?: 'png');
            $data['doc_logo_path'] = $request->file('logo')->storeAs(
                'documents',
                'logo-'.Str::random(16).'.'.$ext
            );
        }

        $pairs = [
            'doc_brand_name' => $data['brand_name'],
            'doc_email_cs' => $data['email_cs'] ?? '',
            'doc_whatsapp' => $data['whatsapp'] ?? '',
            'doc_invoice_tagline' => $data['invoice_tagline'] ?? '',
            'doc_footer_text' => $data['footer_text'] ?? '',
            'doc_watermark_text' => $data['watermark_text'] ?? '',
            'doc_social_ig' => $data['social_ig'] ?? '',
            'doc_social_threads' => $data['social_threads'] ?? '',
            'doc_social_x' => $data['social_x'] ?? '',
            'doc_social_fb' => $data['social_fb'] ?? '',
        ];
        if (isset($data['doc_logo_path'])) {
            $pairs['doc_logo_path'] = $data['doc_logo_path'];
        }

        // Warna aksen mengikuti warna logo yang dipakai sekarang (dominan terbaca);
        // fallback Royal (comp) bila belum ada logo / warna tidak terdeteksi.
        $logoPath = $pairs['doc_logo_path'] ?? setting('doc_logo_path', '');
        $pairs['doc_accent_color'] = '#202585';
        if ($logoPath && str_starts_with($logoPath, 'documents/')) {
            $absolute = storage_path('app/private/'.$logoPath);
            if (is_file($absolute)) {
                $pairs['doc_accent_color'] = doc_extract_accent($absolute) ?? '#202585';
            }
        }

        foreach ($pairs as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'string', 'group' => 'document']);
        }

        Setting::updateOrCreate(
            ['key' => 'invoice_watermark_enabled'],
            ['value' => $request->boolean('watermark_enabled') ? '1' : '0', 'type' => 'bool', 'group' => 'document']
        );

        AdminLog::record($request->user(), 'update', 'Setting', 0, null, ['document_design' => $pairs], 'Ubah desain dokumen (invoice & packing list)');

        return redirect()->route('office.document-design.index')->with('status', 'Desain dokumen disimpan.');
    }

    private function logoDataUri(string $path): ?string
    {
        $absolute = $path && str_starts_with($path, 'documents/')
            ? storage_path('app/private/'.$path)
            : null;

        if (! $absolute || ! is_file($absolute)) {
            return null;
        }

        return 'data:'.(mime_content_type($absolute) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($absolute));
    }
}
