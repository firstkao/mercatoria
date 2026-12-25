<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Setting;
use App\Services\Setting\SettingsCatalog;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $this->ensureDefaultSettings();

        return view('admin.settings.index', [
            'groups' => Setting::orderBy('group')->orderBy('key')->get()->groupBy('group'),
            'rateLastChange' => $this->rateLastChange(),
        ]);
    }

    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $this->ensureDefaultSettings();

        $input = (array) $request->input('settings', []);

        // [FIX] Checkbox HTML: unchecked = tidak terkirim = harus diset '0'.
        $checkboxKeys = [
            'pause_customer_emails', 'notif_admin_bukti_bayar',
            'image_watermark_enabled', 'heavy_watermark', 'bot_verify_dns',
        ];
        foreach ($checkboxKeys as $ck) {
            if (! array_key_exists($ck, $input)) {
                $input[$ck] = '0';
            } elseif ($input[$ck] !== '1') {
                $input[$ck] = '0';
            }
        }

        $unknownKeys = array_diff(array_keys($input), SettingsCatalog::keys());
        if ($unknownKeys !== []) {
            throw ValidationException::withMessages(
                collect($unknownKeys)->mapWithKeys(fn ($key) => ["settings.{$key}" => 'Pengaturan tidak dikenal.'])->all()
            );
        }

        // Validasi
        $rules = $this->rules($input);
        $validator = validator($input, $rules);

        if ($validator->fails()) {
            $errors = [];
            foreach ($validator->errors()->messages() as $key => $messages) {
                foreach ($messages as $message) {
                    $errors["settings.{$key}"][] = $message;
                }
            }
            throw ValidationException::withMessages($errors);
        }

        // Simpan semua settings (auto-create jika belum ada)
        foreach ($input as $key => $value) {
            if (! is_scalar($value)) {
                continue;
            }

            $setting = Setting::firstOrCreate(
                ['key' => $key],
                [
                    'value' => (string) $value,
                    'type' => $this->guessType($key),
                    'group' => $this->guessGroup($key),
                    'description' => $this->guessDescription($key),
                ]
            );

            $oldValue = $setting->value;
            $newValue = (string) $value;

            if ($oldValue !== $newValue) {
                $setting->update(['value' => $newValue]);

                // Log pakai deskripsi manusia (kolom settings), bukan key teknis —
                // admin lain harus langsung paham pengaturan apa yang diubah.
                $label = strtok((string) $setting->description, '.') ?: $this->guessDescription($key);

                AdminLog::record(
                    $request->user(),
                    'update',
                    'Setting',
                    $setting->id,
                    ['value' => $oldValue],
                    ['value' => $newValue],
                    "Ubah pengaturan: {$label}"
                );
            }
        }

        Cache::forget('app_settings_all');

        // Tab asal simpan: AJAX (fetch) menerima JSON + toast per tab tanpa reload;
        // fallback tanpa JS tetap redirect kembali ke tab yang sama (?tab=).
        $tab = mb_substr(strip_tags((string) $request->input('tab', '')), 0, 50);
        $message = $tab !== '' ? "Pengaturan {$tab} tersimpan." : 'Settings disimpan.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'tab' => $tab]);
        }

        return redirect()->route('office.settings.index', $tab !== '' ? ['tab' => $tab] : [])->with('status', $message);
    }

    private function rateLastChange(): ?AdminLog
    {
        $setting = Setting::where('key', 'rate_rmb_idr')->first();

        if (! $setting) {
            return null;
        }

        return AdminLog::with('admin')
            ->where('model', 'Setting')
            ->where('model_id', $setting->id)
            ->where('action', 'update')
            ->latest('id')
            ->first();
    }

    /**
     * PRD 22.2/40.1: halaman pengaturan marketing.
     */
    /**
     * [FIX] PRD 15.2: kirim email test ke admin — bypass kill-switch.
     * Dipanggil via fetch() dari blade settings (modal Kirim Email Test).
     */
    public function testEmail(Request $request): JsonResponse
    {
        $adminEmail = $request->user()->email;

        try {
            Mail::raw(
                "Ini adalah email test dari Mercatoria Admin Panel.\n\n".
                'Waktu: '.now()->format('Y-m-d H:i:s')."\n\n".
                'Jika Anda menerima email ini, konfigurasi SMTP sudah benar.',
                function ($message) use ($adminEmail) {
                    $message->to($adminEmail)
                        ->subject('[Test] Mercatoria — Email Test');
                }
            );

            AdminLog::record(
                $request->user(),
                'create',
                'Setting',
                null,
                null,
                ['email' => $adminEmail],
                'Kirim email test'
            );

            return response()->json([
                'success' => true,
                'message' => "Email test terkirim ke {$adminEmail}. Silakan cek inbox / folder spam.",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email test: '.$e->getMessage(),
            ], 500);
        }
    }

    // ═══════════════════════════════════════════════
    // PRIVATE HELPERS
    // ═══════════════════════════════════════════════

    /**
     * Pastikan semua settings default ada di DB (idempotent).
     *
     * Sumber tunggal: SettingsCatalog. firstOrCreate supaya nilai yang sudah
     * diubah admin tidak ditimpa saat halaman Settings dibuka.
     */
    private function ensureDefaultSettings(): void
    {
        foreach (SettingsCatalog::SETTINGS as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                [
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'group' => $setting['group'],
                    'description' => $setting['description'],
                ]
            );
        }
    }

    /**
     * Validasi per key.
     *
     * [FIX] match(true) evaluasi berurutan.
     * Field persentase dicek SEBELUM field numeric umum.
     */
    private function rules(array $input): array
    {
        $rules = [];

        // [FIX] fee_shopee_dp dipindah ke sini — blade tampil '%', harus max:100.
        $percentKeys = [
            'profit_percent', 'fee_qris_percent', 'dp_minimum_percent',
            'image_watermark_opacity', 'fee_shopee_dp',
            // Premi asuransi: 0,2% adalah nilai sah, jadi wajib ikut daftar
            // persen — kalau jatuh ke aturan numeric umum, nilai desimal
            // seperti ini tetap lolos tapi batas atasnya tidak terjaga.
            'insurance_percent',
            // Audit setting (ronde lanjutan): dua key persen koin yang tadinya
            // jatuh ke default string bebas.
            'coin_order_percent', 'coin_max_discount_percent',
        ];

        // Numeric umum (tanpa overlap dengan percentKeys).
        // CATATAN: reseller_*_diskon TIDAK boleh di daftar ini — match(true)
        // first-match-wins, kalau ikut di sini aturan lt:profit_percent di bawah
        // jadi kode mati (bug validasi ganda).
        $numericKeys = [
            'ongkir_cn_btm_per_kg', 'ongkir_btm_jkt_per_kg', 'ongkir_btm_jkt_factor',
            'default_weight_gram', 'fee_toco_fp', 'fee_toco_dp',
            'fee_shopee_fp',
            'qris_threshold',
            'promo_min_spend',
            'promo_discount',
            'rajaongkir_rounding_gram',
            'rajaongkir_weight_factor',
            'rajaongkir_trucking_min_gram',
            'insurance_min_cost',
            'shipping_free_min_total',
        ];

        $boolKeys = [
            'pause_customer_emails', 'notif_admin_bukti_bayar',
            'image_watermark_enabled', 'heavy_watermark', 'invoice_watermark_enabled', 'turnstile_required',
            'bot_verify_dns',
            'bot_whitelist_search', 'bot_whitelist_ai', 'bot_whitelist_social',
            'share_restrict_id_only', 'forever_delete_enabled',
            'auto_delete_payment_proof',
            'state_notify_h7_enabled',
        ];

        $emailKeys = ['email_security', 'email_notification', 'email_cs'];

        foreach ($input as $key => $value) {
            $rules[$key] = match (true) {
                // Bool fields
                in_array($key, $boolKeys) => ['required', 'in:0,1'],

                $key === 'rate_rmb_idr' => ['required', 'numeric', 'min:1000', 'max:10000'],

                // Percentage fields (0-100) — dicek SEBELUM numeric umum
                in_array($key, $percentKeys) => ['required', 'numeric', 'min:0', 'max:100'],

                // Pembagi / batas / jumlah baris: 0 menyebabkan DivisionByZero atau paginasi rusak.
                $key === 'price_rounding' => ['required', 'integer', 'min:1'],
                $key === 'cart_abandoned_hours' => ['required', 'integer', 'min:1'],
                $key === 'catalog_per_page' => ['required', 'integer', 'min:1', 'max:100'],
                // Estimasi tiba preorder (11 Des): 0 = estimasi dimatikan — makanya min:0.
                $key === 'preorder_eta_hari' => ['required', 'integer', 'min:0', 'max:365'],
                $key === 'slider_rotate_seconds' => ['required', 'integer', 'min:1', 'max:300'],
                $key === 'footer_position' => ['required', 'in:bottom,top'],
                // Keamanan auth: lockout 0 menit = lockout mati (LoginRequest::lockoutSeconds).
                // Tenggat bayar 0 jam = hangus seketika. Angka 0 di sini bukan pilihan sah.
                in_array($key, ['late_penalty_pay_hours', 'late_penalty_pickup_days', 'log_retention_days', 'auto_delete_crush_days', 'login_rate_limit_per_minute', 'login_lockout_minutes', 'email_verification_hours', 'payment_deadline_hours', 'bell_polling_seconds', 'bell_per_page', 'bell_dropdown_limit', 'bell_retention_days', 'coin_expiry_days', 'cart_reminder_minutes']) => ['required', 'integer', 'min:1'],
                in_array($key, ['best_offers_count', 'related_products_count']) => ['required', 'integer', 'min:0', 'max:50'],
                in_array($key, ['late_penalty_per_day', 'late_penalty_max_days', 'coin_birthday_bonus', 'coin_referral_referrer', 'coin_referral_referrer_monthly_cap', 'coin_referral_referee', 'coin_share', 'coin_share_daily_cap', 'view_limit', 'unblock_grace_days', 'state_threshold_ex_days', 'state_threshold_ons_days', 'customer_note_max_chars', 'reward_anniversary_gold', 'reward_anniversary_platinum', 'reward_birthday_silver', 'reward_birthday_gold', 'reward_birthday_platinum', 'reward_thanks_platinum', 'reward_min_belanja_silver', 'reward_min_belanja_gold', 'reward_min_belanja_platinum', 'reward_expiry_days', 'tier_silver_threshold', 'tier_gold_threshold', 'tier_platinum_threshold', 'tier_window_months', 'winback_days', 'winback_repeat_days', 'game_update_days']) => ['required', 'integer', 'min:0'],

                // Numeric / price fields (tanpa overlap)
                in_array($key, $numericKeys) => ['required', 'numeric', 'min:0'],


                // Whitelist layanan kurir: format "kurir:LAYANAN" dipisah koma.
                // Divalidasi ketat karena nilai ini menentukan tarif mana yang
                // boleh muncul di checkout — salah isi bisa memunculkan varian
                // charter JTR bertarif jutaan rupiah untuk paket 1 kg.
                $key === 'rajaongkir_allowed_services' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, Closure $fail) {
                    $tokens = array_values(array_filter(array_map('trim', explode(',', (string) $value)), fn ($t) => $t !== ''));

                    foreach ($tokens as $token) {
                        if (! preg_match('/^[a-z]{2,10}:[A-Za-z0-9<>]+$/', $token)) {
                            $fail("Format \"{$token}\" tidak dikenal. Gunakan kurir:LAYANAN, mis. jne:REG.");

                            continue;
                        }

                        // Varian charter JTR<130 / JTR>130 / JTR>200 adalah sewa
                        // truk borongan: tarifnya tetap Rp 4,5–5,6 juta di berat
                        // berapa pun, jadi paket 1 kg bisa tertagih jutaan kalau
                        // lolos. Ditolak di sini supaya admin tahu alasannya,
                        // bukan diam-diam dibuang nanti.
                        if (str_contains($token, '<') || str_contains($token, '>')) {
                            $fail("\"{$token}\" adalah varian charter (sewa truk borongan), bukan tarif kiriman. Hapus dari daftar — cukup tulis jne:JTR.");
                        }
                    }
                }],

                // Email fields
                in_array($key, $emailKeys) => ['nullable', 'email', 'max:255'],

                // Watermark pattern
                $key === 'watermark_pattern' => ['nullable', 'string', 'in:diagonal_tiled,center,bottom_right,corner_4'],

                // Email stop reason (textarea)
                $key === 'email_stop_reason' => ['nullable', 'string', 'max:1000'],

                // SEO: token verifikasi Google Search Console. Admin sering menempel
                // baris lengkap "google-site-verification=...", jadi awalan itu boleh
                // ikut; helper google_site_verification() yang membuangnya.
                $key === 'google_site_verification' => ['nullable', 'string', 'max:200', function (string $attribute, mixed $value, Closure $fail) {
                    $token = preg_replace('/^\s*google-site-verification\s*=\s*/i', '', trim((string) $value));

                    if ($token === '') {
                        return;
                    }

                    if (preg_match('/^[A-Za-z0-9_-]{8,120}$/', $token) !== 1) {
                        $fail('Token verifikasi Google tidak valid. Tempel token dari Search Console (huruf, angka, - dan _ saja).');
                    }
                }],

                // SEO: judul beranda & meta description — panjang aman untuk SERP.
                $key === 'seo_home_title' => ['nullable', 'string', 'max:120'],
                $key === 'seo_home_description' => ['nullable', 'string', 'max:320'],

                // SEO: baris robots.txt — tiap baris non-kosong harus "Disallow: /path" / "Allow: /path".
                $key === 'seo_robots_extra' => ['nullable', 'string', 'max:2000', function (string $attribute, mixed $value, Closure $fail) {
                    foreach (preg_split('/\R/', (string) $value) as $line) {
                        $line = trim((string) $line);
                        if ($line === '') {
                            continue;
                        }
                        if (preg_match('#^(?:Disallow|Allow): /\S*$#', $line) !== 1) {
                            $fail('Format baris robots.txt salah. Gunakan "Disallow: /path" atau "Allow: /path", satu per baris.');

                            return;
                        }
                    }
                }],

                // Ongkir otomatis (RajaOngkir). ID tujuan gudang boleh kosong
                // (fitur belum aktif), tapi kalau diisi harus angka — id wilayah
                // RajaOngkir bukan teks dan salah tempel di sini membuat tarif 0.
                $key === 'rajaongkir_origin_id' => ['nullable', 'integer', 'min:1'],
                $key === 'rajaongkir_origin_label' => ['nullable', 'string', 'max:120'],
                // Daftar kurir: kode kecil dipisah koma, hanya huruf/angka.
                $key === 'rajaongkir_default_courier' => ['nullable', 'string', 'max:100', function (string $attribute, mixed $value, Closure $fail) {
                    $codes = array_filter(array_map('trim', explode(',', strtolower((string) $value))));

                    foreach ($codes as $code) {
                        if (preg_match('/^[a-z]+$/', $code) !== 1) {
                            $fail('Daftar kurir hanya boleh berisi kode huruf kecil dipisah koma, contoh: jne,jnt,sicepat.');

                            return;
                        }
                    }
                }],

                // Watermark text
                $key === 'watermark_text' => ['nullable', 'string', 'max:255'],

                // Reseller §52: ambang integer; potongan tier wajib < margin (profit_percent)
                in_array($key, ['reseller_classic_threshold', 'reseller_silver_threshold', 'reseller_gold_threshold', 'reseller_platinum_threshold', 'reseller_window_months', 'reseller_purge_days']) => ['required', 'integer', 'min:0'],
                in_array($key, ['reseller_classic_diskon', 'reseller_silver_diskon', 'reseller_gold_diskon', 'reseller_platinum_diskon']) => ['required', 'numeric', 'min:0', 'lt:profit_percent'],

                // Default (semua lainnya)
                default => ['nullable', 'string', 'max:500'],
            };
        }

        return $rules;
    }

    /**
     * Tebak tipe setting dari key-nya.
     */
    private function guessType(string $key): string
    {
        if (in_array($key, [
            'pause_customer_emails', 'notif_admin_bukti_bayar',
            'image_watermark_enabled', 'heavy_watermark', 'bot_verify_dns',
        ])) {
            return 'bool';
        }

        return 'string';
    }

    /**
     * Tebak group setting dari key-nya.
     */
    private function guessGroup(string $key): string
    {
        return match (true) {
            str_starts_with($key, 'rate_'), str_starts_with($key, 'profit_'),
            str_starts_with($key, 'ongkir_'), str_starts_with($key, 'default_weight'),
            str_starts_with($key, 'fee_'), str_starts_with($key, 'qris_'),
            str_starts_with($key, 'dp_'),
            str_starts_with($key, 'rajaongkir_'),
            str_starts_with($key, 'shipping_') => 'pricing',

            str_starts_with($key, 'email_'), str_starts_with($key, 'notif_'),
            $key === 'pause_customer_emails' => 'email',

            str_starts_with($key, 'watermark_'),
            str_starts_with($key, 'image_watermark'), $key === 'heavy_watermark' => 'security',

            str_starts_with($key, 'ga4_'), str_starts_with($key, 'google_') => 'seo',

            str_starts_with($key, 'bot_') => 'security',

            str_starts_with($key, 'promo_') => 'display',

            default => 'display',
        };
    }

    /**
     * Tebak deskripsi dari key-nya.
     */
    private function guessDescription(string $key): string
    {
        return ucwords(str_replace('_', ' ', $key));
    }
}
