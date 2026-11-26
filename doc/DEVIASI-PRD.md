# Register Deviasi PRD — Mercatoria

**Baca file ini sebelum menyimpulkan sesuatu sebagai bug.**

PRD (`doc/PRD Mercatoria v4.18.html`) ditulis sebelum alur nyata ditemukan. Beberapa keputusan sengaja berbeda dari PRD karena situasi lapangan. Setiap baris di bawah adalah perbedaan yang **sudah diputuskan pemilik produk**: kode yang berlaku, PRD yang perlu dikoreksi. Mengubah kode untuk "menyesuaikan PRD" pada butir-butir ini adalah kesalahan.

Laporan audit lengkapnya ada di `doc/AUDIT-PRD-vs-KODE.md`.

## A. Keputusan arsitektur

| ID | Keputusan | Alasan | Konsekuensi yang harus dijaga |
|---|---|---|---|
| A1 | Paritas WooCommerce hanya untuk **UI dan alur operator**, bukan model data | Form produk, tabel item order, box ringkasan, badge status, dan bulk action mengikuti kebiasaan WooCommerce karena alur itulah yang paling masuk akal bagi admin. Tapi PRD §46.1 menolak model data WooCommerce | Order **tidak boleh** membaca produk live, dan produk **tidak boleh** kembali ke soft delete/trash. Snapshot item bersifat immutable |
| A2 | `App\Models\OrderStatus` + `OrderStatusService::changeStatus()` adalah otoritas transisi status | PRD tidak pernah memuat matriks transisi. Enum 16 status beserta `canTransitionTo()` yang berlaku | Jangan menambah transisi lewat controller atau model lain. Semua perubahan status lewat `changeStatus()` |
| A3 | Export laporan tetap CSV streaming | `maatwebsite/excel` mem-pin `phpoffice/phpspreadsheet ≤ 1.30.2` sehingga tidak bisa dipasang di PHP 8.5 | Jangan pasang paket itu. Kalau butuh XLSX, pakai `xlsxwriter`-style manual atau CSV yang dibuka Excel |
| A4 | Form produk tetap 3 tab: Umum / Atribut / Varian | Manajemen stok kuantitatif di luar desain bisnis (PRD §6); stok nyata hanya ada di Split Box | Jangan menambah tab Inventaris/Pengiriman ala WooCommerce tanpa keputusan baru |

## D. Deviasi isi PRD

| ID | Seksi | PRD bilang | Kode melakukan | Keputusan & alasan | Tanggal |
|---|---|---|---|---|---|
| D1 | §13.10 | "Diskon nominal Rp per produk" | Disimpan **RMB** di `products.discount_amount` dan `product_variants.discount_amount`, dikonversi ke Rupiah sekali saat snapshot order (`ShippingCalculatorService.php:114-120` → `CheckoutService.php:157`) | **RMB.** Inti diskon adalah potongan pada harga dasar yuan: harga normal 100 yuan, saat diskon 90 yuan. Order tetap beku dalam Rupiah, jadi perubahan rate tidak menyentuh pesanan lama | 2026-11-20 |
| D2 | §8.6, §23, §31 | Retensi log 30 hari | 3 hari (`log_retention_days`, `SettingsSeeder.php:96`) | **3 hari.** Hemat storage VPS 50 GB. Risiko sisa: insiden lebih tua dari 3 hari tidak punya jejak. Mitigasi bila perlu: kecualikan peristiwa bernilai bukti (verifikasi bayar, refund, perubahan status order, login gagal) dari `log:purge` | 2026-11-20 |
| D3 | §13.2 | Status produk 2 keadaan: aktif / nonaktif | 3 keadaan: `published` / `draft` / `hidden`, dengan `is_active` disinkronkan (`Product.php:24-28`) | **3 keadaan.** `draft` memisahkan "belum siap terbit" dari "sengaja disembunyikan" | 2026-11-20 |
| D4 | §26 | Preorder builder bisa menyimpan sebagai halaman baru | Satu halaman tetap `/preorder-baru` (`PreorderPageController.php:59-72`) | **Satu halaman.** Mengikuti commit terakhir | 2026-11-20 |
| D5 | §17.3 | Fee QRIS 0,03% bila tagihan ≥ Rp 500.000 | Sama, tetapi dibulatkan ke **rupiah penuh** (`ShippingCalculatorService.php:177-179`) | **Bulat rupiah.** Nominal transfer harus bilangan bulat, dan JS di halaman checkout harus menghasilkan angka yang identik dengan `tagihan_web` yang tersimpan | 2026-11-20 |
| D6 | §13 (ukuran upload) | Gambar produk 1 MB (foto) & 2 MB (deskripsi) | Gambar produk & varian **6 MB**, gambar deskripsi **10 MB** (`ProductFormRequest.php`: `max:6144` / `max:10240`) | **6 MB & 10 MB.** Foto produk dari Taobao memang besar — menurunkan batas hanya memindahkan kerja kompresi ke admin. Deskripsi panjang (infografis/foto gabungan) dikasih ruang lebih: 10 MB. Optimizer tetap menurunkan hasil tayang ke `compressed`/`thumb`; yang besar hanya master privat | 2026-11-26 |
| D7 | §41.1 | Retensi bell admin 30 hari | Dulu 90 hari (`PurgeOldNotifications.php`) — kini diselaraskan: setting `bell_retention_days` default **30** (`SettingsSeeder.php` + fallback command) | **30 hari, mengikuti PRD.** Keputusan pemilik 26 Nov 2026: 90 adalah nilai sisa era retensi lama, bukan keputusan disengaja. Setting tetap bisa dinaikkan admin di `/office/settings` bila kapasitas VPS mengizinkan | 2026-11-26 |

### Jebakan satuan pada D1

`products.discount_amount` dan `product_variants.discount_amount` menyimpan **RMB**, sedangkan `order_item_snapshots.discount_amount` menyimpan **Rupiah**. Nama kolom identik, satuan berbeda, dan tidak ada komentar di migrasi. Jangan pernah menyalin nilai antar kolom itu. Jangka panjang: rename kolom produk menjadi `discount_rmb`.

## K. Kandidat — menunggu keputusan pemilik

Perbedaan di bawah ini **belum** diputuskan. Jangan perlakukan sebagai keputusan resmi, dan jangan pula diperbaiki sebelum ada arahan.

| ID | Hal | PRD | Kode | Pertanyaan |
|---|---|---|---|---|
| K1 | Status `Selesai` | §19: admin cek manual lalu set Selesai | Harus lewat `Sedang Dikemas` dulu (`OrderStatus.php:152-154`) | Disengaja (packing dulu) atau perlu jalur langsung? |
| K2 | Arah koin share | §9.5: 5 koin per IP unik **pengunjung link** | Koin dikreditkan ke IP si sharer sendiri (`ShareController.php:19-56`), dan route `share.store` tidak dipanggil view mana pun | Arah mana yang benar, dan apakah endpoint-nya memang akan dipakai? |

> K3 lama (retensi bell admin) sudah diputus 26 Nov 2026 — dipindah ke **D7**.

## Cara menambah entri

1. Pastikan itu memang keputusan, bukan bug. Kalau bug, perbaiki kodenya — jangan didaftarkan di sini.
2. Tambahkan baris dengan ID berikutnya (`D6`, `D7`, …), seksi PRD, teks PRD apa adanya, perilaku kode beserta `file:baris`, keputusan, dan alasan.
3. Perbarui PRD pada seksi terkait agar dokumen tidak lagi bertentangan dengan kode.
4. Kalau entri mengubah satuan data atau membatalkan aturan uang, tulis juga konsekuensinya di bagian "Jebakan" di atas.
