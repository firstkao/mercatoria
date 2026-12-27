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
        ['key' => 'rate_rmb_idr', 'value' => '3000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Rate RMB → IDR. Default 3.000.'],
        ['key' => 'profit_percent', 'value' => '11', 'type' => 'int', 'group' => 'pricing', 'description' => 'Profit margin (persen).'],
        ['key' => 'ongkir_cn_btm_per_kg', 'value' => '25000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Ongkir CN → Batam per kg (IDR).'],
        ['key' => 'ongkir_btm_jkt_per_kg', 'value' => '60000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Ongkir Batam → Jakarta per kg (IDR).'],
        ['key' => 'ongkir_btm_jkt_factor', 'value' => '0.5', 'type' => 'string', 'group' => 'pricing', 'description' => 'Faktor pengali ongkir Batam → Jakarta (1 = tarif penuh, 0,5 = setengah tarif). Keputusan pemilik 3 Des.'],
        ['key' => 'default_weight_gram', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'Default berat produk (gram). 0 = admin wajib input.'],

        // Kurir & ongkir otomatis (RajaOngkir). API key TIDAK disimpan di sini —
        // kredensial tetap di .env (RAJAONGKIR_API_KEY) supaya tidak ikut
        // terekspos lewat halaman Settings atau log perubahan admin.
        ['key' => 'rajaongkir_origin_postal_code', 'value' => '11480', 'type' => 'string', 'group' => 'pricing', 'description' => 'Kode pos gudang asal kirim (default 11480 = Grogol Petamburan, Jakarta Barat). ID wilayahnya dicari otomatis dari kode pos ini.'],
        ['key' => 'rajaongkir_origin_id', 'value' => '', 'type' => 'int', 'group' => 'pricing', 'description' => 'ID wilayah asal kirim (destination_id RajaOngkir). Kosong = dicari otomatis dari kode pos gudang di atas. Isi manual hanya kalau hasil otomatisnya salah.'],
        ['key' => 'rajaongkir_origin_label', 'value' => 'Grogol Petamburan, Jakarta Barat', 'type' => 'string', 'group' => 'pricing', 'description' => 'Label asal kirim untuk ditampilkan ke pembeli (mis. "Grogol Petamburan, Jakarta Barat").'],
        ['key' => 'rajaongkir_default_courier', 'value' => 'jne,jnt,lion', 'type' => 'string', 'group' => 'pricing', 'description' => 'Kurir yang dicek tarifnya, pisah koma (jne, jnt, lion). Toko ini memakai tiga kurir itu saja.'],
        ['key' => 'rajaongkir_rounding_gram', 'value' => '1000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Pembulatan berat ke atas (gram). 1000 = tiap mulai 1 kg; 0 = pakai berat apa adanya.'],
        ['key' => 'rajaongkir_weight_factor', 'value' => '0.5', 'type' => 'string', 'group' => 'pricing', 'description' => 'Faktor berat btm→jkt sebelum dibulatkan (0,5 = paket digabung satu kotak jadi setengah berat produk CN). 1 = pakai berat produk apa adanya.'],
        ['key' => 'rajaongkir_allowed_services', 'value' => 'jne:REG,jne:YES,jne:SPS,jne:CTC,jne:CTCYES,jne:CTCSPS,jne:JTR,jnt:EZ,lion:REGPACK,lion:BIGPACK', 'type' => 'string', 'group' => 'pricing', 'description' => 'Layanan kurir yang boleh tampil ke pembeli (format kurir:LAYANAN, pisah koma). Wajib whitelist: varian JTR<130/>130/>200 bertarif jutaan dan bukan tarif kiriman. Kode layanan JNE bergantung rute: dalam kota memakai CTC/CTCYES/CTCSPS, luar kota memakai REG/YES/SPS — keduanya harus ada, kalau tidak pembeli luar kota kehilangan JNE. J&T hanya punya EZ.'],
        ['key' => 'rajaongkir_trucking_min_gram', 'value' => '10000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Berat minimum (gram) sebelum layanan curah/trucking ditawarkan. JTR dan BIGPACK memang minimum 10 kg.'],
        ['key' => 'shipping_free_min_total', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'Minimal total belanja untuk gratis ongkir (IDR). 0 = tidak ada gratis ongkir.'],
        // Asuransi pengiriman: wajib, ditagih sebagai baris terpisah dari ongkir.
        ['key' => 'insurance_percent', 'value' => '0.2', 'type' => 'string', 'group' => 'pricing', 'description' => 'Premi asuransi pengiriman (persen dari nilai barang setelah diskon). 0 = asuransi gratis/tidak ditagih.'],
        ['key' => 'insurance_min_cost', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'Premi asuransi minimum (IDR). 0 = tanpa minimum.'],
        ['key' => 'price_rounding', 'value' => '5000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Pembulatan harga ke kelipatan (hanya di harga item/varian).'],
        ['key' => 'fee_toco_fp', 'value' => '1', 'type' => 'int', 'group' => 'pricing', 'description' => 'Fee Toco Full Payment (IDR).'],
        ['key' => 'fee_toco_dp', 'value' => '0', 'type' => 'int', 'group' => 'pricing', 'description' => 'Fee Toco Down Payment (IDR).'],
        ['key' => 'fee_shopee_fp', 'value' => '2000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Fee Shopee Full Payment (IDR).'],
        ['key' => 'fee_shopee_dp', 'value' => '30.3', 'type' => 'string', 'group' => 'pricing', 'description' => 'Fee Shopee Down Payment (persen markup pelunasan — Shopee motong 23,25% dari harga ter-inflate; 23,25/76,75 = 30,3).'],
        ['key' => 'fee_qris_percent', 'value' => '0.03', 'type' => 'string', 'group' => 'pricing', 'description' => 'Fee QRIS (persen).'],
        ['key' => 'qris_threshold', 'value' => '500000', 'type' => 'int', 'group' => 'pricing', 'description' => 'Threshold QRIS (IDR); di bawah ini tanpa fee.'],
        ['key' => 'dp_minimum_percent', 'value' => '50', 'type' => 'int', 'group' => 'pricing', 'description' => 'DP minimum (persen).'],
        ['key' => 'payment_deadline_hours', 'value' => '24', 'type' => 'int', 'group' => 'pricing', 'description' => 'Batas upload bukti bayar dalam jam (PRD 17.10: 24 jam).'],

        // Coin & referral
        ['key' => 'coin_referral_referrer', 'value' => '3000', 'type' => 'int', 'group' => 'coin', 'description' => 'Koin untuk referrer saat referee selesai order pertama.'],
        ['key' => 'coin_referral_referrer_monthly_cap', 'value' => '20', 'type' => 'int', 'group' => 'coin', 'description' => 'Maks bonus referrer per bulan (anti farming multi-akun; 0 = tanpa batas).'],
        ['key' => 'coin_referral_referee', 'value' => '1000', 'type' => 'int', 'group' => 'coin', 'description' => 'Koin untuk referee saat pembayaran pertama terverifikasi.'],
        ['key' => 'coin_order_percent', 'value' => '1', 'type' => 'int', 'group' => 'coin', 'description' => 'Koin dari order selesai, persen dari total transaksi.'],
        ['key' => 'coin_share', 'value' => '5', 'type' => 'int', 'group' => 'coin', 'description' => 'Koin share link produk per IP unik.'],
        ['key' => 'coin_share_daily_cap', 'value' => '100', 'type' => 'int', 'group' => 'coin', 'description' => 'Maks event koin share per pemilik kode per hari (anti farming IP).'],
        ['key' => 'coin_max_discount_percent', 'value' => '5', 'type' => 'int', 'group' => 'coin', 'description' => 'Maksimal diskon koin per transaksi.'],
        ['key' => 'coin_expiry_days', 'value' => '365', 'type' => 'int', 'group' => 'coin', 'description' => 'Masa berlaku koin.'],
        ['key' => 'coin_birthday_bonus', 'value' => '5000', 'type' => 'int', 'group' => 'coin', 'description' => 'Bonus koin ulang tahun.'],

        // User lifecycle & state
        ['key' => 'auto_delete_crush_days', 'value' => '30', 'type' => 'int', 'group' => 'user', 'description' => 'Auto-delete akun Crush tanpa transaksi.'],
        ['key' => 'view_limit', 'value' => '10', 'type' => 'int', 'group' => 'user', 'description' => 'View limit detail produk untuk Crush/Ex/ONS.'],
        ['key' => 'email_verification_hours', 'value' => '24', 'type' => 'int', 'group' => 'user', 'description' => 'Masa berlaku link verifikasi email.'],
        ['key' => 'cart_reminder_minutes', 'value' => '30', 'type' => 'int', 'group' => 'user', 'description' => 'Interval pengingat keranjang.'],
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
        ['key' => 'image_watermark_enabled', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Tanamkan watermark MERCATORIA.ID otomatis pada foto produk, varian, dan deskripsi panjang.'],
        ['key' => 'image_watermark_opacity', 'value' => '25', 'type' => 'int', 'group' => 'security', 'description' => 'Tingkat ketebalan watermark foto (10 - 80%). Default 25%.'],
        ['key' => 'log_retention_days', 'value' => '3', 'type' => 'int', 'group' => 'security', 'description' => 'Retensi activity / auth / admin log (hari).'],
        ['key' => 'heavy_watermark', 'value' => '0', 'type' => 'bool', 'group' => 'security', 'description' => 'Ganti gambar dengan decoy bila URL dibuka langsung di tab baru.'],
        ['key' => 'turnstile_required', 'value' => '1', 'type' => 'bool', 'group' => 'security', 'description' => 'Wajib Turnstile di production (env TURNSTILE_REQUIRED menang atas nilai ini).'],
        ['key' => 'watermark_text', 'value' => 'MERCATORIA · mercatoria.id', 'type' => 'string', 'group' => 'security', 'description' => 'Teks watermark gambar (default: MERCATORIA · mercatoria.id).'],
        ['key' => 'watermark_pattern', 'value' => 'diagonal_tiled', 'type' => 'string', 'group' => 'security', 'description' => 'Pola watermark gambar (mis. diagonal_tiled).'],

        // CRM win-back (keputusan desain: pelanggan pasif diemail biar mampir lagi)
        ['key' => 'winback_days', 'value' => '90', 'type' => 'int', 'group' => 'crm', 'description' => 'Hari tanpa pesanan sebelum pelanggan dianggap pasif dan diemail win-back (perintah crm:winback, jalan harian 09.20 WIB).'],
        ['key' => 'winback_repeat_days', 'value' => '60', 'type' => 'int', 'group' => 'crm', 'description' => 'Jeda minimum antar email win-back ke pelanggan yang sama (anti-spam).'],
        ['key' => 'game_update_days', 'value' => '7', 'type' => 'int', 'group' => 'crm', 'description' => 'Jendela hari untuk email update katalog mingguan per game (crm:game-updates, Senin 09.40 WIB).'],

        // Tier pembeli (PRD 23)
        ['key' => 'tier_window_months', 'value' => '12', 'type' => 'int', 'group' => 'tier', 'description' => 'Panjang window bergulir tier (bulan). Tier dihitung dari belanja dalam window ini (AMANDEMEN v4.19).'],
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
        ['key' => 'reseller_classic_threshold', 'value' => '0', 'type' => 'int', 'group' => 'reseller', 'description' => 'Min. belanja (window) Sócio Classic — 0 = identitas semua Sócio aktif (tanpa diskon).'],
        ['key' => 'reseller_classic_diskon', 'value' => '0', 'type' => 'string', 'group' => 'reseller', 'description' => 'Potongan harga Sócio Classic (%) — default 0 (identitas; naik tier = belanja) — wajib di bawah profit_percent.'],
        ['key' => 'reseller_silver_threshold', 'value' => '500000', 'type' => 'int', 'group' => 'reseller', 'description' => 'Min. belanja (window) Sócio Silver — keputusan pemilik: order pertama 500rb yang masuk proses sudah naik ke Silver.'],
        ['key' => 'reseller_silver_diskon', 'value' => '2', 'type' => 'string', 'group' => 'reseller', 'description' => 'Potongan harga Sócio Silver (%) — wajib di bawah profit_percent.'],
        ['key' => 'reseller_gold_threshold', 'value' => '2000000', 'type' => 'int', 'group' => 'reseller', 'description' => 'Min. belanja (window) Sócio Gold.'],
        ['key' => 'reseller_gold_diskon', 'value' => '3', 'type' => 'string', 'group' => 'reseller', 'description' => 'Potongan harga Sócio Gold (%) — wajib di bawah profit_percent.'],
        ['key' => 'reseller_platinum_threshold', 'value' => '5000000', 'type' => 'int', 'group' => 'reseller', 'description' => 'Min. belanja (window) Sócio Platinum.'],
        ['key' => 'reseller_platinum_diskon', 'value' => '5', 'type' => 'string', 'group' => 'reseller', 'description' => 'Potongan harga Sócio Platinum (%) — wajib di bawah profit_percent.'],
        ['key' => 'reseller_purge_days', 'value' => '14', 'type' => 'int', 'group' => 'reseller', 'description' => 'Hari sejak daftar reseller tanpa order sama sekali sebelum purge PERMANEN — setiap purge dihitung; 3x = spammer permanen (0 = nonaktif).'],

        // Penalty & split box
        ['key' => 'late_penalty_per_day', 'value' => '1000', 'type' => 'int', 'group' => 'penalty', 'description' => 'Denda keterlambatan CO per hari (flat, IDR).'],
        ['key' => 'late_penalty_pay_hours', 'value' => '24', 'type' => 'int', 'group' => 'penalty', 'description' => 'Batas bayar denda setelah Buka Kunci.'],
        ['key' => 'late_penalty_max_days', 'value' => '30', 'type' => 'int', 'group' => 'penalty', 'description' => 'Batas hari denda sebelum Hangus Permanen otomatis (barang dilelang, tidak bisa direfund). 0 = nonaktif.'],
        ['key' => 'late_penalty_pickup_days', 'value' => '7', 'type' => 'int', 'group' => 'penalty', 'description' => 'Timer CO setelah denda lunas.'],

        // Email
        ['key' => 'pause_customer_emails', 'value' => '0', 'type' => 'bool', 'group' => 'email', 'description' => 'Stop kirim semua email ke customer saat maintenance/testing (1 = Stop, 0 = Normal). OTP Admin tetap terkirim.'],
        ['key' => 'email_stop_reason', 'value' => '', 'type' => 'string', 'group' => 'email', 'description' => 'Alasan penghentian sementara pengiriman email pelanggan (terlihat di panel admin).'],
        // Identitas penuh (pulih 10 Des): mailbox utama shared hosting = cs@, dengan
        // info@ dan security@ sebagai ALIAS miliknya — SMTP login cs@ berhak mengirim
        // dari ketiganya (553 not owned hilang). Konvensi go-live Hostinger Email sama:
        // satu mailbox + dua alias; nilai di sini tidak perlu berubah lagi.
        ['key' => 'email_security', 'value' => 'security@mercatoria.id', 'type' => 'string', 'group' => 'email', 'description' => 'Email keamanan — identitas pengirim (From) OTP dua langkah admin.'],
        ['key' => 'email_notification', 'value' => 'info@mercatoria.id', 'type' => 'string', 'group' => 'email', 'description' => 'Email notifikasi sistem — identitas pengirim/penerima notifikasi transaksi dan status pesanan.'],
        ['key' => 'email_cs', 'value' => 'cs@mercatoria.id', 'type' => 'string', 'group' => 'email', 'description' => 'Email layanan pelanggan — identitas pengirim/penerima notifikasi bukti pembayaran dan keluhan presale.'],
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
        ['key' => 'preorder_eta_hari', 'value' => '245', 'type' => 'int', 'group' => 'order', 'description' => 'Estimasi hari barang tiba, dihitung sejak pesanan berstatus Sedang Diproses — yaitu saat barang mulai diorder dari official (± 200 hari) ditambah pengiriman China → Indonesia (± 45 hari). Isi 0 untuk menyembunyikan estimasi di halaman produk.'],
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
