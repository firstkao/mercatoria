# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

**Pembeli (utama):** kolektor merchandise IP Tiongkok — game, anime, donghua, novel — di Indonesia. Dua tingkat: kolektor pemula yang belum pernah belanja dari Taobao/Weidian, dan kolektor berpengalaman yang sudah paham pre-order dan istilah karakternya. Situasi belanja: ingin barang resmi atau fanmade yang hanya beredar di Tiongkok, tanpa bisa bahasa Mandarin, tanpa akun Taobao, dan tanpa mau mengurus kargo internasional. Pekerjaan yang diselesaikan: menemukan karakter yang dicari, tahu harga akhir dalam Rupiah, dan tahu kapan barang tiba.

**Operator (satu orang, pemilik toko):** memakai `/office` setiap hari untuk memverifikasi bukti transfer satu per satu, memajukan status order sepanjang rantai impor, membuka kloter Split Box, dan menutup hari dengan laporan.

Tidak ada segmen B2B. Halaman reseller ada di rencana v1.1, bukan model bisnis berjalan. <!-- inferred: PRD 42 menaruh reseller sebagai fase berikutnya, repo belum punya harganya -->

## Product Purpose

Mercatoria membeli merchandise IP Tiongkok atas nama pembeli: mengurasi katalog per IP, membeli dari toko Tiongkok, mengonsolidasi, lalu mengirim. Pembayaran di web sepenuhnya manual — transfer BCA atau QRIS — dan diverifikasi admin satu per satu. Pembeli memilih bayar penuh (FP) atau uang muka 50% (DP), lalu melunasi sisa plus biaya checkout marketplace saat barang tiba di Indonesia.

Ukuran keberhasilan yang dipakai pemilik: transaksi per bulan. Skala awal: 200–300 pengguna aktif, 30–50 kunjungan per hari.

## Positioning

Dua hal yang tidak bisa ditiru toko merchandise biasa tanpa membangun ulang sistemnya:

1. **Harga final dikunci per item saat pesanan dibuat.** Setiap baris order disalin menjadi snapshot permanen beserta salinan gambarnya, jadi order tetap utuh walau produknya kemudian dihapus atau harganya berubah. Katalog boleh berubah; pesanan tidak.
2. **Split Box.** Satu box merchandise dibagi menjadi slot per karakter, dengan aturan pasangan: karakter "hot" hanya bisa diambil kalau ada cukup karakter normal yang menemani. Slot dikunci hanya ketika bukti bayar diunggah, bukan saat masuk keranjang.

## Operating Context

- Zona waktu WIB di semua tampilan dan tenggat. Bahasa Indonesia.
- Verifikasi pembayaran manual: bukti transfer diunggah pembeli, admin memverifikasi satu per satu. Tidak ada payment gateway.
- Rantai status order mengikuti impor: pembayaran, proses, gudang Tiongkok, pengiriman, bea cukai, gudang Indonesia, pelunasan & pengambilan, pengemasan, selesai.
- Pengiriman domestik tidak ditangani web. Pembeli memilih marketplace (Toco atau Shopee) dan menyelesaikan pengiriman sendiri; web hanya menampilkan estimasi biaya checkout marketplace.
- Tenggat nyata yang ditegakkan cron: 24 jam untuk unggah bukti bayar, 7 hari pelunasan & pengambilan sebelum order hangus.
- Program loyalitas: koin (1 koin = Rp 1), voucher, tier Silver/Gold/Platinum, dan status pelanggan yang menurun kalau berhenti membeli (Ex, ONS, Blocked).
- Barang pre-order bisa berjarak ratusan hari; kesabaran pembeli adalah bagian dari produk.
- Satu operator manusia. Admin panel harus selesai cepat, bukan terasa megah.

## Capabilities and Constraints

- Laravel 13, PHP 8.5, Livewire 3, Blade + Alpine, Tailwind 4, Vite 6, MySQL 8.
- 16 status order dengan matriks transisi yang ditegakkan di kode (`OrderStatus` + `OrderStatusService`), bukan di dokumen.
- **Tidak ada manajemen stok kuantitatif.** Ketersediaan produk hanya biner: `tersedia` atau `kosong`. Kuantitas nyata hanya ada di kloter Split Box.
- **Hapus produk bersifat permanen** (hard delete). Yang menjaga histori adalah snapshot order, bukan soft delete.
- Diskon produk diinput dalam **RMB** dan dikonversi ke Rupiah sekali saat pesanan dibuat. Ini keputusan pemilik; lihat `doc/DEVIASI-PRD.md`.
- Rumus harga: harga RMB × rate (default 3.000) + tiga komponen ongkir (Tiongkok lokal, Tiongkok–Batam, Batam–Jakarta) + profit 11%, lalu dibulatkan ke atas ke kelipatan Rp 5.000 **sekali** di level item. Keranjang dan checkout tidak membulatkan ulang.
- Katalog wajib login untuk manusia; crawler tetap boleh membaca untuk SEO.
- Kepatuhan: UU PDP Indonesia. Retensi log 3 hari (keputusan pemilik, bukan 30 hari).

## Brand Commitments

- Nama: **MERCATORIA**, `mercatoria.id`. Tagline yang dipakai di dokumen: "Merch For Better Future". Deskripsi: official Chinese IP & game merchandise store.
- Kontak publik yang sudah dipakai di kode dan dokumen: `cs@mercatoria.id` (email) dan WhatsApp CS.
- Suara: Bahasa Indonesia yang sopan dan langsung, memakai istilah yang sudah dikenal kolektor (pre-order, karakter, kloter, pelunasan, CO). Bukan bahasa korporat.
- Atribusi visual: foto produk dibubuhi watermark server-side `MERCATORIA · mercatoria.id`.
- Aset di tangan: tidak ada logo vektor resmi di repo, tidak ada foto studio, tidak ada testimoni pelanggan. Jangan mengarang ketiganya.

## Evidence on Hand

- `doc/PRD Mercatoria v4.18.html` — sumber kebenaran produk: 51 seksi, 36 modul MVP.
- `doc/Design Spec Mercatoria v3.4.html` — spesifikasi tampilan.
- `DESIGN-ADMIN.md` — design system panel admin (token dan aturan).
- `doc/AUDIT-PRD-vs-KODE.md` — audit kesesuaian PRD terhadap kode, termasuk gap yang belum ditutup.
- `doc/DEVIASI-PRD.md` — register keputusan pemilik yang sengaja berbeda dari PRD.
- `doc/kodingan/` — tangkapan layar HTML WooCommerce yang dipakai sebagai acuan alur operator.
- Kode nyata: 79 migrasi, 49 model, sekitar 1.000 tes lulus.

Tidak ada bukti angka bisnis, testimoni, atau studi kasus di repo. Jangan menampilkan klaim semacam itu tanpa data.

## Product Principles

1. **Pesanan mengalahkan katalog.** Kalau data katalog dan data pesanan berselisih, pesanan yang benar — ia dibekukan saat dibuat dan tidak boleh berubah karena produknya diedit atau dihapus.
2. **Satu pintu untuk uang dan status.** Semua perubahan status order, semua perpindahan koin, dan semua refund lewat satu service yang menegakkan aturan. Tidak ada jalur samping lewat controller.
3. **Operator manusia tunggal adalah pengguna kedua yang setara.** Layar admin dirancang untuk selesai cepat: kepadatan informasi lebih penting daripada ruang kosong.
4. **Kepercayaan dibangun dari angka yang bisa diperiksa.** Setiap nominal yang ditampilkan pembeli harus bisa ditelusuri ke asal perhitungannya. Jangan sembunyikan biaya di balik satu angka total.
5. **Eksklusivitas dijaga, bukan dipamerkan.** Katalog hanya terbuka untuk anggota, relasi pelanggan punya siklus hidup, dan barang pre-order dibatasi. Akses adalah bagian dari nilai produk.

## Accessibility & Inclusion

Belum ada standar formal yang ditetapkan pemilik. Yang sudah menjadi kenyataan produk dan harus dijaga: seluruh antarmuka berbahasa Indonesia, waktu ditampilkan dalam WIB, dan mayoritas pembeli memakai ponsel. Kontras teks pada permukaan kertas `#f2efe8` dengan tinta `#141b22` sudah tinggi dan tidak boleh diturunkan. Status terbuka: standar aksesibilitas formal belum diputuskan.
