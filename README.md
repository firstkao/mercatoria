# Mercatoria

Toko merchandise IP Tiongkok (game, anime, donghua, novel) untuk kolektor di Indonesia — **mercatoria.id**. *Merch For Better Future.*

Dibangun dengan Laravel. Pembayaran sepenuhnya manual (transfer / QRIS) dan diverifikasi admin — tanpa payment gateway — dengan snapshot pesanan yang menjaga histori tetap utuh walau produk berubah atau dihapus.

## Fitur utama

- **Katalog & pre-order** — produk tunggal & varian, estimasi tiba pre-order, watermark server-side pada semua gambar.
- **Checkout manual** — pembayaran FP/DP 50%, unggah bukti transfer, verifikasi admin dengan alasan penolakan.
- **Status pesanan rinci** — rantai status impor yang ditegakkan kode, notifikasi email per perubahan status dan per item.
- **Split Box** — satu box merchandise dibagi per slot karakter, dikelola dari panel admin.
- **Loyalitas** — koin, voucher, tier pelanggan, absen harian, referral, dan Sócio (reseller).
- **Panel admin `/office`** — verifikasi pembayaran, manajemen status, katalog, voucher, laporan, log audit, pengaturan, dan editor 25 template email dengan pratinjau yang identik dengan email terkirim.
- **Keamanan** — 2FA admin, Turnstile + honeypot, rate limiting, audit log, dan sanitasi HTML email.

## Tumpukan teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | PHP 8.5, Laravel 13 |
| Frontend | Livewire 4, Blade + Alpine.js, Tailwind CSS 4, Vite |
| Database | MySQL/MariaDB (SQLite untuk pengembangan) |
| Paket utama | `barryvdh/laravel-dompdf`, `intervention/image`, `mews/purifier`, `spatie/laravel-honeypot`, `spatie/laravel-sitemap` |
| Kualitas | Pest (~1.400 tes), Larastan, Pint |

## Menjalankan

Repositori ini dipublikasikan sebagai portofolio arsitektur & kualitas kode — bukan panduan instalasi. Menjalankan aplikasi membutuhkan kredensial layanan internal (database, email, dataset wilayah) yang tidak dibagikan di sini.

Yang dapat ditelusuri dari kode di repositori ini:

- Struktur domain: `app/Models` (52 model), `app/Services` (layanan pesanan, tier, pengiriman, katalog).
- Kontrak perilaku: `tests/Feature` (~1.400 tes) mencakup alur checkout manual, transisi status pesanan, loyalitas, dan panel admin.
- Panduan desain antarmuka: `DESIGN-ADMIN.md`.

## Struktur

- `app/Services/` — seluruh aturan bisnis (pesanan, pembayaran, keranjang, split box, loyalitas, email). Controller tidak memuat logika bisnis.
- `app/Models/` — 52 model.
- `app/Console/Commands/` — cron: kadaluwarsa pembayaran, penghapusan order hangus, kedaluwarsa koin, sitemap, dan lainnya (`routes/console.php`, zona WIB).
- `doc/` — dokumen produk (PRD, skema database, tutorial VPS, log perubahan).

## Dokumentasi

Dokumen lengkap (PRD, skema database, design system, tutorial deploy VPS) ada di `doc/` serta `DESIGN.md` dan `DESIGN-ADMIN.md` untuk design system storefront & admin.

## Lisensi

Hak cipta dilindungi. Dilarang menyalin atau mendistribusikan tanpa izin tertulis dari pemilik.
