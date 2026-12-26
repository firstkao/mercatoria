<?php

namespace App\Services\Setting;

/**
 * Katalog tunggal seluruh setting aplikasi (sumber kebenaran satu-satunya).
 *
 * Dipakai oleh:
 *  - SettingsSeeder (mengisi/memperbarui DB saat migrate:fresh --seed),
 *  - SettingsController::ensureDefaultSettings() (jaring pengaman runtime,
 *    firstOrCreate — tidak menimpa nilai yang sudah diubah admin),
 *  - SettingsController::update() (daftar key yang sah di form Settings).
 *
 * Sebelumnya daftar ini dijaga ganda di SettingsSeeder dan SettingsController
 * dengan sinkronisasi manual (komentar "paritas dengan SettingsSeeder") dan
 * sempat saling mundur: 14 key hanya ada di controller, 1 hanya di seeder,
 * dan tipe 10 key numerik berbeda. Sekarang cukup edit file ini.
 */
final class SettingsCatalog
{
    /**
     * Default pengaturan sesuai PRD Section 23 (+ amandemen & skema DB).
     *
     * @var array<int, array{key: string, value: string, type: string, group: string, description: string}>
     */
    public const SETTINGS = [
        // Pricing & shipping
        ['key' => 'rate_rmb_idr', 'value' => '3000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Kurs RMB ke Rupiah.'],
        ['key' => 'profit_percent', 'value' => '11', 'type' => 'int', 'group' => 'pricing', 'description' => 'Margin keuntungan (%).'],
        ['key' => 'ongkir_cn_btm_per_kg', 'value' => '25000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Ongkir China → Batam per kg.'],
        ['key' => 'ongkir_btm_jkt_per_kg', 'value' => '60000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Ongkir Batam → Jakarta per kg.'],
        ['key' => 'ongkir_btm_jkt_factor', 'value' => '0.5', 'type' => 'string', 'group' => 'pricing', 'description' => 'Faktor ongkir Batam → Jakarta (0,5 = setengah tarif).'],
        ['key' => 'default_weight_gram', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'Berat default produk (gram). 0 = wajib input manual.'],

        // Kurir & ongkir otomatis (RajaOngkir). API key TIDAK disimpan di sini —
        // kredensial tetap di .env (RAJAONGKIR_API_KEY) supaya tidak ikut
        // terekspos lewat halaman Settings atau log perubahan admin.
        ['key' => 'shipping_free_min_total', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'Minimal belanja untuk gratis ongkir. 0 = tidak ada.'],
        // Asuransi pengiriman: wajib, ditagih sebagai baris terpisah dari ongkir.
        ['key' => 'insurance_percent', 'value' => '0.2', 'type' => 'string', 'group' => 'pricing', 'description' => 'Premi asuransi pengiriman (%). 0 = tanpa premi.'],
        ['key' => 'insurance_min_cost', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'Premi asuransi minimum (Rp). 0 = tanpa minimum.'],
        ['key' => 'price_rounding', 'value' => '5000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Pembulatan harga (Rp).'],
        ['key' => 'fee_toco_fp', 'value' => '1', 'type' => 'int', 'group' => 'pricing', 'description' => 'Fee Toco (bayar penuh).'],
        ['key' => 'fee_toco_dp', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'Fee Toco (DP).'],
        ['key' => 'fee_shopee_fp', 'value' => '2000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Fee Shopee (bayar penuh).'],
        ['key' => 'fee_shopee_dp', 'value' => '30.3', 'type' => 'string', 'group' => 'pricing', 'description' => 'Fee Shopee (DP, %).'],
        ['key' => 'fee_qris_percent', 'value' => '0.03', 'type' => 'string', 'group' => 'pricing', 'description' => 'Fee QRIS (%).'],
        ['key' => 'qris_threshold', 'value' => '500000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Batas QRIS tanpa fee (Rp).'],
        ['key' => 'dp_minimum_percent', 'value' => '50', 'type' => 'int', 'group' => 'pricing', 'description' => 'DP minimum (%).'],
        ['key' => 'payment_deadline_hours', 'value' => '24', 'type' => 'int', 'group' => 'pricing', 'description' => 'Batas upload bukti bayar (jam).'],

        // Coin & referral
        ['key' => 'coin_referral_referrer', 'value' => '3000', 'type' => 'int', 'group' => 'coin', 'description' =>  'Koin referrer (order pertama referee).'],
        ['key' => 'coin_referral_referrer_monthly_cap', 'value' => '20', 'type' => 'int', 'group' => 'coin', 'description' =>  'Maks bonus referrer/bulan. 0 = tanpa batas.'],
        ['key' => 'coin_referral_referee', 'value' => '1000', 'type' => 'int', 'group' => 'coin', 'description' =>  'Koin referee (pembayaran pertama).'],
        ['key' => 'coin_order_percent', 'value' => '1', 'type' => 'int', 'group' => 'coin', 'description' =>  'Koin dari order selesai (%).'],
        ['key' => 'coin_share', 'value' => '5', 'type' => 'int', 'group' => 'coin', 'description' =>  'Koin share link produk.'],
        ['key' => 'coin_share_daily_cap', 'value' => '100', 'type' => 'int', 'group' => 'coin', 'description' =>  'Maks share koin/hari.'],
        ['key' => 'coin_max_discount_percent', 'value' => '5', 'type' => 'int', 'group' => 'coin', 'description' =>  'Maks diskon koin/transaksi (%).'],
        ['key' => 'coin_expiry_days', 'value' => '365', 'type' => 'int', 'group' => 'coin', 'description' =>  'Masa berlaku koin (hari).'],
        ['key' => 'coin_birthday_bonus', 'value' => '5000', 'type' => 'int', 'group' => 'coin', 'description' => 'Bonus koin ulang tahun.'],

        // User lifecycle & state
        ['key' => 'auto_delete_crush_days', 'value' => '30', 'type' => 'int', 'group' => 'user', 'description' => 'Auto-delete akun Crush tanpa transaksi.'],
        ['key' => 'view_limit', 'value' => '10', 'type' => 'int', 'group' => 'user', 'description' => 'View limit detail produk untuk Crush/Ex/ONS.'],
        ['key' => 'email_verification_hours', 'value' => '24', 'type' => 'int', 'group' => 'user', 'description' => 'Masa berlaku link verifikasi email.'],
        ['key' => 'cart_abandoned_hours', 'value' => '24', 'type' => 'int', 'group' => 'user', 'description' => 'Batas jam keranjang dianggap ditinggalkan.'],
        ['key' => 'unblock_grace_days', 'value' => '7', 'type' => 'int', 'group' => 'user', 'description' => 'Grace period setelah unblock.'],
        ['key' => 'state_threshold_ex_days', 'value' => '30', 'type' => 'int', 'group' => 'user', 'description' => 'Ambang transisi ke Ex (hari sejak pesanan terakhir keputus).'],
        ['key' => 'state_threshold_ons_days', 'value' => '60', 'type' => 'int', 'group' => 'user', 'description' => 'Ambang transisi ke Blocked (hari sejak pesanan terakhir keputus).'],
        ['key' => 'state_notify_h7_enabled', 'value' => '1', 'type' => 'bool', 'group' => 'user', 'description' => 'Notifikasi H-7 sebelum state berubah.'],

        // Security & bot protection
        ['key' => 'login_rate_limit_per_minute', 'value' => '5', 'type' => 'int', 'group' => 'security', 'description' => 'Rate limit percobaan login (per menit).'],
        ['key' => 'login_lockout_minutes', 'value' => '15', 'type' => 'int', 'group' => 'security', 'description' => 'Durasi lockout setelah 5 kali gagal login (menit).'],
        ['key' => 'forever_delete_enabled', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Aksi Forever Delete untuk user di spammer list.'],
        ['key' => 'bot_whitelist_search', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Whitelist bot search engine.'],
        ['key' => 'bot_whitelist_ai', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Whitelist bot AI.'],
        ['key' => 'bot_whitelist_social', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Whitelist bot social preview.'],
        ['key' => 'bot_verify_dns', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Verifikasi crawler mesin pencari lewat reverse + forward DNS.'],
        ['key' => 'share_restrict_id_only', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Batas koin share produk hanya untuk IP Indonesia.'],
        ['key' => 'image_watermark_enabled', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' =>  'Watermark otomatis pada foto produk.'],
        ['key' => 'image_watermark_opacity', 'value' => '25', 'type' => 'int', 'group' => 'security', 'description' => 'Tingkat ketebalan watermark foto (10 - 80%). Default 25%.'],
        ['key' => 'log_retention_days', 'value' => '3', 'type' => 'int', 'group' => 'security', 'description' => 'Retensi activity / auth / admin log (hari).'],
        ['key' => 'heavy_watermark', 'value' => '0', 'type' => 'bool', 'group' => 'security', 'description' => 'Ganti gambar dengan decoy bila URL dibuka langsung di tab baru.'],
        ['key' => 'turnstile_required', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Wajib Turnstile di production (env TURNSTILE_REQUIRED menang atas nilai ini).'],
        ['key' => 'watermark_text', 'value' => 'MERCATORIA · mercatoria.id', 'type' => 'string', 'group' => 'security', 'description' =>  'Teks watermark gambar.'],
        ['key' => 'watermark_pattern', 'value' => 'diagonal_tiled', 'type' => 'string', 'group' => 'security', 'description' => 'Pola watermark gambar (mis. diagonal_tiled).'],

        // CRM win-back (keputusan desain: pelanggan pasif diemail biar mampir lagi)
        ['key' => 'winback_days', 'value' => '90', 'type' => 'int', 'group' => 'crm', 'description' =>  'Hari tanpa pesanan sebelum email win-back.'],
        ['key' => 'winback_repeat_days', 'value' => '60', 'type' => 'int', 'group' => 'crm', 'description' => 'Jeda minimum antar email win-back ke pelanggan yang sama (anti-spam).'],
        ['key' => 'game_update_days', 'value' => '7', 'type' => 'int', 'group' => 'crm', 'description' =>  'Jendela email update katalog (hari).'],

        // Tier pembeli (PRD 23)
        ['key' => 'tier_window_months', 'value' => '12', 'type' => 'int', 'group' => 'tier', 'description' =>  'Panjang window tier (bulan).'],
        ['key' => 'tier_silver_threshold', 'value' => '1000000', 'type' => 'int', 'group' => 'tier', 'description' => 'Batas belanja (window) MVP Silver — reward pertama mulai di sini.'],
        ['key' => 'tier_gold_threshold', 'value' => '2000000', 'type' => 'int', 'group' => 'tier', 'description' => 'Batas belanja (window) MVP Gold.'],
        ['key' => 'tier_platinum_threshold', 'value' => '5000000', 'type' => 'int', 'group' => 'tier', 'description' => 'Batas belanja (window) MVP Platinum.'],
        ['key' => 'reward_birthday_silver', 'value' => '15000', 'type' => 'int', 'group' => 'tier', 'description' => 'Nominal voucher ulang tahun customer tier Silver (0 = nonaktif).'],
        ['key' => 'reward_birthday_gold', 'value' => '25000', 'type' => 'int', 'group' => 'tier', 'description' => 'Nominal voucher ulang tahun customer tier Gold (0 = nonaktif).'],
        ['key' => 'reward_birthday_platinum', 'value' => '50000', 'type' => 'int', 'group' => 'tier', 'description' => 'Nominal voucher ulang tahun customer tier Platinum (0 = nonaktif).'],
        ['key' => 'reward_thanks_platinum', 'value' => '75000', 'type' => 'int', 'group' => 'tier', 'description' => 'Nominal voucher terima kasih tahunan Platinum (0 = nonaktif).'],
        ['key' => 'reward_anniversary_gold', 'value' => '25000', 'type' => 'int', 'group' => 'tier', 'description' => 'Nominal voucher ulang tahun Mercatoria (14 Oktober) tier Gold (0 = nonaktif).'],
        ['key' => 'reward_anniversary_platinum', 'value' => '50000', 'type' => 'int', 'group' => 'tier', 'description' => 'Nominal voucher ulang tahun Mercatoria (14 Oktober) tier Platinum (0 = nonaktif).'],
        ['key' => 'reward_min_belanja_silver', 'value' => '100000', 'type' => 'int', 'group' => 'tier', 'description' => 'Min. belanja voucher reward tier Silver.'],
        ['key' => 'reward_min_belanja_gold', 'value' => '200000', 'type' => 'int', 'group' => 'tier', 'description' => 'Min. belanja voucher reward tier Gold.'],
        ['key' => 'reward_min_belanja_platinum', 'value' => '300000', 'type' => 'int', 'group' => 'tier', 'description' => 'Min. belanja voucher reward tier Platinum.'],
        ['key' => 'reward_expiry_days', 'value' => '60', 'type' => 'int', 'group' => 'tier', 'description' => 'Masa berlaku voucher reward tier (hari) — wajib berkadaluwarsa.'],

        // Reseller / Sócio (PRD §52 v4.21)
        ['key' => 'reseller_window_months', 'value' => '12', 'type' => 'int', 'group' => 'reseller', 'description' => 'Panjang window bergulir tier reseller (bulan).'],
        ['key' => 'reseller_classic_threshold', 'value' => '0', 'type' => 'int', 'group' => 'reseller', 'description' =>  'Min. belanja Sócio Classic. 0 = tanpa diskon.'],
        ['key' => 'reseller_classic_diskon', 'value' => '0', 'type' => 'string', 'group' => 'reseller', 'description' =>  'Potongan Sócio Classic (%).'],
        ['key' => 'reseller_silver_threshold', 'value' => '500000', 'type' => 'int', 'group' => 'reseller', 'description' =>  'Min. belanja Sócio Silver.'],
        ['key' => 'reseller_silver_diskon', 'value' => '2', 'type' => 'string', 'group' => 'reseller', 'description' => 'Potongan harga Sócio Silver (%) — wajib di bawah profit_percent.'],
        ['key' => 'reseller_gold_threshold', 'value' => '2000000', 'type' => 'int', 'group' => 'reseller', 'description' => 'Min. belanja (window) Sócio Gold.'],
        ['key' => 'reseller_gold_diskon', 'value' => '3', 'type' => 'string', 'group' => 'reseller', 'description' => 'Potongan harga Sócio Gold (%) — wajib di bawah profit_percent.'],
        ['key' => 'reseller_platinum_threshold', 'value' => '5000000', 'type' => 'int', 'group' => 'reseller', 'description' => 'Min. belanja (window) Sócio Platinum.'],
        ['key' => 'reseller_platinum_diskon', 'value' => '5', 'type' => 'string', 'group' => 'reseller', 'description' => 'Potongan harga Sócio Platinum (%) — wajib di bawah profit_percent.'],
        ['key' => 'reseller_purge_days', 'value' => '14', 'type' => 'int', 'group' => 'reseller', 'description' =>  'Hari sejak daftar tanpa order sebelum purge. 0 = nonaktif.'],

        // Penalty & split box
        ['key' => 'late_penalty_per_day', 'value' => '1000', 'type' => 'int', 'group' => 'penalty', 'description' => 'Denda keterlambatan CO per hari (flat, IDR).'],
        ['key' => 'late_penalty_pay_hours', 'value' => '24', 'type' => 'int', 'group' => 'penalty', 'description' => 'Batas bayar denda setelah Buka Kunci.'],
        ['key' => 'late_penalty_max_days', 'value' => '30', 'type' => 'int', 'group' => 'penalty', 'description' =>  'Batas hari denda sebelum hangus permanen. 0 = nonaktif.'],
        ['key' => 'late_penalty_pickup_days', 'value' => '7', 'type' => 'int', 'group' => 'penalty', 'description' => 'Timer CO setelah denda lunas.'],

        // Email
        ['key' => 'pause_customer_emails', 'value' => '0', 'type' => 'bool', 'group' => 'email', 'description' =>  'Stop email ke customer (1 = stop). OTP admin tetap kirim.'],
        ['key' => 'email_stop_reason', 'value' => '', 'type' => 'string', 'group' => 'email', 'description' => 'Alasan penghentian sementara pengiriman email pelanggan (terlihat di panel admin).'],
        // Identitas penuh (pulih 10 Des): mailbox utama shared hosting = cs@, dengan
        // info@ dan security@ sebagai ALIAS miliknya — SMTP login cs@ berhak mengirim
        // dari ketiganya (553 not owned hilang). Konvensi go-live Hostinger Email sama:
        // satu mailbox + dua alias; nilai di sini tidak perlu berubah lagi.
        ['key' => 'email_security', 'value' => 'security@mercatoria.id', 'type' => 'string', 'group' => 'email', 'description' => 'Email keamanan — identitas pengirim (From) OTP dua langkah admin.'],
        ['key' => 'email_notification', 'value' => 'info@mercatoria.id', 'type' => 'string', 'group' => 'email', 'description' =>  'Email notifikasi sistem.'],
        ['key' => 'email_cs', 'value' => 'cs@mercatoria.id', 'type' => 'string', 'group' => 'email', 'description' =>  'Email layanan pelanggan.'],
        ['key' => 'notif_admin_bukti_bayar', 'value' => '1', 'type' => 'bool', 'group' => 'email', 'description' => 'Kirim notifikasi admin saat ada bukti pembayaran baru (1 = aktif).'],

        // Notification (bell)
        ['key' => 'bell_polling_seconds', 'value' => '60', 'type' => 'int', 'group' => 'notification', 'description' => 'Interval polling bell.'],
        ['key' => 'bell_dropdown_limit', 'value' => '10', 'type' => 'int', 'group' => 'notification', 'description' => 'Maksimal item dropdown bell.'],
        ['key' => 'bell_retention_days', 'value' => '30', 'type' => 'int', 'group' => 'notification', 'description' => 'Retensi notifikasi bell (hari). PRD 41.1: 30 hari.'],
        ['key' => 'bell_per_page', 'value' => '20', 'type' => 'int', 'group' => 'notification', 'description' => 'Jumlah notifikasi per halaman.'],

        // Order & product
        ['key' => 'auto_delete_payment_proof', 'value' => '1', 'type' => 'bool', 'group' => 'order', 'description' => 'Auto-delete file bukti transfer (Selesai/Refunded/Hangus).'],
        ['key' => 'customer_note_max_chars', 'value' => '500', 'type' => 'int', 'group' => 'order', 'description' => 'Maksimal karakter Catatan Pembelian.'],
        ['key' => 'invoice_prefix', 'value' => 'INV-MER', 'type' => 'string', 'group' => 'order', 'description' => 'Prefix nomor invoice.'],
        ['key' => 'invoice_watermark_enabled', 'value' => '1', 'type' => 'bool', 'group' => 'order', 'description' => 'Tampilkan watermark MERCATORIA di invoice & packing list.'],

        // Display & storefront
        ['key' => 'catalog_per_page', 'value' => '30', 'type' => 'int', 'group' => 'display', 'description' => 'Pagination katalog per halaman.'],
        ['key' => 'slider_rotate_seconds', 'value' => '5', 'type' => 'int', 'group' => 'display', 'description' => 'Interval auto-rotate slider hero.'],
        ['key' => 'footer_position', 'value' => 'bottom', 'type' => 'string', 'group' => 'display', 'description' => 'Posisi footer (bottom/top).'],
        ['key' => 'related_products_count', 'value' => '6', 'type' => 'int', 'group' => 'display', 'description' => 'Jumlah produk terkait.'],
        ['key' => 'best_offers_count', 'value' => '5', 'type' => 'int', 'group' => 'display', 'description' => 'Jumlah Penawaran Terbaik.'],
        ['key' => 'promo_text', 'value' => 'Gunakan kode promo', 'type' => 'string', 'group' => 'display', 'description' => 'Teks promo bar; kosong = bar disembunyikan.'],
        ['key' => 'promo_code', 'value' => 'NEWWEB', 'type' => 'string', 'group' => 'display', 'description' => 'Kode promo yang ditampilkan pada promo bar.'],
        ['key' => 'promo_discount', 'value' => '25000', 'type' => 'int', 'group' => 'display', 'description' => 'Nominal potongan kode promo (IDR); 0 = potongan tidak ditampilkan.'],
        ['key' => 'promo_min_spend', 'value' => '150000', 'type' => 'int', 'group' => 'display', 'description' => 'Minimal belanja untuk memakai kode promo (IDR); 0 = tanpa syarat.'],

        // SEO
        ['key' => 'google_site_verification', 'value' => '', 'type' => 'string', 'group' => 'seo', 'description' => 'Token verifikasi Google Search Console (tempel token saja atau baris lengkap "google-site-verification=...").'],
        ['key' => 'ga4_measurement_id', 'value' => '', 'type' => 'string', 'group' => 'seo', 'description' => 'GA4 Measurement ID (format G-XXXXXXXXXX).'],
        ['key' => 'ga4_api_secret', 'value' => '', 'type' => 'string', 'group' => 'seo', 'description' => 'GA4 API Secret (Measurement Protocol, untuk event cron server-side).'],
        ['key' => 'seo_home_title', 'value' => 'MERCATORIA', 'type' => 'string', 'group' => 'seo', 'description' => 'Judul beranda (title tag hasil pencarian).'],
        ['key' => 'seo_home_description', 'value' => 'MERCATORIA — merchandise resmi IP favoritmu dibeli dari toko Tiongkok dengan harga final dalam Rupiah (ongkir & bea termasuk), dikirim sampai Indonesia.', 'type' => 'string', 'group' => 'seo', 'description' => 'Meta description beranda (ideal 120–160 karakter)'],
        ['key' => 'seo_robots_extra', 'value' => '', 'type' => 'text', 'group' => 'seo', 'description' => 'Baris tambahan robots.txt — satu "Disallow: /path" atau "Allow: /path" per baris.'],

        // Social links
        ['key' => 'url_toco', 'value' => '#', 'type' => 'string', 'group' => 'social', 'description' => 'Link marketplace Toco.'],
        ['key' => 'url_shopee', 'value' => '#', 'type' => 'string', 'group' => 'social', 'description' => 'Link marketplace Shopee.'],
        ['key' => 'url_instagram', 'value' => '#', 'type' => 'string', 'group' => 'social', 'description' => 'Link Instagram.'],
        ['key' => 'url_facebook', 'value' => '#', 'type' => 'string', 'group' => 'social', 'description' => 'Link Facebook.'],
        ['key' => 'url_x', 'value' => '#', 'type' => 'string', 'group' => 'social', 'description' => 'Link X (Twitter).'],
        ['key' => 'url_threads', 'value' => '#', 'type' => 'string', 'group' => 'social', 'description' => 'Link Threads.'],
        ['key' => 'url_whatsapp', 'value' => '#', 'type' => 'string', 'group' => 'social', 'description' => 'Link WhatsApp (ikon sosmed di navbar & footer).'],
        ['key' => 'url_wa_channel', 'value' => '#', 'type' => 'string', 'group' => 'social', 'description' => 'Link Channel WhatsApp (untuk modal ajakan follow sosmed).'],
        // Keputusan desain: estimasi tiba barang preorder — dihitung sejak pesanan
        // masuk "Sedang Diproses" (artinya barang BARU diorder dari official/Taobao) +
        // total hari tunggu: masa pre-order official ± 200 hari + kirim CN→ID ± 45 hari
        // = ± 245 hari. 0 = estimasi dimatikan.
        ['key' => 'preorder_eta_hari', 'value' => '245', 'type' => 'int', 'group' => 'order', 'description' => 'Estimasi hari barang tiba (0 = sembunyikan).'],
        ['key' => 'wa_admin', 'value' => '', 'type' => 'string', 'group' => 'social', 'description' => 'Nomor WA admin untuk tombol chat di beranda (62xxx).'],
    ];

    /**
     * Daftar key yang sah, urut abjad (dipakai validasi form Settings).
     *
     * @return list<string>
     */
    public static function keys(): array
    {
        $keys = array_column(self::SETTINGS, 'key');
        sort($keys);

        return $keys;
    }
}
