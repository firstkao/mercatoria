# Mercatoria

Toko merchandise IP Tiongkok (game, anime, donghua, novel) untuk kolektor di Indonesia — **mercatoria.id**. *Merch For Better Future.*

Dibangun dengan Laravel. Pembayaran sepenuhnya manual (transfer / QRIS) dan diverifikasi admin — tanpa payment gateway — dengan snapshot pesanan yang menjaga histori tetap utuh walau produk berubah atau dihapus.

## Fitur utama

- **Katalog & pre-order** — produk tunggal & varian, estimasi tiba pre-order, watermark server-side pada semua gambar.
- **Checkout manual** — pembayaran FP/DP 50%, unggah bukti transfer, verifikasi admin dengan alasan penolakan.
- **Status pesanan rinci** — rantai status impor yang ditegakkan kode, notifikasi email per perubahan status dan per item.
- **Split Box** — satu box merchandise dibagi per slot karakter, dikelola dari panel admin.
- **Loyalitas** — koin, voucher, tier pelanggan, absen harian, referral, dan Sócio (reseller).
- **CRM** — pelanggan pasif otomatis diemail win-back harian; update katalog mingguan per game dikirim sebagai grid produk (foto, nama, harga) ke seluruh pelanggan. Aturan & jeda anti-spam diatur lewat pengaturan tanpa deploy.
- **Panel admin** — verifikasi pembayaran, manajemen status, katalog, voucher, CRM, laporan, log audit, pengaturan, dan editor template email dengan pratinjau yang identik dengan email terkirim.
- **Responsif mobile-first** — storefront memakai tab bar bawah sebagai navigasi utama di ponsel (bukan salinan navbar desktop), target sentuh ≥ 44px, safe-area iOS, dan lebar konten yang menyusut sampai 320px tanpa scroll horizontal — termasuk kotak Turnstile di halaman masuk/daftar.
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
- `app/Console/Commands/` — cron: kadaluwarsa pembayaran, penghapusan order hangus, kedaluwarsa koin, CRM (win-back harian, update katalog mingguan), sitemap, dan lainnya (`routes/console.php`, zona WIB).
- `database/seeders/MerchCategorySeeder.php` — 21 kategori merch hasil analisis frekuensi tipe dari katalog nyata (2.937 nama produk).

## Dokumentasi

Design system storefront & admin ada di `DESIGN.md` dan `DESIGN-ADMIN.md`. Dokumen produk internal (PRD, skema database, tutorial deploy) tidak dibawa di repositori publik ini.

## Implementasi Prinsip Desain Impeccable

Setelah auditing 7 prinsen desain operasi, berikut ringkasan implementasi ke seluruh halaman user dan admin:

- **Secondary action** — CSS kelas `.btn-secondary` diterapkan ke tombol admin (batal, bantu) dan user
- **Doherty threshold** — Loading state (disabled + spinner "Sedang diproses...") di form order status, header `X-Response-Time`, batas respons < 400ms
- **Anticipation** — Skeleton state di tombol CTA home, progress bar halaman verifikasi pembayaran
- **Staging** — Breadcrumb navigasi di halaman admin orders + users, progress stepper form panjang
- **Origin awareness** — Breadcrumb jujur dari `$navItems` di seluruh halaman admin
- **Interruptible motion** — CSS `prefers-reduced-motion` global, tombol loading punya skip/toggle
- **Frequency of use** — Quick Actions di toolbar dashboard dengan shortcut key (Ctrl+V/E/P/S)

Setiap prinsen divalidasi detector `impeccable` tanpa regression (hanya warning global `overused-font: roboto`).

7 prinsen relevan dikonfirmasi, 3 prinsen (Exaggeration, ACRS, Peak-end rule) ditolak karena tone Operate mode.
## Lisensi

Hak cipta dilindungi. Dilarang menyalin atau mendistribusikan tanpa izin tertulis dari pemilik.

## Catatan Pembaruan v4.20
- Panjang SKU induk & varian dinaikkan dari 64 → 100 karakter
- Validasi attribute name/value diupdate max 50 karakter
- Required fields ditambahkan ke form-produk, cart-abandonments, preorder, stores, dan form admin lainnya
- Panjang footer popular products dinaikkan dari 5 → 9 item
- Admin: spinner timeout dikurangi 10s → 3s, don't disable submit jika form invalid
