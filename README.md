# Mercatoria

Official Chinese IP & game merchandise store — **mercatoria.id**. *Merch For Better Future.*

Mercatoria adalah aplikasi web Laravel untuk menjual merchandise IP Tiongkok (game, anime, donghua, novel) ke kolektor di Indonesia dengan model *purchasing agent*: kami mengurasi katalog per IP, membeli dari toko Tiongkok, mengonsolidasi, lalu mengirim. Pembayaran sepenuhnya manual — transfer BCA atau QRIS — dan diverifikasi admin satu per satu; tidak ada payment gateway.

## Karakteristik utama

- **Pesanan mengalahkan katalog.** Setiap baris order disalin menjadi snapshot permanen (termasuk salinan gambarnya), jadi order tetap utuh walau produknya dihapus (hard delete) atau harganya berubah.
- **Harga final dikunci per item** saat pesanan dibuat: harga RMB × rate (default 3.000) + tiga komponen ongkir (Tiongkok lokal, Tiongkok–Batam, Batam–Jakarta) + profit 11%, dibulatkan ke atas ke kelipatan Rp 5.000 sekali di level item.
- **Split Box.** Satu box merchandise dibagi menjadi slot per karakter, dengan aturan pasangan: karakter *hot* hanya bisa diambil kalau ada cukup karakter normal yang menemani. Slot dikunci saat bukti bayar diunggah, bukan saat masuk keranjang.
- **16 status order** mengikuti rantai impor (pembayaran → proses → gudang Tiongkok → pengiriman → bea cukai → gudang Indonesia → pelunasan & pengambilan → pengemasan → selesai), dengan matriks transisi yang ditegakkan kode (`OrderStatus` + `OrderStatusService`).
- **Pembayaran FP (lunas penuh) atau DP 50%**, pelunasan sisa ditagih saat barang tiba di Indonesia. Pengiriman domestik dibereskan pembeli lewat marketplace (web hanya menampilkan estimasi biaya checkout di sana).
- **Loyalitas:** koin (1 koin = Rp 1), voucher, tier Silver/Gold/Platinum, absen harian, bonus ulang tahun, dan status pelanggan yang menurun jika berhenti membeli.
- **Sócio (reseller):** aktivasi otomatis lewat verifikasi email, order wajib lunas penuh, tanpa koin/voucher/referral; purge otomatis 30 hari tanpa order.
- **Katalog wajib login** untuk manusia; crawler tetap boleh membaca untuk SEO. Gambar produk diberi watermark server-side `MERCATORIA · mercatoria.id`.
- **Panel operator `/office`:** satu pintu untuk verifikasi bukti transfer, memajukan status order, mengelola kloter Split Box, voucher, laporan, log, dan pengaturan (termasuk kontrol harian Turnstile).

## Tumpukan teknologi

| Lapisan | Teknologi |
| --- | --- |
| Backend | PHP 8.5, Laravel 13 |
| Frontend | Livewire 4, Blade + Alpine.js, Tailwind CSS 4, Vite 6, Quill |
| Database | MySQL 8 (`.env.example` default SQLite; 79 migrasi) |
| Paket pendukung | `barryvdh/laravel-dompdf` (invoice PDF), `intervention/image` (watermark), `mews/purifier` (sanitasi HTML), `spatie/laravel-honeypot`, `spatie/laravel-sitemap`, `stevebauman/location` |
| Kualitas | Pest (~1.350 tes), Larastan/PHPStan, Pint |

## Struktur kode penting

- `app/Services/` — aturan bisnis: `Order/` (status, snapshot, kalkulasi ongkir, denda telat), `Payment/`, `Cart/`, `SplitBox/`, `User/` (tier, Sócio), `Security/`, `Seo/`, `Mail/`, `Image/`. Semua perubahan status order, koin, dan refund lewat service; tidak ada jalur samping di controller.
- `app/Models/` — 49 model, inti bisnis di `Order`, `OrderItemSnapshot`, `OrderStatus`, `SplitBox*`, `Coin*`, `Voucher`.
- `app/Console/Commands/` — cron satuan: kadaluwarsa bukti bayar (24 jam), pelunasan & pengambilan (7 hari sebelum order hangus), kadaluwarsa koin, purge log/pelanggan/spammer, sitemap harian, pengecekan kloter, pre-order, dan lainnya. Jadwal lengkap di `routes/console.php` (zona WIB).
- `routes/web.php` — frontend (`/`) dan panel admin (`/office`, middleware `auth` + `admin`).
- `doc/` — dokumentasi produk: `PRD Mercatoria v4.18.html` (sumber kebenaran), `Skema Database`, `Design Spec`, `AUDIT-PRD-vs-KODE.md`, `DEVIASI-PRD.md` (keputusan pemilik yang sengaja menyalahi PRD), `CHANGELOG.md` (log perubahan harian).
- `DESIGN.md` / `DESIGN-ADMIN.md` — design system storefront dan panel admin.

## Memulai

Prasyarat: PHP 8.5, Composer, Node.js + npm, dan MySQL 8 (atau biarkan SQLite untuk percobaan lokal).

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed   # sesuaikan DB_CONNECTION/DB_* di .env
npm install
npm run build
```

Jalankan server:

```sh
composer run dev   # `php artisan dev`
```

Atau terpisah: `php artisan serve`, `npm run dev`, dan `php artisan schedule:work` untuk cron harian (zona waktu WIB).

Variabel yang perlu diisi untuk produksi: koneksi database, SMTP, `TURNSTILE_SITE_KEY`/`TURNSTILE_SECRET_KEY` (proteksi form; kontrol harian tetap di `/office/settings`). `TURNSTILE_REQUIRED` hanya override darurat, menang atas setting database.

Shortcut composer yang tersedia:

- `composer test` — jalankan suite Pest.
- `composer analyse` — Pint (test) + PHPStan.
- `composer setup` — instalasi dari nol (install, key, migrate, npm install + build).

## Konvensi produk yang perlu diketahui

- Zona waktu WIB di semua tampilan dan tenggat; seluruh antarmuka berbahasa Indonesia.
- **Tidak ada stok kuantitatif** — ketersediaan produk biner (`tersedia`/`kosong`); kuantitas nyata hanya di slot kloter Split Box.
- Hapus produk bersifat permanen (hard delete); histori dijaga oleh snapshot order.
- Diskon produk diinput dalam RMB dan dikonversi ke Rupiah sekali saat pesanan dibuat (keputusan pemilik; lihat `doc/DEVIASI-PRD.md`).
- Tenggat yang ditegakkan cron, bukan hanya UI: 24 jam unggah bukti bayar, 7 hari pelunasan & pengambilan.
- Kepatuhan UU PDP Indonesia; retensi log 3 hari.
