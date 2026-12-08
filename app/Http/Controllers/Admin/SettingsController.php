<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Setting;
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
    /**
     * Whitelist key yang boleh diubah lewat halaman Settings.
     *
     * @var list<string>
     */
    private const VALID_KEYS = [
        'auto_delete_crush_days',
        'auto_delete_payment_proof',
        'bell_dropdown_limit',
        'bell_per_page',
        'bell_polling_seconds',
        'bell_retention_days',
        'best_offers_count',
        'bot_whitelist_ai',
        'bot_whitelist_search',
        'bot_whitelist_social',
        'bot_verify_dns',
        'cart_abandoned_hours',
        'cart_reminder_minutes',
        'catalog_per_page',
        'coin_birthday_bonus',
        'coin_expiry_days',
        'coin_max_discount_percent',
        'coin_order_percent',
        'coin_referral_referee',
        'coin_referral_referrer',
        'coin_referral_referrer_monthly_cap',
        'coin_share',
        'coin_share_daily_cap',
        'customer_note_max_chars',
        'default_weight_gram',
        'dp_minimum_percent',
        'email_cs',
        'email_notification',
        'email_security',
        'email_stop_reason',
        'email_verification_hours',
        'fee_qris_percent',
        'fee_shopee_dp',
        'fee_shopee_fp',
        'fee_toco_dp',
        'fee_toco_fp',
        'forever_delete_enabled',
        'footer_position',
        'ga4_measurement_id',
        'ga4_api_secret',
        'heavy_watermark',
        'image_watermark_enabled',
        'image_watermark_opacity',
        'invoice_prefix',
        'invoice_watermark_enabled',
        'seo_home_title',
        'seo_home_description',
        'seo_robots_extra',
        'late_penalty_max_days',
        'late_penalty_pay_hours',
        'late_penalty_per_day',
        'late_penalty_pickup_days',
        'log_retention_days',
        'login_lockout_minutes',
        'login_rate_limit_per_minute',
        'notif_admin_bukti_bayar',
        'ongkir_btm_jkt_factor',
        'ongkir_btm_jkt_per_kg',
        'ongkir_cn_btm_per_kg',
        'pause_customer_emails',
        'payment_deadline_hours',
        'price_rounding',
        'profit_percent',
        'promo_code',
        'promo_discount',
        'promo_min_spend',
        'promo_text',
        'qris_threshold',
        'rate_rmb_idr',
        'related_products_count',
        'share_restrict_id_only',
        'slider_rotate_seconds',
        'state_notify_h7_enabled',
        'state_threshold_ex_days',
        'state_threshold_ons_days',
        'reward_anniversary_gold',
        'reward_anniversary_platinum',
        'reward_birthday_silver',
        'reward_birthday_gold',
        'reward_birthday_platinum',
        'reward_expiry_days',
        'reward_min_belanja_silver',
        'reward_min_belanja_gold',
        'reward_min_belanja_platinum',
        'reward_thanks_platinum',
        'reseller_classic_diskon',
        'reseller_classic_threshold',
        'reseller_gold_diskon',
        'reseller_gold_threshold',
        'reseller_platinum_diskon',
        'reseller_platinum_threshold',
        'reseller_purge_days',
        'reseller_silver_diskon',
        'reseller_silver_threshold',
        'reseller_window_months',
        'tier_gold_threshold',
        'tier_platinum_threshold',
        'tier_silver_threshold',
        'tier_window_months',
        'turnstile_required',
        'unblock_grace_days',
        'url_facebook',
        'url_instagram',
        'url_shopee',
        'url_threads',
        'url_toco',
        'url_whatsapp',
        'url_x',
        'view_limit',
        'wa_admin',
        'watermark_pattern',
        'watermark_text',
    ];

    public function index(): View
    {
        $this->ensureDefaultSettings();

        return view('admin.settings.index', [
            'groups' => Setting::orderBy('group')->orderBy('key')->get()->groupBy('group'),
            'rateLastChange' => $this->rateLastChange(),
        ]);
    }

    public function update(Request $request): RedirectResponse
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

        $unknownKeys = array_diff(array_keys($input), self::VALID_KEYS);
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

        return redirect()->route('office.settings.index')->with('status', 'Settings disimpan.');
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
     */
    private function ensureDefaultSettings(): void
    {
        $defaults = [
            // ── Harga & Pengiriman (DS 15.1) ──
            ['key' => 'rate_rmb_idr',               'group' => 'pricing',  'type' => 'string', 'value' => '3000',      'description' => 'Rate RMB ke IDR'],
            ['key' => 'profit_percent',              'group' => 'pricing',  'type' => 'string', 'value' => '11',        'description' => 'Profit persen'],
            ['key' => 'ongkir_cn_btm_per_kg',        'group' => 'pricing',  'type' => 'string', 'value' => '25000',     'description' => 'Ongkir CN ke Batam per kg'],
            ['key' => 'ongkir_btm_jkt_per_kg',       'group' => 'pricing',  'type' => 'string', 'value' => '60000',     'description' => 'Ongkir Batam ke Jakarta per kg'],
            ['key' => 'default_weight_gram',         'group' => 'pricing',  'type' => 'string', 'value' => '0',         'description' => 'Default berat produk gram'],
            ['key' => 'fee_toco_fp',                 'group' => 'pricing',  'type' => 'string', 'value' => '1',         'description' => 'Fee Toco FP'],
            ['key' => 'fee_toco_dp',                 'group' => 'pricing',  'type' => 'string', 'value' => '0',         'description' => 'Fee Toco DP'],
            ['key' => 'fee_shopee_fp',               'group' => 'pricing',  'type' => 'string', 'value' => '2000',      'description' => 'Fee Shopee FP'],
            ['key' => 'fee_shopee_dp',               'group' => 'pricing',  'type' => 'string', 'value' => '30.3',      'description' => 'Fee Shopee DP persen'],
            ['key' => 'fee_qris_percent',            'group' => 'pricing',  'type' => 'string', 'value' => '0.03',      'description' => 'Fee QRIS persen'],
            ['key' => 'qris_threshold',              'group' => 'pricing',  'type' => 'string', 'value' => '500000',    'description' => 'Threshold QRIS'],
            ['key' => 'dp_minimum_percent',          'group' => 'pricing',  'type' => 'string', 'value' => '50',        'description' => 'DP minimum persen'],

            // ── Email (DS 15.2) ──
            ['key' => 'pause_customer_emails',       'group' => 'email',    'type' => 'bool',   'value' => '0',         'description' => 'Stop kirim email ke customer'],
            ['key' => 'email_stop_reason',           'group' => 'email',    'type' => 'string', 'value' => '',          'description' => 'Alasan stop email'],
            ['key' => 'email_security',              'group' => 'email',    'type' => 'string', 'value' => 'security@mercatoria.id',     'description' => 'Email keamanan'],
            ['key' => 'email_notification',          'group' => 'email',    'type' => 'string', 'value' => 'info@mercatoria.id',         'description' => 'Email notifikasi sistem'],
            ['key' => 'email_cs',                    'group' => 'email',    'type' => 'string', 'value' => 'cs@mercatoria.id',           'description' => 'Email customer service'],
            ['key' => 'notif_admin_bukti_bayar',     'group' => 'email',    'type' => 'bool',   'value' => '1',         'description' => 'Notif admin bukti bayar'],

            // ── Security / Watermark (DS 15.3) ──
            ['key' => 'watermark_text',              'group' => 'security', 'type' => 'string', 'value' => 'MERCATORIA · mercatoria.id', 'description' => 'Teks watermark'],
            ['key' => 'watermark_pattern',           'group' => 'security', 'type' => 'string', 'value' => 'diagonal_tiled',             'description' => 'Pola watermark'],
            ['key' => 'heavy_watermark',             'group' => 'security', 'type' => 'bool',   'value' => '0',         'description' => 'Heavy watermark jika URL dibuka langsung'],
            // Verifikasi Setting::where('key','turnstile_required')->value('value') === '0' (string)
            // SEBELUM hapus TURNSTILE_REQUIRED dari .env. Row ada dengan value='1' = belum tersimpan.
            ['key' => 'turnstile_required',          'group' => 'security', 'type' => 'bool',   'value' => '1',         'description' => 'Wajib Turnstile di production'],

            // ── Security / Crawler (PRD 8.8) ──
            ['key' => 'bot_verify_dns',              'group' => 'security', 'type' => 'bool',   'value' => '1',         'description' => 'Verifikasi crawler mesin pencari lewat reverse + forward DNS'],
            ['key' => 'bot_whitelist_search',        'group' => 'security', 'type' => 'bool',   'value' => '1',         'description' => 'Izinkan bot mesin pencari membaca katalog'],
            ['key' => 'bot_whitelist_ai',            'group' => 'security', 'type' => 'bool',   'value' => '1',         'description' => 'Izinkan bot AI membaca katalog'],
            ['key' => 'bot_whitelist_social',        'group' => 'security', 'type' => 'bool',   'value' => '1',         'description' => 'Izinkan bot sosial membuat pratinjau tautan'],

            // ── SEO ──
            ['key' => 'seo_home_title',              'group' => 'seo',      'type' => 'string', 'value' => 'MERCATORIA', 'description' => 'Judul beranda (title tag hasil pencarian)'],
            ['key' => 'seo_home_description',        'group' => 'seo',      'type' => 'string', 'value' => 'MERCATORIA — merchandise resmi IP favoritmu dibeli dari toko Tiongkok dengan harga final dalam Rupiah (ongkir & bea termasuk), dikirim sampai Indonesia.', 'description' => 'Meta description beranda (ideal 120–160 karakter)'],
            ['key' => 'seo_robots_extra',            'group' => 'seo',      'type' => 'text',   'value' => '',          'description' => 'Baris tambahan robots.txt — satu "Disallow: /path" atau "Allow: /path" per baris'],
            ['key' => 'ga4_measurement_id',          'group' => 'seo',      'type' => 'string', 'value' => '',          'description' => 'Google Analytics 4 Measurement ID'],
            ['key' => 'ga4_api_secret',              'group' => 'seo',      'type' => 'string', 'value' => '',          'description' => 'GA4 API Secret (Measurement Protocol event cron)'],

            // ── Promo bar atas (tampil di semua halaman user) ──
            ['key' => 'promo_text',                  'group' => 'display',  'type' => 'string', 'value' => 'Gunakan kode promo', 'description' => 'Teks promo bar (kosong = bar disembunyikan)'],
            ['key' => 'promo_code',                  'group' => 'display',  'type' => 'string', 'value' => 'NEWWEB',   'description' => 'Kode promo yang ditampilkan'],
            ['key' => 'promo_discount',              'group' => 'display',  'type' => 'int',    'value' => '25000',    'description' => 'Nominal potongan promo, 0 = tidak ditampilkan'],
            ['key' => 'promo_min_spend',             'group' => 'display',  'type' => 'int',    'value' => '150000',  'description' => 'Minimal belanja promo, 0 = tidak ditampilkan'],

            // ── Hero slider ──
            ['key' => 'slider_rotate_seconds',       'group' => 'display',  'type' => 'int',    'value' => '5',         'description' => 'Interval auto-rotate slider hero'],

            // ── Cart ──
            ['key' => 'cart_abandoned_hours',        'group' => 'user',     'type' => 'int',    'value' => '24',        'description' => 'Batas jam keranjang dianggap ditinggalkan'],

            // ── pricing (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'price_rounding', 'group' => 'pricing', 'type' => 'int', 'value' => '5000', 'description' => 'Pembulatan harga ke kelipatan (hanya di harga item/varian).'],
            ['key' => 'payment_deadline_hours', 'group' => 'pricing', 'type' => 'int', 'value' => '24', 'description' => 'Batas upload bukti bayar dalam jam (PRD 17.10: 24 jam).'],

            // ── coin (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'coin_referral_referrer', 'group' => 'coin', 'type' => 'int', 'value' => '3000', 'description' => 'Koin untuk referrer saat referee selesai order pertama.'],
            ['key' => 'coin_referral_referrer_monthly_cap', 'group' => 'coin', 'type' => 'int', 'value' => '20', 'description' => 'Maks bonus referrer per bulan (anti farming multi-akun; 0 = tanpa batas).'],
            ['key' => 'coin_referral_referee', 'group' => 'coin', 'type' => 'int', 'value' => '1000', 'description' => 'Koin untuk referee saat pembayaran pertama terverifikasi.'],
            ['key' => 'coin_order_percent', 'group' => 'coin', 'type' => 'int', 'value' => '1', 'description' => 'Koin dari order selesai, persen dari total transaksi.'],
            ['key' => 'coin_share', 'group' => 'coin', 'type' => 'int', 'value' => '5', 'description' => 'Koin share link produk per IP unik.'],
            ['key' => 'coin_share_daily_cap', 'group' => 'coin', 'type' => 'int', 'value' => '100', 'description' => 'Maks event koin share per pemilik kode per hari (anti farming IP).'],
            ['key' => 'coin_max_discount_percent', 'group' => 'coin', 'type' => 'int', 'value' => '5', 'description' => 'Maksimal diskon koin per transaksi.'],
            ['key' => 'coin_expiry_days', 'group' => 'coin', 'type' => 'int', 'value' => '365', 'description' => 'Masa berlaku koin.'],
            ['key' => 'coin_birthday_bonus', 'group' => 'coin', 'type' => 'int', 'value' => '5000', 'description' => 'Bonus koin ulang tahun.'],

            // ── user (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'auto_delete_crush_days', 'group' => 'user', 'type' => 'int', 'value' => '30', 'description' => 'Auto-delete akun Crush tanpa transaksi.'],
            ['key' => 'view_limit', 'group' => 'user', 'type' => 'int', 'value' => '10', 'description' => 'View limit detail produk untuk Crush/Ex/ONS.'],
            ['key' => 'email_verification_hours', 'group' => 'user', 'type' => 'int', 'value' => '24', 'description' => 'Masa berlaku link verifikasi email.'],
            ['key' => 'cart_reminder_minutes', 'group' => 'user', 'type' => 'int', 'value' => '30', 'description' => 'Interval pengingat keranjang.'],
            ['key' => 'unblock_grace_days', 'group' => 'user', 'type' => 'int', 'value' => '7', 'description' => 'Grace period setelah unblock.'],
            ['key' => 'state_threshold_ex_days', 'group' => 'user', 'type' => 'int', 'value' => '30', 'description' => 'Ambang transisi ke Ex (hari sejak pesanan terakhir keputus).'],
            ['key' => 'state_threshold_ons_days', 'group' => 'user', 'type' => 'int', 'value' => '60', 'description' => 'Ambang transisi ke Blocked (hari sejak pesanan terakhir keputus).'],
            ['key' => 'state_notify_h7_enabled', 'group' => 'user', 'type' => 'bool', 'value' => '1', 'description' => 'Notifikasi H-7 sebelum state berubah.'],

            // ── security (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'login_rate_limit_per_minute', 'group' => 'security', 'type' => 'int', 'value' => '5', 'description' => 'Rate limit percobaan login (per menit).'],
            ['key' => 'login_lockout_minutes', 'group' => 'security', 'type' => 'int', 'value' => '15', 'description' => 'Durasi lockout setelah 5 kali gagal login (menit).'],
            ['key' => 'forever_delete_enabled', 'group' => 'security', 'type' => 'bool', 'value' => '1', 'description' => 'Aksi Forever Delete untuk user di spammer list.'],
            ['key' => 'share_restrict_id_only', 'group' => 'security', 'type' => 'bool', 'value' => '1', 'description' => 'Batas koin share produk hanya untuk IP Indonesia.'],
            ['key' => 'image_watermark_enabled', 'group' => 'security', 'type' => 'bool', 'value' => '1', 'description' => 'Tanamkan watermark MERCATORIA.ID otomatis pada foto produk, varian, dan deskripsi panjang.'],
            ['key' => 'image_watermark_opacity', 'group' => 'security', 'type' => 'int', 'value' => '25', 'description' => 'Tingkat ketebalan watermark foto (10 - 80%). Default 25%.'],
            ['key' => 'log_retention_days', 'group' => 'security', 'type' => 'int', 'value' => '3', 'description' => 'Retensi activity / auth / admin log (hari).'],

            // ── tier (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'tier_window_months', 'group' => 'tier', 'type' => 'int', 'value' => '12', 'description' => 'Panjang window bergulir tier (bulan) — AMANDEMEN v4.19.'],
            ['key' => 'tier_silver_threshold', 'group' => 'tier', 'type' => 'int', 'value' => '1000000', 'description' => 'Batas belanja (window) MVP Silver — reward pertama mulai di sini.'],
            ['key' => 'tier_gold_threshold', 'group' => 'tier', 'type' => 'int', 'value' => '2000000', 'description' => 'Batas belanja (window) MVP Gold.'],
            ['key' => 'tier_platinum_threshold', 'group' => 'tier', 'type' => 'int', 'value' => '5000000', 'description' => 'Batas belanja (window) MVP Platinum.'],
            ['key' => 'reward_birthday_silver', 'group' => 'tier', 'type' => 'int', 'value' => '15000', 'description' => 'Nominal voucher ulang tahun customer tier Silver (0 = nonaktif).'],
            ['key' => 'reward_birthday_gold', 'group' => 'tier', 'type' => 'int', 'value' => '25000', 'description' => 'Nominal voucher ulang tahun customer tier Gold (0 = nonaktif).'],
            ['key' => 'reward_birthday_platinum', 'group' => 'tier', 'type' => 'int', 'value' => '50000', 'description' => 'Nominal voucher ulang tahun customer tier Platinum (0 = nonaktif).'],
            ['key' => 'reward_thanks_platinum', 'group' => 'tier', 'type' => 'int', 'value' => '75000', 'description' => 'Nominal voucher terima kasih tahunan Platinum (0 = nonaktif).'],
            ['key' => 'reward_anniversary_gold', 'group' => 'tier', 'type' => 'int', 'value' => '25000', 'description' => 'Nominal voucher ulang tahun Mercatoria (14 Oktober) tier Gold (0 = nonaktif).'],
            ['key' => 'reward_anniversary_platinum', 'group' => 'tier', 'type' => 'int', 'value' => '50000', 'description' => 'Nominal voucher ulang tahun Mercatoria (14 Oktober) tier Platinum (0 = nonaktif).'],
            ['key' => 'reward_min_belanja_silver', 'group' => 'tier', 'type' => 'int', 'value' => '100000', 'description' => 'Min. belanja voucher reward tier Silver.'],

            // ── reseller (PRD §52 v4.21 — paritas dengan SettingsSeeder) ──
            ['key' => 'reseller_window_months', 'group' => 'reseller', 'type' => 'int', 'value' => '12', 'description' => 'Panjang window bergulir tier reseller (bulan).'],
            ['key' => 'reseller_classic_threshold', 'group' => 'reseller', 'type' => 'int', 'value' => '0', 'description' => 'Min. belanja (window) Sócio Classic — 0 = identitas semua Sócio aktif (tanpa diskon).'],
            ['key' => 'reseller_classic_diskon', 'group' => 'reseller', 'type' => 'string', 'value' => '0', 'description' => 'Potongan harga Sócio Classic (%) — default 0 (identitas; naik tier = belanja) — wajib di bawah profit_percent.'],
            ['key' => 'reseller_silver_threshold', 'group' => 'reseller', 'type' => 'int', 'value' => '500000', 'description' => 'Min. belanja (window) Sócio Silver — order pertama 500rb yang masuk proses sudah naik ke Silver.'],
            ['key' => 'reseller_silver_diskon', 'group' => 'reseller', 'type' => 'string', 'value' => '2', 'description' => 'Potongan harga Sócio Silver (%) — wajib di bawah profit_percent.'],
            ['key' => 'reseller_gold_threshold', 'group' => 'reseller', 'type' => 'int', 'value' => '2000000', 'description' => 'Min. belanja (window) Sócio Gold.'],
            ['key' => 'reseller_gold_diskon', 'group' => 'reseller', 'type' => 'string', 'value' => '3', 'description' => 'Potongan harga Sócio Gold (%) — wajib di bawah profit_percent.'],
            ['key' => 'reseller_platinum_threshold', 'group' => 'reseller', 'type' => 'int', 'value' => '5000000', 'description' => 'Min. belanja (window) Sócio Platinum.'],
            ['key' => 'reseller_platinum_diskon', 'group' => 'reseller', 'type' => 'string', 'value' => '5', 'description' => 'Potongan harga Sócio Platinum (%) — wajib di bawah profit_percent.'],
            ['key' => 'reseller_purge_days', 'group' => 'reseller', 'type' => 'int', 'value' => '14', 'description' => 'Hari sejak daftar reseller tanpa order sama sekali sebelum purge PERMANEN — setiap purge dihitung; 3x = spammer permanen (0 = nonaktif).'],
            ['key' => 'reward_min_belanja_gold', 'group' => 'tier', 'type' => 'int', 'value' => '200000', 'description' => 'Min. belanja voucher reward tier Gold.'],
            ['key' => 'reward_min_belanja_platinum', 'group' => 'tier', 'type' => 'int', 'value' => '300000', 'description' => 'Min. belanja voucher reward tier Platinum.'],
            ['key' => 'reward_expiry_days', 'group' => 'tier', 'type' => 'int', 'value' => '60', 'description' => 'Masa berlaku voucher reward tier (hari).'],

            // ── penalty (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'late_penalty_per_day', 'group' => 'penalty', 'type' => 'int', 'value' => '1000', 'description' => 'Denda keterlambatan CO per hari (flat, IDR).'],
            ['key' => 'late_penalty_pay_hours', 'group' => 'penalty', 'type' => 'int', 'value' => '24', 'description' => 'Batas bayar denda setelah Buka Kunci.'],
            ['key' => 'late_penalty_max_days', 'group' => 'penalty', 'type' => 'int', 'value' => '30', 'description' => 'Batas hari denda sebelum Hangus Permanen otomatis (barang dilelang, tidak bisa direfund). 0 = nonaktif.'],
            ['key' => 'late_penalty_pickup_days', 'group' => 'penalty', 'type' => 'int', 'value' => '7', 'description' => 'Timer CO setelah denda lunas.'],

            // ── email (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            // ── notification (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'bell_polling_seconds', 'group' => 'notification', 'type' => 'int', 'value' => '60', 'description' => 'Interval polling bell.'],
            ['key' => 'bell_dropdown_limit', 'group' => 'notification', 'type' => 'int', 'value' => '10', 'description' => 'Maksimal item dropdown bell.'],
            ['key' => 'bell_retention_days', 'group' => 'notification', 'type' => 'int', 'value' => '30', 'description' => 'Retensi notifikasi bell (hari). PRD 41.1: 30 hari.'],
            ['key' => 'bell_per_page', 'group' => 'notification', 'type' => 'int', 'value' => '20', 'description' => 'Jumlah notifikasi per halaman.'],

            // ── order (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'auto_delete_payment_proof', 'group' => 'order', 'type' => 'bool', 'value' => '1', 'description' => 'Auto-delete file bukti transfer (Selesai/Refunded/Hangus).'],
            ['key' => 'customer_note_max_chars', 'group' => 'order', 'type' => 'int', 'value' => '500', 'description' => 'Maksimal karakter Catatan Pembelian.'],
            ['key' => 'invoice_prefix', 'group' => 'order', 'type' => 'string', 'value' => 'INV-MER', 'description' => 'Prefix nomor invoice.'],
            ['key' => 'invoice_watermark_enabled', 'group' => 'order', 'type' => 'bool', 'value' => '1', 'description' => 'Tampilkan watermark MERCATORIA di invoice & packing list.'],

            // ── display (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'catalog_per_page', 'group' => 'display', 'type' => 'int', 'value' => '30', 'description' => 'Pagination katalog per halaman.'],
            ['key' => 'footer_position', 'group' => 'display', 'type' => 'string', 'value' => 'bottom', 'description' => 'Posisi footer (bottom/top).'],
            ['key' => 'related_products_count', 'group' => 'display', 'type' => 'int', 'value' => '6', 'description' => 'Jumlah produk terkait.'],
            ['key' => 'best_offers_count', 'group' => 'display', 'type' => 'int', 'value' => '5', 'description' => 'Jumlah Penawaran Terbaik.'],

            // ── social (tambahan ensureDefaultSettings — paritas dengan SettingsSeeder) ──
            ['key' => 'url_toco', 'group' => 'social', 'type' => 'string', 'value' => '#', 'description' => 'Link marketplace Toco.'],
            ['key' => 'url_shopee', 'group' => 'social', 'type' => 'string', 'value' => '#', 'description' => 'Link marketplace Shopee.'],
            ['key' => 'url_instagram', 'group' => 'social', 'type' => 'string', 'value' => '#', 'description' => 'Link Instagram.'],
            ['key' => 'url_facebook', 'group' => 'social', 'type' => 'string', 'value' => '#', 'description' => 'Link Facebook.'],
            ['key' => 'url_x', 'group' => 'social', 'type' => 'string', 'value' => '#', 'description' => 'Link X (Twitter).'],
            ['key' => 'url_threads', 'group' => 'social', 'type' => 'string', 'value' => '#', 'description' => 'Link Threads.'],
            ['key' => 'url_whatsapp', 'group' => 'social', 'type' => 'string', 'value' => '#', 'description' => 'Link WhatsApp (ikon sosmed di navbar & footer).'],
            ['key' => 'wa_admin', 'group' => 'social', 'type' => 'string', 'value' => '', 'description' => 'Nomor WA admin untuk tombol chat di beranda (62xxx).'],
        ];

        foreach ($defaults as $d) {
            Setting::firstOrCreate(
                ['key' => $d['key']],
                [
                    'value' => $d['value'],
                    'type' => $d['type'],
                    'group' => $d['group'],
                    'description' => $d['description'],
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
        ];

        // Numeric umum (tanpa overlap dengan percentKeys).
        $numericKeys = [
            'ongkir_cn_btm_per_kg', 'ongkir_btm_jkt_per_kg', 'ongkir_btm_jkt_factor',
            'default_weight_gram', 'fee_toco_fp', 'fee_toco_dp',
            'fee_shopee_fp',
            'qris_threshold',
            'promo_min_spend',
            'promo_discount',
            'reseller_classic_diskon', 'reseller_silver_diskon', 'reseller_gold_diskon', 'reseller_platinum_diskon',
        ];

        $boolKeys = [
            'pause_customer_emails', 'notif_admin_bukti_bayar',
            'image_watermark_enabled', 'heavy_watermark', 'invoice_watermark_enabled', 'turnstile_required',
            'bot_verify_dns',
            'bot_whitelist_search', 'bot_whitelist_ai', 'bot_whitelist_social',
            'share_restrict_id_only', 'forever_delete_enabled',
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
                $key === 'slider_rotate_seconds' => ['required', 'integer', 'min:1', 'max:300'],
                $key === 'footer_position' => ['required', 'in:bottom,top'],
                // Keamanan auth: lockout 0 menit = lockout mati (LoginRequest::lockoutSeconds).
                // Tenggat bayar 0 jam = hangus seketika. Angka 0 di sini bukan pilihan sah.
                in_array($key, ['late_penalty_pay_hours', 'late_penalty_pickup_days', 'log_retention_days', 'auto_delete_crush_days', 'login_rate_limit_per_minute', 'login_lockout_minutes', 'email_verification_hours', 'payment_deadline_hours', 'bell_polling_seconds', 'bell_per_page', 'bell_dropdown_limit', 'bell_retention_days']) => ['required', 'integer', 'min:1'],
                in_array($key, ['best_offers_count', 'related_products_count']) => ['required', 'integer', 'min:0', 'max:50'],
                in_array($key, ['late_penalty_per_day', 'late_penalty_max_days', 'coin_birthday_bonus', 'reward_anniversary_gold', 'reward_anniversary_platinum', 'reward_birthday_silver', 'reward_birthday_gold', 'reward_birthday_platinum', 'reward_thanks_platinum', 'reward_min_belanja_silver', 'reward_min_belanja_gold', 'reward_min_belanja_platinum', 'reward_expiry_days', 'tier_silver_threshold', 'tier_gold_threshold', 'tier_platinum_threshold', 'tier_window_months']) => ['required', 'integer', 'min:0'],

                // Numeric / price fields (tanpa overlap)
                in_array($key, $numericKeys) => ['required', 'numeric', 'min:0'],

                // Email fields
                in_array($key, $emailKeys) => ['nullable', 'email', 'max:255'],

                // Watermark pattern
                $key === 'watermark_pattern' => ['nullable', 'string', 'in:diagonal_tiled,center,bottom_right,corner_4'],

                // Email stop reason (textarea)
                $key === 'email_stop_reason' => ['nullable', 'string', 'max:1000'],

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
            str_starts_with($key, 'dp_') => 'pricing',

            str_starts_with($key, 'email_'), str_starts_with($key, 'notif_'),
            $key === 'pause_customer_emails' => 'email',

            str_starts_with($key, 'watermark_'),
            str_starts_with($key, 'image_watermark'), $key === 'heavy_watermark' => 'security',

            str_starts_with($key, 'ga4_') => 'seo',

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
