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
| D6 | §13 (ukuran upload) | Gambar produk 1 MB (foto) & 2 MB (deskripsi) | Gambar produk & varian **6 MB** (`max:6144` di `ProductFormRequest.php`, `VariantFormRequest.php`), gambar deskripsi **10 MB** (`max:10240` di `ProductFormRequest.php`) | **6 MB & 10 MB.** Foto produk dari Taobao memang besar — menurunkan batas hanya memindahkan kerja kompresi ke admin. Deskripsi panjang (infografis/foto gabungan) dikasih ruang lebih: 10 MB. Optimizer tetap menurunkan hasil tayang ke `compressed`/`thumb`; yang besar hanya master privat. Histori: sempat dibatalkan ke 1/2 MB (PRD) di gelombang audit 27 Nov pagi, lalu **diaktifkan kembali atas keputusan pemilik 27 Nov** — server `upload_max_filesize` 10M dipastikan cukup | 2026-11-27 |
| D7 | §41.1 | Retensi bell admin 30 hari | Dulu 90 hari (`PurgeOldNotifications.php`) — kini diselaraskan: setting `bell_retention_days` default **30** (`SettingsSeeder.php` + fallback command) | **30 hari, mengikuti PRD.** Keputusan pemilik 26 Nov 2026: 90 adalah nilai sisa era retensi lama, bukan keputusan disengaja. Setting tetap bisa dinaikkan admin di `/office/settings` bila kapasitas VPS mengizinkan | 2026-11-26 |
| D10 | §22.6 | Kemampuan admin: "Kirim notifikasi manual ke user" | **Fitur dihapus.** Tombol `Notif` di daftar Pengguna (modal judul + pesan + link), route `office.users.notify`, dan `UserController::notify` dibuang; test `AdminManualNotifyTest` ikut dihapus. Notif `admin_manual` tidak lagi pernah dibuat — riwayat lama di `user_notifications` tetap tampil di bell customer sampai retensi normal | **Hapus.** Keputusan pemilik 30 Nov 2026: kasus contohnya (bukti ditolak, DP terverifikasi, koin kedaluwarsa) semuanya sudah dikirim otomatis (`order_status`, `split_batch_*`, `coin_expiring`, dst.); sisa kasus nyata lebih efektif lewat kontak personal customer. Konsisten dengan D8 (Note to Customer juga dihapus) | 2026-11-30 |
| D9 | §19 (status order) | Flow akhir order: Menunggu Pelunasan & Pengambilan → Sedang Dikemas → Selesai (16 status) | Status baru **`sedang_dikirim`** (17 status): `Sedang Dikemas → Sedang Dikirim → Selesai` **wajib** — `Sedang Dikemas` tidak boleh langsung `Selesai` (revisi keputusan pemilik 27 Nov sore; sebelumnya sempat boleh langsung). Order **inject** admin bebas memakai status apa pun saat pembuatan (tidak lewat state machine); `Menunggu Pelunasan → Selesai` tetap langsung sah (K1) | **Keputusan pemilik 27 Nov 2026.** Alasan: jarak "serah ke kurir" vs "diterima" tidak terukur bila langsung Selesai — operator butuh daftar "barang di jalan" untuk follow-up hilang/telat. WA kontekstual "Barang Sudah Dikirim" otomatis aktif di state ini. PRD §19 perlu ditambah status ini | 2026-11-27 |
| D8 | §44 | Admin dapat mengirim **Note to Customer** per order (bell, 1 arah, maks 1000 karakter) | **Fitur dihapus.** Route `office.orders.note-to-customer`, controller `OrderController::noteToCustomer`, card "Pesan untuk Customer" di detail & inject, tampilan di halaman pesanan customer, blok packing-list, notifikasi bell `order_note`, event GA4 `admin_send_note_to_customer`, setting `note_to_customer_max_chars`, dan kolom `orders.note_to_customer(_updated_at)` semuanya dibongkar (migrasi `2026_11_27_210000`) | **Hapus seluruh alur.** Keputusan pemilik 27 Nov 2026: case penggunaannya (info bonus per item) dianggap tidak ada, dan komunikasi admin↔customer cukup lewat jalur yang sudah ada (WA kontekstual per status, email order, Catatan Admin privat). PRD §44 perlu dikoreksi agar tidak bertentangan dengan kode. **Amandemen 28 Nov 2026 (perintah pemilik):** catatan admin privat juga dihapus total (kartu di detail order & inject, route `office.orders.admin-note`, kolom `orders.admin_note` — dihapus penuh dari base migration, drop-migration `2026_11_28_100000` dibuang dari rantai supaya `migrate fresh` langsung menghasilkan schema final) — cukup catatan pembeli (`customer_note`) dari checkout | 2026-11-27  **Amandemen 3 Des 2026 (perintah pemilik):** field "Catatan perubahan" (input alasan opsional admin saat ganti status) dihapus juga dari halaman detail order, `OrderStatusFormRequest`, dan `OrderStatusController` — admin ganti status cukup pilih status + Perbarui Order; kolom `order_status_logs.note` tetap dipakai sistem untuk penjelasan otomatis timeline (bukti bayar diverifikasi/ditolak, hangus lewat batas, dsb.) |

### Jebakan satuan pada D1

`products.discount_amount` dan `product_variants.discount_amount` menyimpan **RMB**, sedangkan `order_item_snapshots.discount_amount` menyimpan **Rupiah**. Nama kolom identik, satuan berbeda, dan tidak ada komentar di migrasi. Jangan pernah menyalin nilai antar kolom itu. Jangka panjang: rename kolom produk menjadi `discount_rmb`.

## K. Kandidat — menunggu keputusan pemilik

Perbedaan di bawah ini **belum** diputuskan. Jangan perlakukan sebagai keputusan resmi, dan jangan pula diperbaiki sebelum ada arahan.

| ID | Hal | PRD | Kode | Pertanyaan |
|---|---|---|---|---|
| K1 | Status `Selesai` | §19: admin cek manual lalu set Selesai | Harus lewat `Sedang Dikemas` dulu (`OrderStatus.php:152-154`) | Disengaja (packing dulu) atau perlu jalur langsung? **Masih menunggu keputusan pemilik** |
| K2 | Arah koin share | §9.5: 5 koin per IP unik **pengunjung link** | ~~Koin dikreditkan ke IP si sharer~~ **DISELESAIKAN 26 Nov 2026** — kini koin share dikreditkan ke **pemilik kode ref**, 1× per IP unik per produk (`ShareReferralService`); butir audit #14 DITUTUP | PRD §9.5 perlu dikoreksi mengikuti implementasi |
| K3 | Retensi bell admin | §43: 30 hari | ~~90 hari~~ **DISELESAIKAN 26 Nov 2026** — diselaraskan ke 30 hari (deviasi **D7**) | — |

> K3 lama (retensi bell admin) sudah diputus 26 Nov 2026 — dipindah ke **D7**.

## Cara menambah entri

1. Pastikan itu memang keputusan, bukan bug. Kalau bug, perbaiki kodenya — jangan didaftarkan di sini.
2. Tambahkan baris dengan ID berikutnya (`D6`, `D7`, …), seksi PRD, teks PRD apa adanya, perilaku kode beserta `file:baris`, keputusan, dan alasan.
3. Perbarui PRD pada seksi terkait agar dokumen tidak lagi bertentangan dengan kode.
4. Kalau entri mengubah satuan data atau membatalkan aturan uang, tulis juga konsekuensinya di bagian "Jebakan" di atas.
