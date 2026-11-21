# Audit Kesesuaian PRD vs Kode — Mercatoria

| | |
|---|---|
| Acuan | `doc/PRD Mercatoria v4.18.html` (4.189 baris teks), `doc/Skema Database Laravel Mercatoria v1.10.html` |
| Target | repo `v2/mercatoria` — Laravel 13.39, PHP 8.5.12, Livewire 3.8, MySQL |
| Tanggal audit | 20 November 2026 |
| Kesehatan baseline | `php artisan test` → **1008 tes lulus**, 4.329 assertion, 181 detik |

## Legenda verdict

| Verdict | Arti |
|---|---|
| `TERPENUHI` | Ada implementasi dan ada bukti (kode + tes) |
| `SEBAGIAN` | Ada, tapi tidak lengkap atau hanya di satu jalur (admin vs frontend) |
| `TIDAK ADA` | Tidak ditemukan implementasinya |
| `MENYIMPANG` | Diimplementasikan berbeda — sengaja atau belum diselaraskan |

## Keputusan yang sudah dikunci

Keputusan berikut sudah diambil bersama pemilik produk dan **tidak boleh dibalik** oleh AI berikutnya tanpa persetujuan eksplisit:

1. **Paritas WooCommerce = UI dan alur operator, bukan skema data.** Form produk, tabel item order, box ringkasan, badge status, dan bulk action mengikuti kebiasaan WooCommerce karena alur itulah yang paling masuk akal bagi admin. Model datanya tetap khas Mercatoria: `order_item_snapshots` immutable + hard delete produk (PRD §46.1). Order tidak boleh membaca produk live.
2. **`App\Models\OrderStatus` + `OrderStatusService::changeStatus()` adalah satu-satunya otoritas transisi status.** PRD tidak pernah memuat matriks transisi; enum di kode (16 status) beserta `canTransitionTo()` yang berlaku. Dokumen menyesuaikan kode, bukan sebaliknya.
3. **Fee QRIS dikenakan bila nominal ≥ Rp 500.000** (bukan `>`). Kode sudah diselaraskan ke PRD §17.5 pada audit ini: `ShippingCalculatorService.php:177` memakai `>=`, dan tes di `CheckoutFormulaTest` serta `Uat/DocComplianceRegressionTest` mengunci batas tepat Rp 500.000 kena fee Rp 150.
4. **Export tetap CSV streaming**, bukan `maatwebsite/excel`. Paket itu mem-pin `phpoffice/phpspreadsheet ≤ 1.30.2` yang tidak dapat dipasang di PHP 8.5.
5. **Form produk tetap 3 tab** (Umum / Atribut / Varian). Tab Inventaris, Pengiriman, dan Pengaturan Lanjutan milik WooCommerce tidak ditiru karena manajemen stok kuantitatif memang di luar desain bisnis; stok nyata hanya ada di Split Box.
6. **Diskon produk diinput dalam RMB, bukan Rupiah** (keputusan pemilik, 20 Nov 2026). Alasannya: inti diskon adalah potongan pada harga dasar produk — harga normal 100 yuan, saat diskon 90 yuan. Satuan RMB menjaga potongan tetap setara dengan modal aslinya, bukan nominal Rupiah yang ikut bergeser tiap kali rate berubah. Diskon dikonversi ke Rupiah **sekali** saat `Buat Pesanan` dan hasilnya dibekukan di `order_item_snapshots.discount_amount`, sehingga order lama tidak pernah terpengaruh perubahan rate. PRD §13.10 yang menulis "nominal Rp" adalah yang keliru dan perlu dikoreksi.
7. **Retensi log 3 hari, bukan 30 hari** (keputusan pemilik, 20 Nov 2026). Alasan: kapasitas disk VPS 50 GB; `activity_logs`/`auth_logs`/`admin_logs` tumbuh cepat. PRD §8.6/§23/§31 perlu dikoreksi menjadi 3 hari. Risiko sisa yang harus disadari: investigasi insiden yang lebih tua dari 3 hari tidak punya jejak, jadi kalau nanti ada sengketa pembayaran atau dugaan penyalahgunaan akun, bukti sistem sudah hilang. Mitigasi murah bila dibutuhkan nanti: kecualikan peristiwa bernilai bukti (verifikasi bayar, refund, perubahan status order, login gagal) dari pemangkasan, atau ekspor ke file sebelum `log:purge` berjalan.

## Deviasi yang disengaja (bukan bug)

| Area | WooCommerce | Mercatoria | Alasan |
|---|---|---|---|
| Data produk di order | Order membaca produk live | Snapshot immutable + salinan gambar | Order harus utuh walau produk dihapus permanen (PRD §46) |
| Hapus produk | Soft delete + trash + restore | Hard delete permanen | SKU boleh dipakai ulang; snapshot yang menjaga histori |
| Stok | Kuantitatif + backorder + low stock | Biner `tersedia` / `kosong`; kuantitas hanya di Split Box | PRD §6 menetapkan manajemen stok out of scope |
| Diskon | Coupon engine, tiered pricing | Nominal tetap `discount_amount` + jendela tanggal | Tidak ada harga grosir/reseller di model bisnis |
| Ongkir domestik | Shipping zone + kelas + resi | Tiga kaki biaya dari berat (CN lokal, CN–BTM, BTM–JKT); CO di marketplace | Pengiriman domestik diselesaikan pembeli di marketplace |
| Export laporan | — | CSV streaming | Lihat keputusan #4 |
| Tab form produk | 8 tab | 3 tab | Lihat keputusan #5 |

## Deviasi resmi: lihat `doc/DEVIASI-PRD.md`

Register keputusan pemilik dipindahkan ke **`doc/DEVIASI-PRD.md`** agar tidak terpecah dua dan bisa ditambah terus tanpa menyentuh laporan ini. Di sana ada:

- **A1–A4** keputusan arsitektur (paritas WooCommerce hanya UI, otoritas transisi, export CSV, form produk 3 tab).
- **D1–D5** deviasi isi PRD yang sudah disetujui (satuan diskon RMB, retensi log 3 hari, status produk 3 keadaan, preorder satu halaman, fee QRIS dibulatkan ke rupiah).
- **K1–K3** kandidat yang **belum** diputuskan (status `Selesai` wajib lewat `Sedang Dikemas`, arah koin share, retensi bell admin 90 hari).

Butir yang dirujuk sebagai `D1`/`D2` di tabel domain laporan ini mengacu ke register tersebut.

## Ringkasan per domain

| # | Domain (seksi PRD) | Butir diperiksa | Terpenuhi | Gap |
|---|---|---|---|---|
| 1 | Katalog, produk, rumus harga (§13, §14, §20, §21, §22.6, §46, §47) | 35 | 24 | 11 |
| 2 | Order, pembayaran, logistik (§16, §17, §18, §19, §34, §44, §51) | 40 | 28 | 12 |
| 3 | Koin, voucher, tier, rank (§9, §27, §50) | 32 | 24 | 8 |
| 4 | Split Box / sharing slot (§49) | 28 | 19 | 9 |
| 5 | User, keamanan, anti-spam, migrasi (§7, §8, §10, §11, §12, §45, §48) | 60 | 41 | 19 |
| 6 | Panel admin, CMS, email, SEO, laporan, log (§22–§26, §28–§31, §37–§41, §43) | 62 | 36 | 26 |
| | **Total** | **257** | **172 (67%)** | **85** |

Angka ini perlu dibaca dengan benar. Dua pertiga kebutuhan PRD sudah jalan, dan bagian yang paling sulit — mesin uang (rumus harga, snapshot, DP/pelunasan, denda), state machine 16 status, koin dan tier — justru termasuk yang paling matang dan paling banyak tesnya. Yang tersisa bukan inti bisnis, melainkan tiga lapis masalah yang berbeda sifatnya:

**Pertama, tiga kebocoran uang/barang di jalur Split Box dan tenggat waktu.** Ketiganya sudah saya buka sendiri filenya, bukan mengutip laporan agent. Sifatnya bukan "fitur belum dibuat" melainkan "alur yang sudah ada bisa berakhir dengan kerugian": uang pelanggan menggantung tanpa jalur refund, barang bisa dikirim padahal sudah direfund, dan order bisa hangus tanpa pelanggan pernah melihat tenggatnya.

**Kedua, kontrol akses yang tidak pernah ditegakkan.** Tidak ada satu pun middleware yang membaca state pelanggan, sehingga status `Blocked` — yang di PRD hanya boleh melihat dashboard — tetap bisa berbelanja. Ditambah allowlist crawler yang hanya mencocokkan User-Agent, seluruh pengaturan ban 3 lapis kehilangan arti: cukup mengirim UA `Googlebot` untuk membaca katalog anonim.

**Ketiga, keandalan yang menipu.** Ada dua tempat di mana tes hijau menyembunyikan kerusakan nyata: `ImageShieldTest` memeriksa isi file di `resources/` sementara browser meminta file di `public/js/` yang tidak pernah dibangun, dan `SlotUnavailable`/Split Box hanya diuji secara sekuensial sehingga jaminan atomik saat dua upload bersamaan belum pernah dibuktikan. Ini yang membuat saya menyarankan perbaikan tes, bukan hanya perbaikan kode.

## Detail per domain

Bagian ini hanya memuat butir yang **tidak** `TERPENUHI`. Butir yang sudah sesuai tidak diulang; jumlahnya dicatat per domain agar cakupan audit tetap terlihat.

### 1. Katalog, produk & rumus harga (§13, §14, §20, §21, §22.6, §46, §47)

Diperiksa 35 butir, **24 terpenuhi**. Termasuk yang sudah benar: hierarki Developer↔Game↔Produk→Varian, snapshot bebas produk live, hard delete yang menyisakan snapshot utuh, rumus `modal + 11% + CEILING 5.000` sekali di item, ongkir tiga kaki, dan bulk edit berat.

| Butir | Verdict | Bukti | Catatan |
|---|---|---|---|
| Diskon nominal Rp per produk (§13.10) | `MENYIMPANG (disengaja, D1)` | `ShippingCalculatorService.php:114-120`, label form `admin/products/form.blade.php:151-157` | Diskon diinput RMB lalu dikali rate; order menyimpan hasil konversinya dalam Rupiah (`CheckoutService.php:157`). Sudah diputuskan pemilik: bukan bug, PRD §13.10 yang perlu dikoreksi. Yang perlu dijaga hanya soal penamaan kolom — lihat "Konsekuensi D1". |
| Berat varian fallback ke berat induk (§13.4) | `SEBAGIAN` | `ProductVariant.php:97-104`; guard `ProductController.php:638-664` dipanggil di :213, :294, :866 | Guard hanya jalan saat simpan produk / bulk publish. `storeVariant()` (:969) dan `updateVariant()` (:990) tidak memanggilnya, jadi varian baru pada produk terbit bisa 0 gram → ongkir internasional Rp 0. |
| Batas ukuran gambar 1 MB / 2 MB (§13.6) | `MENYIMPANG` | `ProductFormRequest.php:116-118` (`max:6144`) | PRD: foto utama 1 MB, deskripsi 2 MB. Kode mengizinkan 6 MB. Bukti bayar sudah benar 1 MB (`UploadPaymentRequest.php:22`). |
| Konfirmasi hapus dengan warning jumlah order (§13.5) | `TIDAK ADA` | `admin/products/index.blade.php:343` | Hanya `confirm()` generik; jumlah order yang memakai produk tidak dihitung. |
| Section "Terakhir Dilihat" 4–5 produk (§13.11) | `TIDAK ADA` | — | `product_views` hanya dipakai untuk kuota view Crush/Ex/ONS. |
| Nama & keyword 8 kategori auto-group persis PRD (§14) | `SEBAGIAN` | `MerchCategorySeeder.php:16-23` | Nama beda (Stand vs Standee, Plushie vs Plush); keyword hilang antara lain shikisi, art board, akrilik, boneka, nuigurumi, keyring, apparel, kaos. Produk akan jatuh ke Other. |
| Search ikut membaca `merch_categories.name` + quick filter Rentang Harga (§13.13) | `SEBAGIAN` | `ProductSearchService.php:47-55`; `search/index.blade.php:179-218` | Kategori merch tidak dicari; tidak ada filter rentang harga. |
| Filter Ketersediaan "Kosong" (§13.7) | `MENYIMPANG` | `CatalogFilterService.php:26-28` | Dipaksa `whereRaw 1=0` karena `scopeVisible` hanya meloloskan produk bersetok → filter itu selalu kosong. |
| Urutan "Relevansi" (§13.7) | `SEBAGIAN` | `search/index.blade.php:212-218` | Tidak ada di UI; hasil selalu urut match nama lalu id. |
| Termurah/Termahal mengurutkan harga tayang (§13.7) | `SEBAGIAN` | `CatalogFilterService.php:47-57` | Mengurutkan `price_rmb` induk, bukan `final_price_bersih`. |
| Produk terkait 6 item lintas developer + scroll horizontal (§13.12) | `SEBAGIAN` | `ProductController.php:74-83` | Hanya `game_id` yang sama, render grid bukan scroll. |
| Modal "Lihat Full" preview deskripsi di admin (§13.6) | `SEBAGIAN` | `admin/products/form.blade.php:465-467` | Hanya thumbnail `max-height: 260px`. |
| Auto-split deskripsi > 5000px (§13.6) | `TIDAK ADA` | — | PRD sendiri menandainya opsional. |

### 2. Order, pembayaran & logistik (§16, §17, §18, §19, §34, §44, §51)

Diperiksa 40 butir, **28 terpenuhi**. Yang sudah kokoh: 16 status sesuai PRD, transisi satu pintu, timer 1×24 jam, denda 1.000/hari dengan pembekuan nominal, packing list, note to customer, dan aturan forfeit koin/voucher.

| Butir | Verdict | Bukti | Catatan |
|---|---|---|---|
| Uang masuk pada order `slot_sold` | `TIDAK ADA` | `PaymentProofService.php:64-105`; `OrderStatus.php:115-166`; `RefundService.php:31-47` | **P0.** Jika kunci slot gagal, order langsung `PembayaranGagal` (terminal, tanpa transisi keluar) sementara bukti transfer tetap tersimpan dan bell admin tetap berbunyi. `RefundService::blockedReason()` menolak karena tidak ada pembayaran `verified`. Uang sudah masuk tapi tidak bisa diverifikasi maupun direfund di sistem. |
| Kloter Split Box ditutup tapi order tidak dibekukan | `MENYIMPANG` | `SplitBoxService.php:163-196`; `OrderStatus.php:122-127` | **P0.** `closeBatchAndRefund()` membuat Refund `requested` tanpa mengubah status order, jadi order tetap `Ditahan` dan admin masih bisa memverifikasi lalu mengirim barang yang sudah direfund. |
| Countdown 7 hari Menunggu Pelunasan (§18.4, §19) | `TIDAK ADA` | `pickup_deadline_at` tidak dirender di `resources/views` mana pun | **P0.** Cron menegakkan hangus 7 hari, tapi pelanggan tidak melihat batas waktunya. Satu-satunya kontrol yang PRD berikan ke pelanggan tidak ada di layar. |
| Fee/platform/skema bisa diganti setelah "Buat Pesanan" (§16.1, §17.3) | `TIDAK ADA` | `routes/web.php:366-384` | Tidak ada route/controller-nya. Salah pilih platform = fee CO permanen salah tanpa jalur koreksi. |
| Tombol WA kontekstual per status (§18.2) | `TIDAK ADA` | `admin/orders/show.blade.php:337-456` | Tidak ada tautan `wa.me` di layar order. |
| Invoice memuat 2 badge Role/Tier + baris fee marketplace (§18.7) | `TIDAK ADA` | `frontend/order/invoice.blade.php:81,113-124` | Hanya fee QRIS yang dicetak. |
| Section "Tagihan Menunggu" di Order List + CTA "Bayar & Unggah Bukti" (§18.4–18.5) | `SEBAGIAN` | `profile/show.blade.php:93-118` | Ada di dashboard, tidak ada di `/orders`; tombolnya "Lihat". |
| Detail order admin mencetak skema FP/DP dan metode bayar (§18.1) | `SEBAGIAN` | `admin/orders/show.blade.php:64-106` | Skema dan metode tidak dicetak eksplisit. |
| `Selesai` bisa dari Menunggu Pelunasan (§19) | `MENYIMPANG` | `OrderStatus.php:148-154` | Harus lewat `Sedang Dikemas`. Perlu keputusan: ini tampaknya sengaja (packing dulu), tapi PRD menyebut admin cek manual lalu Selesai. |
| Event GA4 `admin_late_penalty_unlock`, `admin_hangus_permanent` (§51.2) | `TIDAK ADA` | `SettingsController.php:59` | Hanya ada setting `ga4_measurement_id`. |
| Default `feeShopeeFp` di JS 2000 vs server 109 (§17.3) | `MENYIMPANG` | `checkout/show.blade.php:381` vs `SettingsSeeder.php:25` | Jika baris setting hilang, layar menampilkan fee berbeda dari yang ditagih. |
| Item-level refund mengubah status order ke `dana_dikembalikan` (§34) | `SEBAGIAN` | `RefundService.php:75-160` | Hanya `refunded_qty` yang bertambah; status order tetap, sehingga tier tidak pernah direversal (lihat domain 4). |

### 3. Koin, voucher, tier & rank (§9, §27, §50)

Diperiksa 32 butir, **24 terpenuhi**. Aturan earn referral 1.000 / 3.000, 1% order selesai, maksimal diskon 5%, koin-voucher saling eksklusif, dan tier dihitung di `Sedang Diproses` sudah benar dan idempoten.

| Butir | Verdict | Bukti | Catatan |
|---|---|---|---|
| Share 5 koin per IP unik pengunjung link (§9.5) | `MENYIMPANG` | `ShareController.php:19-56` | Koin dikreditkan ke **IP si sharer sendiri** saat ia mem-POST, bukan saat pengunjung membuka `?ref=`. Route `share.store` juga tidak dipanggil view mana pun, jadi fitur ini praktis tidak terjangkau dari UI. Farm koin mungkin lewat IP Indonesia berganti-ganti (PRD sendiri menyebut pembatasan IP sebagai anti-farming), jadi ini masalah desain, bukan lubang keamanan. |
| Koin hasil refund & hadiah admin ikut kedaluwarsa (§9.3) | `MENYIMPANG` | `ExpireCoins.php:28-34`; `CoinWalletService.php:71` | Kedua tipe dikecualikan dari `coin:expire`, dan setiap kredit memakai `now()+365d` sehingga koin yang dikembalikan tidak mempertahankan masa berlaku aslinya seperti yang PRD minta. |
| Pengingat kedaluwarsa H-30, H-7, H-1 (§9.3) | `SEBAGIAN` | `NotifyExpiringCoins.php:40-63` | Hanya ada satu jendela H-30. |
| Partial refund: voucher jadi `hangus` + event forfeit (§9.3) | `SEBAGIAN` | `RefundService.php:219-223` | Voucher dibiarkan `used_at_checkout`; efeknya mirip hangus, tapi status dan event auditnya tidak tercatat. |
| Item-level refund mereversal tier (§50) | `TIDAK ADA` | `RefundService.php:75-160`; `Admin/RefundController.php:162-181` | `total_belanja` tetap terisi setelah refund per baris, sehingga tier pelanggan bisa terlalu tinggi. |
| `user_vouchers.status = expired` (§9.6) | `TIDAK ADA` | `UserVoucher.php:19` | Konstanta ada, tidak pernah ditulis; kedaluwarsa hanya dihitung lewat `isUsable()`. |
| Kolom "Sumber" di Koin Saya menampilkan label manusiawi (§9.9) | `SEBAGIAN` | `profile/coins.blade.php:38-67` | Mencetak enum mentah (`earned_order`); baris debit tampil "Aktif". |
| Koin dikirim lewat email + bell (§9.2) | `SEBAGIAN` | `CoinWalletService.php:76-81` | Hanya bell; tidak ada mail khusus koin. |

### 4. Split Box / sharing slot (§49)

Diperiksa 28 aturan, **19 terpenuhi**. Yang sudah benar dan teruji: kunci slot hanya saat unggah bukti bayar, atomik dan all-or-nothing, pair rule kumulatif, FIFO antar kloter, release saat reject/gagal/refund tapi tidak saat hangus, purge keranjang user lain, dan penutupan kloter dengan refund penuh.

| Aturan | Verdict | Bukti | Catatan |
|---|---|---|---|
| Auto-open kloter berikutnya + batas `max_auto_batches` (§49.10) | `TIDAK ADA` | migrasi `2026_10_28_155527`, `..._155530` | Kolom `max_auto_batches`, `auto_open_batch`, `is_auto_opened` tidak ada. Kloter hanya dibuka manual dari `SplitBoxManager`. Deadlock hot/normal berhenti sampai admin bertindak. |
| `split_role` tersimpan di snapshot untuk audit (§49.3) | `TIDAK ADA` | `OrderItemSnapshot.php:15-21`; `SplitBoxService.php:126-128` | Kolomnya ada tetapi tidak `fillable` dan tidak pernah ditulis. `split_box_slots.split_role` juga tidak pernah dipakai — peran diturunkan dari `product_attribute_values.modifier`. |
| Urutan akuisisi lock `lockForUpdate` (§49.6) | `SEBAGIAN` | `SplitBoxService.php:96-99, 200-206` | `lockForUpdate` dipakai tapi tanpa `orderBy('id')`; pengurutan batch dilakukan di PHP setelah fetch, jadi urutan lock bergantung DB → risiko deadlock antar-order saat upload bersamaan. |
| Stok per karakter di picker = jumlah semua kloter terbuka (§49.10) | `MENYIMPANG` | `SplitBoxPicker.php:136-154` | Batas qty memakai `max()` stok satu kloter, padahal render memakai `sum()`. Pembeli tidak bisa mengambil 2 karakter yang tersebar di dua kloter. |
| Satu baris order boleh dipenuhi gabungan beberapa kloter (§49.10) | `MENYIMPANG` | `SplitBoxService.php:198-215`; `SplitBoxFifoSchemaTest.php:34-40` | Perilaku saat ini dikodifikasi di tes: satu baris order tidak bisa dipecah antar kloter, sehingga bundle gagal walau stok total cukup. |
| Pembatalan `slot_sold` menilai seluruh bundle (§49.7) | `SEBAGIAN` | `SplitBoxService.php:244-259` | Kekurangan stok dideteksi per slot pemicu; kekurangan karakter lain menunggu pemicunya sendiri. |

### 5. User, autentikasi, keamanan, anti-spam, migrasi (§7, §8, §10, §11, §12, §45, §48)

Diperiksa 60 butir, **41 terpenuhi**. Yang sudah kokoh: transisi state 0–30/31–60/>60 hari, promosi Crush→Customer hanya saat `Pembayaran Diterima`, 2FA admin 6 digit/5 menit, honeypot, Turnstile, urutan resolusi IP `X-Forwarded-For` → `X-Real-IP` → `REMOTE_ADDR`, ban IP TTL 30 hari, buyer protection, dan tracking first-visit 30 hari.

| Butir | Verdict | Bukti | Catatan |
|---|---|---|---|
| Otorisasi berbasis state (§7.9) | `TIDAK ADA` | `routes/web.php:365-407`; middleware yang ada hanya `EnsureCheckoutReady` | **P0.** `Blocked` (dan Crush/Ex/ONS/Grace yang kuotanya habis) tetap bisa membuka katalog, mengisi keranjang, dan checkout. Tidak ada satu pun middleware yang membaca state. |
| Kuota 10 view ditegakkan (§7.9) | `TIDAK ADA` | `UserStateService.php:52-67` | Kuota dihitung dan ditampilkan, tapi halaman detail produk tidak pernah menolak setelah habis. |
| Crawler diverifikasi rDNS + forward DNS (§8.8) | `MENYIMPANG` | `DetectBotCrawler.php:49-53` | **P0.** Hanya `str_contains()` pada User-Agent. Siapa pun yang mengirim UA `Googlebot` melewati guest barrier (`AllowCrawlerOrAuth.php:25`) dan ban IP (`EnforceIpBlacklist.php:19`), sehingga seluruh katalog terbaca anonim dan ban 3 lapis jadi sia-sia. |
| Image shield sisi klien benar-benar tersaji (§8.10) | `TIDAK ADA` | `product/show.blade.php:762` memanggil `asset('js/image-protection.js')`; `public/js/` hanya berisi `app-modal.js` dan `admin/`; `vite.config.js:7` tidak memuat file itu | **P0.** Produksi membalas 404, jadi blokir klik-kanan/drag/long-press tidak pernah aktif. Watermark server-side tetap jalan. `ImageShieldTest.php:6-10` hanya membaca file di `resources/`, sehingga tesnya hijau padahal aset tidak pernah dikirim ke browser. |
| View dihitung per pembukaan, bukan per produk (§7.9) | `MENYIMPANG` | `UserStateService.php:59` | `firstOrCreate` membuat produk yang sama dibuka 3x tetap dihitung 1. |
| Countdown Ex/ONS dihitung dari tanggal yang benar (§7.17) | `MENYIMPANG` | `UserStateService.php:92-106` | Semua state memakai `email_verified_at + 30` — untuk Ex/ONS seharusnya dihitung dari order terakhir yang terputus. |
| Tautan verifikasi email berlaku 24 jam (§7.4) | `MENYIMPANG` | `config/auth.php` tidak menyetel `verification.expire` | Memakai default Laravel 60 menit. |
| Retensi log 30 hari (§8.6) | `MENYIMPANG (disengaja, D2)` | `SettingsSeeder.php:96` → `log_retention_days = 3` | Disengaja demi storage VPS; PRD yang dikoreksi. |
| Unban Membersihkan Riwayat IP (§10.5) | `TIDAK ADA` | `Admin/SpammerController.php:55-72` | `spammer_ips` tidak disentuh; IP lama tetap terban meski akun sudah dibuka. |
| Batas 2x unban → Blocked Permanen (§10.4) | `SEBAGIAN` | `SpammerController.php:82`; `RecheckUnblockGrace.php:38` | Penghitung ada, tapi tidak ada penanda permanen. |
| Unblock tersedia dari detail user (§10.4) | `SEBAGIAN` | Hanya dari `/office/spammers` | Menambahkan pelanggan Blocked ke daftar spammer justru akan mengunci identitasnya (`Spammer.php:42-54`). |
| Auto-ban 3x daftar tanpa belanja (§10.1) | `MENYIMPANG` | `RegisterRequest.php:151-231` | Terpicu oleh **galat validasi** (termasuk salah ketik password), bukan oleh 3 pendaftaran sukses; `no_purchase_3x` didefinisikan tapi tidak pernah ditulis. |
| State pelanggan hasil inject dihitung (§48.6) | `TIDAK ADA` | `Admin/InjectOrderController.php` tidak menulis `customers` | Pelanggan migrasi tidak punya baris `Customer`, sehingga badge state jatuh ke `mvp` dan cron melewatinya. |
| Badge di 5 lokasi (§45.4) | `SEBAGIAN` | `profile/show.blade.php:15-17` | Tidak ada di dropdown navbar, invoice PDF, dan detail user admin. |
| no_hp berubah harus verifikasi (§7.6) | `SEBAGIAN` | `ProfileController.php:114-117` | Hanya cek daftar spammer, tanpa OTP. |
| Amnesti kunjungan dari IP luar (§12) | `TERPENUHI` | `TrackVisitor.php:20-66`, `GeoIpShareTest.php` | — |

### 6. Panel admin, CMS, email, SEO, laporan & log (§22–§26, §28–§31, §37–§41, §43)

Diperiksa 62 butir, **36 terpenuhi**. Yang sudah kokoh: 12 cron terjadwal di jam yang benar, kill-switch email benar-benar memotong sebelum SMTP dan tercatat `suppressed_maintenance`, 27 template email ter-seed, hero carousel lengkap, chart penjualan 30 hari, global search admin, dan packing list.

| Butir | Verdict | Bukti | Catatan |
|---|---|---|---|
| Event GA4 (§38, ±100 event) | `TIDAK ADA` | `components/ga4.blade.php:1-9` hanya memuat loader `config`; nol pemanggilan `gtag('event', …)` di seluruh repo | Seluruh taksonomi event PRD belum ada. Tidak ada GTM — sudah sesuai. |
| Retensi bell admin 30 hari (§41.1) | `MENYIMPANG` | `PurgeOldNotifications.php:30` | Admin bell dipangkas pada 90 hari. |
| Retensi log 30 hari (§23, §31) | `MENYIMPANG (disengaja, D2)` | `SettingsSeeder.php:96` (`log_retention_days = 3`) lalu diterapkan `PurgeRetainedLogs.php:28` | Sudah diputuskan pemilik: 3 hari demi storage VPS. PRD yang perlu dikoreksi. Risiko sisa: insiden lebih tua dari 3 hari tidak punya jejak. |
| Semua email keluar lewat `EmailTemplateService` + `email_logs` (§24.3) | `SEBAGIAN` | `EmailTemplateService.php:73`; `LogSentNotification.php:13` | Hanya 5 dari 27 kode terpasang. `OrderCreatedMail.php:22-28` dan `VoucherExpiringNotification.php:23` mengirim langsung, jadi email order tidak bisa diedit, tidak ter-log, dan lolos dari kill-switch. |
| Item bell admin bisa diklik (§22.4) | `TIDAK ADA` | `admin/layouts/admin.blade.php:392-400` | `target_url` disimpan tapi dirender sebagai teks. |
| Bulk mark read/unread/delete di pusat notifikasi (§43.6) | `TIDAK ADA` | `frontend/profile/notifications.blade.php:37-41` | Tombolnya ada tanpa handler/route. |
| Item bell: ikon 40×40 + deskripsi 2 baris + latar belum dibaca (§43.4) | `TIDAK ADA` | `components/notification-bell.blade.php:29-33` | Hanya judul + waktu relatif. |
| Meta/OG per halaman untuk produk, game, developer (§29) | `SEBAGIAN` | `AppServiceProvider.php:60-72` | Hanya home, page, dan preorder yang punya meta; halaman katalog — yang paling bernilai untuk SEO — memakai meta global kosong. JSON-LD `BreadcrumbList` juga tidak ada (`SeoMetaService.php:34-64`). |
| Section "Penawaran Terbaik" di home (§40.3) | `TIDAK ADA` | `HomeController.php:34-41,84` | `bestOffers` dihitung lalu tidak pernah dirender. |
| Sistem toast 4 tipe (§40.9) | `TIDAK ADA` | hanya komentar di `CartController.php:34` | Modal custom sudah ada (`public/js/app-modal.js`), toast belum. |
| Hanya modal, tanpa dialog browser (§30) | `SEBAGIAN` | `admin/orders/index.blade.php:258`; `admin/orders/show.blade.php:348` | `confirm()`/`alert()` masih dipakai di 10+ view admin. |
| Tombol WA floating (§30) | `TIDAK ADA` | `partials/_navbar.blade.php:80` | Hanya tautan sosial/WA kondisional di dashboard. |
| Rich text editor template email (§24.3) | `TIDAK ADA` | `admin/email-templates/index.blade.php:21,35` | Masih `textarea` biasa. |
| `APP_LOCALE = id` (§31) | `MENYIMPANG` | `config/app.php:81` | Default `en`. UU PDP dan seluruh UI berbahasa Indonesia. |
| Preorder: simpan sebagai halaman baru (§26) | `MENYIMPANG` | `PreorderPageController.php:59-72` | Satu halaman tetap `/preorder-baru` — konsisten dengan commit terakhir, tapi berbeda dari PRD. |
| Blok builder divider/kolom/spacer/HTML (§26) | `TIDAK ADA` | `resources/js/cms-editor.js:37-58,103` | Hanya banner, teks, dan galeri 3–5 foto. |
| FAQ accordion + meta title halaman CMS (§25) | `SEBAGIAN` | `frontend/page/show.blade.php:37`; `PageFormRequest.php:30` | HTML mentah; hanya `meta_description`. |
| Aktivitas log dikelompokkan per sesi (§39) | `TIDAK ADA` | `LogController.php:69-77` | Ditampilkan sebagai daftar datar. |
| Polling bell memperhatikan tab tersembunyi + toast (§43.8) | `SEBAGIAN` | `layouts/app.blade.php:79-91` | Hanya badge; tanpa Visibility API dan tanpa toast. |
| Warna accent panel admin | `MENYIMPANG` | `admin/layouts/admin.blade.php` (indigo `#4F46E5`), `DESIGN-ADMIN.md` (accent `#FFB300`), PRD §22.1 (`#4FC3F7`) | Tiga sumber, tiga warna. Sidebar `#1E1E2D` dan font Schibsted Grotesk sudah sesuai `DESIGN-ADMIN.md`. |

## Gap P0

Semua butir di bawah sudah saya buka sendiri filenya; yang berasal dari auditor saya buang atau turunkan bila tidak terkonfirmasi.

| # | Gap | Bukti | Dampak |
|---|---|---|---|
| 1 | Uang masuk pada order `slot_sold` tidak bisa diverifikasi maupun direfund | `PaymentProofService.php:64-105`; `OrderStatus.php:115-166`; `RefundService.php:31-47` | Order sudah terminal `PembayaranGagal` (tanpa transisi keluar) padahal bukti transfer tersimpan dan bell admin berbunyi. `blockedReason()` menolak karena tidak ada pembayaran `verified`. Uang pelanggan menggantung di luar sistem. |
| 2 | Kloter Split Box ditutup tanpa membekukan order | `SplitBoxService.php:163-196`; `OrderStatus.php:122-127` | Order tetap `Ditahan`, jadi admin masih bisa memverifikasi dan mengirim barang yang sudah diajukan refund. Barang keluar **dan** uang kembali. |
| 3 | Countdown 7 hari Menunggu Pelunasan tidak pernah dirender | `pickup_deadline_at` nol kemunculan di `resources/views` | Cron menegakkan hangus (koin/voucher hangus, tanpa refund), tapi pelanggan tidak pernah melihat tenggatnya. |
| 4 | Tidak ada otorisasi berbasis state | `routes/web.php:365-407`; tidak ada middleware state | Pelanggan `Blocked` dan yang kuota view-nya habis tetap bisa belanja. PRD §7.9 menyatakan Blocked hanya boleh melihat dashboard. |
| 5 | Allowlist crawler hanya cocokkan User-Agent | `DetectBotCrawler.php:49-53` | UA `Googlebot` palsu membuka katalog anonim **dan** melewati ban IP 3 lapis. |
| 6 | Asset image shield tidak pernah dibangun | `product/show.blade.php:762`; `vite.config.js:7`; `public/js/` | 404 di produksi; proteksi klik-kanan/drag mati, dan `ImageShieldTest` memberi rasa aman palsu. |
> Dua butir yang sebelumnya masuk P0 — satuan diskon RMB (§13.10) dan retensi log 3 hari (§23/§31) — sudah diputuskan pemilik sebagai deviasi resmi dan dipindahkan ke daftar D1/D2. P0 yang tersisa: **enam**, semuanya soal uang/barang atau kontrol akses yang tidak bisa dibenarkan oleh alasan operasional.

## Gap P1

| # | Gap | Bukti |
|---|---|---|
| 1 | Item-level refund tidak pernah mengubah status order ke `dana_dikembalikan`, sehingga `total_belanja` dan tier tidak direversal padahal koin dikembalikan | `RefundService.php:75-160`; `Admin/RefundController.php:162-181` |
| 2 | Auto-open kloter Split Box (§49.10) tidak ada; kolom `max_auto_batches`/`auto_open_batch`/`is_auto_opened` tidak pernah dibuat | migrasi `2026_10_28_155527`, `..._155530` |
| 3 | `split_role` tidak pernah ditulis ke snapshot → jejak audit peran hot/normal hilang | `OrderItemSnapshot.php:15-21`; `SplitBoxService.php:126-128` |
| 4 | Urutan akuisisi `lockForUpdate` tidak deterministik (tanpa `orderBy('id')`) → risiko deadlock saat dua upload bersamaan | `SplitBoxService.php:96-99, 200-206` |
| 5 | Picker memakai `max()` stok satu kloter, bukan `sum()` antar kloter terbuka | `SplitBoxPicker.php:136-154` |
| 6 | Satu baris order tidak bisa dipenuhi gabungan beberapa kloter | `SplitBoxService.php:198-215`; dikodifikasi di `SplitBoxFifoSchemaTest.php:34-40` |
| 7 | ~~Berat varian tanpa fallback → ongkir Rp 0~~ **BUKAN GAP (diverifikasi ulang)** | `VariantFormRequest.php:42` mewajibkan `weight_gram`; `ProductVariant.php:41-68` menyembunyikan produk otomatis saat varian terakhir bersetok hilang |
| 8 | Batas ukuran gambar produk 6 MB, PRD 1–2 MB | `ProductFormRequest.php:116-118` |
| 9 | Countdown/timer CO juga tidak muncul di daftar order; "Tagihan Menunggu" tidak ada di `/orders` | `profile/show.blade.php:93-118` |
| 10 | Fee/platform/skema tidak bisa diperbaiki setelah "Buat Pesanan" (§16.1) | `routes/web.php:366-384` |
| 11 | Tombol WA kontekstual per status tidak ada (§18.2) | `admin/orders/show.blade.php:337-456` |
| 12 | Invoice tanpa 2 badge Role/Tier dan tanpa baris fee marketplace (§18.7) | `frontend/order/invoice.blade.php:81,113-124` |
| 13 | Koin hasil refund dan hadiah admin tidak pernah kedaluwarsa; masa berlaku asli tidak dipertahankan | `ExpireCoins.php:28-34`; `CoinWalletService.php:71` |
| 14 | Share koin dikreditkan ke IP si sharer, bukan pengunjung link; route tidak dipanggil view mana pun | `ShareController.php:19-56` |
| 15 | Pengingat kedaluwarsa koin hanya satu jendela H-30; H-7 dan H-1 tidak ada (§9.3) | `NotifyExpiringCoins.php:40-63` |
| 16 | ~~Tautan verifikasi email 60 menit, PRD 24 jam~~ **SELESAI** — `config/auth.php` menyetel `verification.expire = 1440` | `config/auth.php` |
| 17 | Unban tidak membersihkan `spammer_ips`; tidak ada penanda Blocked Permanen | `Admin/SpammerController.php:55-97` |
| 18 | Keyword & nama 8 kategori auto-group belum lengkap → banyak produk jatuh ke Other | `MerchCategorySeeder.php:16-23` |
| 19 | Filter Ketersediaan "Kosong" selalu kosong; urutan "Relevansi" tidak ada | `CatalogFilterService.php:26-28`; `search/index.blade.php:212-218` |
| 20 | Event GA4 `admin_late_penalty_unlock`, `admin_hangus_permanent` tidak ada | `SettingsController.php:59` |
| 21 | Email order dikirim langsung, bukan lewat template: tidak ter-log, tidak bisa diedit admin, dan lolos kill-switch | `CheckoutService.php:185`; `OrderCreatedMail.php:22-28` |
| 22 | Retensi bell admin 90 hari, PRD 30 hari | `PurgeOldNotifications.php:30` |
| 23 | Seluruh taksonomi event GA4 (§38, ±100 event) belum ada — hanya loader `config` | `components/ga4.blade.php:1-9` |
| 24 | Meta/OG produk, game, dan developer kosong; JSON-LD `BreadcrumbList` tidak ada | `AppServiceProvider.php:60-72`; `SeoMetaService.php:34-64` |
| 25 | `APP_LOCALE` masih `en` padahal seluruh UI berbahasa Indonesia | `config/app.php:81` |
| 26 | Item bell admin tidak bisa diklik (`target_url` disimpan tapi tidak dirender sebagai tautan) | `admin/layouts/admin.blade.php:392-400` |
| 27 | Tombol bulk mark read/unread/delete di pusat notifikasi tidak punya handler maupun route | `frontend/profile/notifications.blade.php:37-41` |
| 28 | `confirm()`/`alert()` bawaan browser masih dipakai di 10+ view admin, melanggar aturan modal-only (§30) | `admin/orders/index.blade.php:258`; `admin/orders/show.blade.php:348` |

## Catatan verifikasi batch (koreksi laporan)

1. **Revert varian weight tidak pernah ada di commit.** Guard-nya — `VariantFormRequest.php:42` (`weight_gram` wajib) dan `ProductVariant::booted()` (`ProductVariant.php:41-68`) — sudah masuk lewat `54dd3fc` dan `f7f2f0c` sebelum batch ini, dan tidak diubah di dalamnya. `e0104be` hanya menyentuh dokumen ini; tidak ada commit revert. Klaim laporan sebelumnya bahwa revert "sudah di-commit" keliru.
2. **Gerbang sebelum production — static analysis belum dikonfigurasi.** Tidak ada `phpstan.neon`, tidak ada job CI, dan `vendor/larastan/larastan/extension.neon` tidak ada di instalasi vendor sehingga Larastan tidak termuat. Klaim "Pint bersih" tidak boleh dipakai sebagai bukti kualitas sampai Pint + PHPStan/Larastan level 5 (syarat Backlog) bisa dijalankan dan outputnya ditempel.
3. **30 test gagal di environment lokal (PHP Windows).** `php vendor/bin/pest` → **1009 lulus, 30 gagal**; semuanya jalur gambar — **10 grup** (`GameDeveloperPhotoTest`, `HeroSlideTest`, `HeroSlideUploadTest`, `ImageOptimizerServiceTest`, `ImageWebpPipelineTest`, `ProductDuplicateCopyTest`, `ProductImageCleanupTest`, `ProductImageUploadTest`, `SettingsEffectTest`, `WatermarkTest`). Akar masalah: `is_writable()` PHP mengembalikan `false` di mesin ini padahal `file_put_contents()` berhasil menulis, sehingga Intervention Image melempar `NotWritableException` ("Directory is not writable"). Ini artefak environment, bukan bukti kode rusak — tetapi **bukan** suite hijau. Wajib diverifikasi di CI sebelum production; jangan klaim "full suite green" sampai ada hasil CI.
4. **Koreksi item 3: 30 image fail = environment-dependent, bukan kode, dan kini hijau.** Per 2026-11-21 ketiga penanda bernilai `true` — `is_writable(storage_path())`, `is_writable(storage_path('app/private/products'))`, `extension_loaded('gd')` — dan 10 grup test gambar dijalankan eksplisit → **59 lulus, 0 gagal, 0 skip**, jadi tidak ada test yang diloloskan dengan cara di-disable. Perubahan terjadi di luar git: tidak ada commit yang menyentuh test gambar setelah `4b63e48` (2026-11-11), sedangkan klaim 30 gagal dicatat di `e9bc653` (2026-11-21 00:55). Kandidat penyebab ketidakstabilan: ACL warisan OneDrive `Everyone:(DENY)(DC)` — detail di `doc/OPS-DEPLOY.md`. **Kalau 30 fail muncul lagi: cek `is_writable()` + ACL OneDrive dulu sebelum menyalahkan kode.**

## Catatan sebelum production (belum diperbaiki)

1. **`buyer_protection` menandai "email ini pelanggan"** ke pengunjung form register (`app/Http/Requests/Auth/RegisterRequest.php:119`, test `tests/Feature/RegisterTest.php:198`). Ini enumerasi parsial yang disengaja untuk UX buyer protection; keputusan produk, bukan bug yang diperbaiki diam-diam.
2. **Jalur batas 3x daftar menaruh error di `no_hp`, bukan `email`** (`app/Http/Requests/Auth/RegisterRequest.php:127-129`). Pesannya sudah generik, tetapi field yang error bisa membedakan kondisi "sudah 3x daftar" dari kondisi identitas lain.
3. **30 test gagal di environment lokal** — terverifikasi Gate A1+A2: 30/30 jalur gambar/media, tidak ada auth/register/reset/2FA. Detail di item 3 "Catatan verifikasi batch" di atas.
4. **`UploadedFile::fake()->image()` rapuh bila `sys_temp_dir` hilang** — `tmpfile()` mengembalikan `false`, lalu `TypeError: fwrite(): Argument #1 ($stream) must be of type resource, false given` di `vendor/laravel/framework/src/Illuminate/Http/Testing/FileFactory.php:97`. Itu artefak environment lokal (bukan kode repo, tidak ada `sys_temp_dir` di repo); belum diverifikasi di CI.
5. **Race condition payment (jarang, bukan blocker).** `PaymentProofService::upload()` memakai read-then-write `$alreadyUploaded` (`app/Services/Order/PaymentProofService.php:36-44`) lalu `Payment::create` (`:65`) tanpa `lockForUpdate`. Dua request yang benar-benar bersamaan bisa sama-sama melihat `PENDING = 0` lalu sama-sama membuat Payment. Double-click sequential sudah ditutup — `:40` kini berlaku juga untuk denda (commit `993a5f4`) — tetapi true-concurrent butuh `lockForUpdate` pada order atau unique constraint parsial.
6. **Utang gaya lama di `app/Helpers/helpers.php` (batch terpisah).** Pint tidak bisa menulis di environment lokal — `is_writable()` mengembalikan `false` (artefak sama dengan item 3) — dan versi file ini sebelum pekerjaan nomor order sudah gagal 3 fixer: `fully_qualified_strict_types`, `unary_operator_spaces`, `not_operator_with_successor_space`. Bukan berasal dari pekerjaan nomor order; normalisasi menunggu batch gaya terpisah, bukan disentuh diam-diam.
7. **Dua format `invoice_number` koeksistensi.** `Order::booted()` menurunkan invoice dari `substr(no_order, 4)`, jadi order lama `MER-ABCD-0001` → `INV-MER-ABCD-0001` (17 char) dan order baru `MER-0001` → `INV-MER-0001` (12 char). Keduanya muat di kolom `string(20)`, jadi tidak perlu migration pelebaran; konsekuensinya laporan/CS harus menerima dua bentuk nomor invoice.
8. **Mojibake dari tool edit (insiden, sudah diperbaiki di `48f9689`).** Tool edit sesi lain menghasilkan mojibake pada `—` / `→` / `×`: karakter UTF-8 salah di-decode sebagai CP1252 lalu di-encode ulang, sehingga satu em dash menjadi tiga karakter sampah. Yang terkena **string user-facing**: deskripsi transaksi koin (`"Bonus referee — pembayaran pertama order …"`, `"Bonus referral — referee …"`) dan pesan `InvalidOrderTransitionException` (`… → …`). Total 29 baris di `app/Services/Order/OrderStatusService.php` (26) + `app/Services/Cart/CheckoutService.php` (3). Dipulihkan dengan restore dari HEAD lalu re-apply perubahan minimal, sehingga diff tinggal 4 baris. **Kalau mojibake muncul lagi, periksa tool edit + encoding, bukan kodenya.** Contoh byte rusaknya sengaja tidak ditempel di dokumen ini supaya pola grep pendeteksinya tetap bisa dipakai sebagai alarm.
   Sisa **26 kemunculan di 10 file** setelah `OrderTimeoutTest.php:34` dibersihkan di `96918f7` — semuanya komentar dan judul test, **nol di `app/` produksi**: `tests/Feature/OrderStatusTest.php:65,90`, `PaymentProofCleanupTest.php:44`, `SlotSoldTest.php:15,33,46,60`, `SplitBoxBatchTest.php:22`, `SplitBoxCartTest.php:12,34,55`, `SplitBoxLockTest.php:23,37`, `SplitBoxPairTest.php:13,26,30,37,50,56,67`, `SplitBoxReleaseTest.php:15,33,46,60`, `TierPartialRefundTest.php:29`, dan `database/migrations/2026_10_28_113536_create_orders_table.php:23`. Belum dibersihkan karena di luar scope; **bersihkan sebelum rilis** sebagai batch terpisah. Non-produksi dan tidak user-facing, jadi bukan blocker.
9. **`down()` migration deadline mengembalikan nama key, tetapi tidak mengembalikan value.** `2026_11_21_163015_rename_payment_deadline_setting_to_hours::down()` mengubah `payment_deadline_hours` kembali ke `payment_deadline_days` tanpa menyentuh `value`. Jadi rollback menghasilkan **nama lama + value 24**, bukan 7. Ini by design: 7 adalah bug (tenggat jadi 7 jam, bukan 24), bukan state yang perlu dipulihkan.
10. **Email perubahan status & penolakan bukti: template ADA di DB, yang tidak ada adalah kode yang mengirimnya.** `database/seeders/EmailTemplateSeeder.php` menyemai **28 template** sebagai row DB, termasuk `payment_rejected` (:22) dan `order_status_changed` (:23), lengkap dengan subject + body. Mesin `EmailTemplateService::override($code, …)` berfungsi dan sudah dipakai 5 notifikasi lain (`admin_otp`, `cart_reminder`, `admin_payment_notification`, `user_gift_notification`, `verify_email`). Yang tidak ada: (a) view Blade di `resources/views/emails/` — hanya ada `order-created.blade.php`; (b) `OrderStatusChanged` di-dispatch di `app/Services/Order/OrderStatusService.php:114` tetapi tanpa listener (`app/Listeners` hanya berisi `LogSentNotification` dan `SuppressCustomerEmailWhenPaused`); (c) jalur tolak bukti (`app/Http/Controllers/Admin/OrderPaymentController.php`) tidak mengirim mail maupun notifikasi apa pun.
    **Koreksi versi sebelumnya di dokumen ini:** catatan lama menyebut template "tidak ada sama sekali" — itu salah, hasilnya dari hanya memeriksa view Blade dan kelas Mail tanpa memeriksa seeder. Yang benar: template ada sebagai row DB dan bisa diedit lewat halaman admin, tetapi tidak ada kode yang mengirimnya. Konsekuensi estimasi backlog: tinggal membuat listener/notification yang memanggil `override('order_status_changed', …)` dan `override('payment_rejected', …)` — **bukan** menulis template dari nol. Thread terpisah.
    **Status:** sebagian sudah ditutup lewat dua send-site eksplisit (`orders:expire-unpaid` → `OrderStatusChangedNotification`, `OrderPaymentController::reject` → `PaymentRejectedNotification`). Yang masih backlog: listener generik, lihat item 11.
11. **Listener generik `OrderStatusChanged` masih backlog — dan berisiko double email.** Event `App\Events\OrderStatusChanged` di-dispatch di `app/Services/Order/OrderStatusService.php:116` tanpa listener. Kalau nanti dibuat listener generik, transisi `ditahan → menunggu_pembayaran` (jalur tolak bukti, `app/Http/Controllers/Admin/OrderPaymentController.php:85`) **harus di-skip**, karena transisi itu sudah mengirim `payment_rejected` (`PaymentRejectedNotification`) di send-site yang sama. Tanpa skip, satu aksi tolak = dua email. Alasan listener generik belum dibuat sekarang: hazard overlap dengan template `payment_verified`, `order_completed`, `settlement_reminder`, dan `order_hangus`.
12. **`template_code` di `email_logs` tidak konsisten antar jalur.** Baris `sent` mencatat `class_basename($event->notification)` (`app/Listeners/LogSentNotification.php:31`), sedangkan baris `suppressed_maintenance` mencatat header `X-Mercatoria-Template` (`app/Listeners/SuppressCustomerEmailWhenPaused.php:55`) — yaitu kode template DB. Untuk notifikasi baru, nama kelas dan kode template berbeda (mis. `OrderStatusChangedNotification` vs `order_status_changed`), sehingga laporan email_logs tidak bisa diagregasi per template tanpa normalisasi. Backlog.
13. **Caveat migrasi data `2026_11_21_171500_add_link_to_order_email_templates`.** Dua hal yang harus diingat saat operasi:
    - **`down()` menimpa edit admin.** Rollback mengembalikan body `order_status_changed` dan `payment_rejected` ke teks bawaan seeder (tanpa `{{link}}`). Kalau admin sudah mengedit body kedua template itu sesudah migrasi, rollback menghapus edit tersebut. Karena itu rollback hanya untuk kasus migrasi salah, bukan operasi rutin. Komentar yang sama ada di file migrasinya.
    - **Row hilang di produksi = no-op senyap.** `up()` memakai `where('code', …)->update(…)`; kalau row tidak ada (terhapus manual / data corrupt), update-nya tidak berefek dan tidak melempar error — email akan terkirim tanpa `{{link}}` tanpa ada alarm. Guard ini benar untuk fresh install (seeder yang menyiapkan), tetapi di produksi artinya: kalau row hilang, **pulihkan lewat halaman admin Email Template atau jalankan `EmailTemplateSeeder`**, lalu cek ulang bahwa body memuat `{{link}}`.

## Backlog UI — belum dikerjakan (B2–B6)

Diparkir sampai ada instruksi eksplisit. Jangan dikerjakan sekarang.

- **B2 design system:** `<x-button>` (primary/secondary/danger/ghost), `<x-card>` (slot header/body/footer), `<x-input>` (label/error/hint/prefix/suffix), `<x-alert>` (error/warning/info/success); migrasi bertahap cart → checkout → pay → orders → product → catalog.
- **B3 layout & overflow:** 8 blok `<style>` inline dipindah ke `resources/css/app.css` — `cart/index.blade.php:18-106`, `product/show.blade.php:43-484`, `checkout/show.blade.php:17-136`, `order/pay.blade.php:8-27`, `orders/index.blade.php:8-42`, `order/show.blade.php:8-64`, `search/index.blade.php:8-139`, `catalog/game.blade.php:8-101`. Satu pola container; hilangkan `translateX(-50%)` (overflow 1268 vs 1300).
- **B4 state & feedback:** halaman sukses pembayaran, spinner global (cart/checkout/pay), confirm hapus cart, komponen `<x-empty>`.
- **B5 copy:** satu format harga (`Rp1.000`), "Full Payment" → "Bayar Penuh", "Down Payment" → "DP", judul checkout/pay disatukan.
- **B6 sisa SEDANG/RENDAH:** breadcrumb, nav active cart/orders, modal/confirm, lebar pay 640px, font Roboto vs layout, skala tipografi, cancel order, empty class seragam, layout login, nama route `catalog.game` + dead method `CatalogController@game`.

## Checklist Agent 2 — order number (SELESAI)

Selesai dan ter-commit. Format final `MER-{4+ digit}` global monoton via tabel `order_sequences`; format lama `MER-XXXX-NNNN` tetap valid.

- **`a6a8596` `feat(order)`** — generator global + tabel counter + `OrderSequenceSeeder` idempoten (regex dua format, `insertOrIgnore`, guard tidak menurunkan counter).
- **`a6b6535` `test(order)`** — 6 assertion format diperbarui: `PlaceOrderTest.php:20`, `InvoiceTest.php:20`, `InvoiceNumberTest.php:9` + `:46` (`INV-MER-…`), `Uat/CatalogOrderUatTest.php:97`, `Uat/DocComplianceRegressionTest.php:200-202`.
- **`9ece890` `chore(order)`** — `OrderFactory.php:18` ke format `MER-9xxx` (hindari tabrakan dengan counter) + `AMANDEMEN-v1.md:163` + catatan dua format invoice & utang gaya Pint di dokumen ini.

`InvoiceNumberTest.php:26-27` **sengaja tidak diubah** — itu uji koeksistensi format lama (`MER-AAAA-0001` / `MER-BBBB-0001` → `INV-MER-AAAA-0001`), bukan format produksi baru.

Full suite setelah semua commit: **30 gagal (env lokal, jalur gambar, 10 grup), 1 skipped (test row lock MySQL-only), 1017 lulus**; nol kegagalan regex format nomor order.

## Belum bisa dipastikan

1. **Keamanan paralel Split Box.** Semua tes berjalan sekuensial; apakah dua upload terakhir benar-benar terserialisasi di MySQL dengan `lockForUpdate` tanpa `orderBy('id')` hanya bisa dibuktikan oleh tes dua sesi paralel.
2. **Isi tabel `settings` di produksi.** Banyak default berbeda antara PHP dan JS (`fee_shopee_fp` 109 vs 2000, `qris_threshold`, `log_retention_days`, `heavy_watermark`). Perilaku nyata bergantung baris DB, bukan nilai fallback.
3. **Cron benar-benar berjalan.** `coin:expire`, `orders:hangus-expired`, `cart:remind`, `splitbox:check-batches` terdaftar di `routes/console.php`, tapi eksekusi hanya terbukti dengan `schedule:list` dan log di server.
4. **GA4 sama sekali belum terpasang.** Domain admin/sistem belum selesai diaudit; temuan sementara menunjukkan hanya ada setting `ga4_measurement_id` tanpa kode `gtag`.
5. **`heavy_watermark` dan `turnstile_required` aktif atau tidak** di produksi.
6. **Berat varian historis.** Jika ada produk variable yang sudah terbit dengan varian 0 gram sebelum guard dibuat, ongkirnya saat ini Rp 0. Perlu kueri data: `product_variants` dengan `weight_gram` null pada produk `is_active = 1`.

## Rekomendasi urutan kerja

Urutan ini saya susun berdasarkan risiko uang dan risiko hukum, bukan berdasarkan kemudahan.

1. ~~**Tutup tiga kebocoran uang/barang (P0 #1, #2, #3).**~~ **SELESAI 20 Nov 2026.** Yang dikerjakan: `PembayaranGagal` kini punya satu-satunya jalan keluar yaitu `DanaDikembalikan`, sehingga uang yang masuk pada order `slot_sold` bisa diverifikasi lalu direfund (`OrderStatus.php`, `OrderPaymentController.php`). `OrderPaymentController` menolak verifikasi dan penolakan bukti selama order masih punya refund berstatus `requested`, jadi kloter yang sudah ditutup tidak bisa lagi dikirim barangnya. Tenggat `pickup_deadline_at` kini tampil sebagai kartu "Batas Waktu Pelunasan & Pengambilan" beserta sisa hari dan konsekuensi hangus (`frontend/order/show.blade.php`). Regresi: `SlotSoldMoneyPathTest` (4 tes, termasuk bukti koin tidak kembali dua kali) dan `PickupDeadlineTest` (2 tes).
2. **Tegakkan state (§7.9) dan verifikasi crawler (§8.8).** Satu middleware state + pengecekan rDNS. Ini yang membuat ban 3 lapis dan pembatasan view punya arti.
3. **Bangun ulang asset image shield** ke pipeline Vite, lalu perbaiki `ImageShieldTest` agar memeriksa aset yang benar-benar diserve (bukan isi file sumber).
4. **Tinggal satu keputusan data yang belum diambil: batas ukuran gambar produk.** PRD 1 MB (foto) dan 2 MB (deskripsi), kode mengizinkan 6 MB. Menurut saya kode yang benar — foto dari Taobao memang besar dan mengecilkan batas hanya memindahkan pekerjaan kompresi ke admin. Kalau setuju, cukup koreksi PRD; kalau tidak, `ProductFormRequest.php:116-118` dan tesnya yang berubah.
5. **Sinkronkan dokumen, sekarang dengan daftar yang jelas.** Perbarui PRD mengikuti `doc/DEVIASI-PRD.md` (A1–A4 dan D1–D5), tambahkan komentar satuan pada kolom `discount_amount` yang berbeda Rupiah/RMB, lalu redaksi PII di `doc/kodingan/`. Tanpa ini, setiap AI atau developer baru akan membaca PRD dan "memperbaiki" kode yang sebenarnya sudah sengaja dibuat begitu.
6. **Lengkapi Split Box otomatis (§49.10)** — auto-open kloter dan `split_role` di snapshot. Ini fitur, bukan perbaikan; nilainya tinggi tapi tidak mendesak selama admin masih bisa membuka kloter manual.

## Status Pekerjaan

Diperbarui 21 Nov 2026. Satu baris per pekerjaan supaya tidak ada yang terlewat.
Status: **DONE** · **IN PROGRESS** · **BACKLOG** · **BLOCKED**.

| Item | Status | Commit/Bukti | Tanggal | Catatan |
|---|---|---|---|---|
| Auth 12/12 | DONE | `c40189a` | 21 Nov 2026 | Angka 12/12 berasal dari checklist audit, bukan dihitung ulang di sini. `c40189a` commit terakhir batch auth; 70 test auth/registrasi/reset/2FA ikut suite hijau. |
| Timeline order | DONE | `resources/views/components/order-timeline-row.blade.php` | 13 Nov 2026 | Temuan audit lama yang sudah basi: komponen riwayat status memang sudah ada dan dipakai `frontend/order/show.blade.php`. |
| Payment double-submit | DONE | `993a5f4` | 21 Nov 2026 | Kunci submit ganda bukti bayar denda + spinner. Sisa risiko true-concurrent ada di "Catatan sebelum production" #5. |
| Order number global MER-{4+ digit} | DONE | `9ece890` (`a6b6535`, `a6a8596`) | 21 Nov 2026 | Counter table + seeder idempoten + factory; format dikunci test. |
| UI cart migrasi x-button | DONE | `594882b` | 21 Nov 2026 | 3 titik tombol. CSS `.cart-go` dihapus (mati), `.cart-x` dipertahankan karena dipakai admin. JS tidak disentuh. |
| Order expiry + bell setting | DONE | `d2efca6`, `9878219` | 21 Nov 2026 | Bell baca `payment_deadline_hours` dari setting (bukan angka mati), dikunci test drift 48 jam. |
| Email notification expire + reject | DONE | `f2d6285`, `40a9abb`, `4f2428f` | 21 Nov 2026 | Dua send-site eksplisit; `{{link}}` masuk lewat migration data; `payment_rejected` di-skip kalau order sudah `pembayaran_gagal`. |
| GameSeeder escape apostrof | DONE | `f23b67d` | 21 Nov 2026 | `db:seed --class=GameSeeder` hijau, row tersimpan `Mr Love: Queen's Choice`. |
| Settings restore kurs + IP Terban casing | DONE | `673ece0` | 21 Nov 2026 | Regresi dari `928eb77`: info "Kurs terakhir diubah" hilang padahal controller masih mengirim `$rateLastChange`. |
| Settings toggle notif_admin_bukti_bayar + coverage | DONE | `1203f04`, `f80e8bb` | 21 Nov 2026 | Sekalian menutup bug input ganda: key ini dan `pause_customer_emails` dirender dua kali (kontrol khusus + loop generik). |
| UI 4 komponen dasar (button/card/input/alert) | DONE | `a3c9fc2`, `f120a19` | 21 Nov 2026 | Card punya fallback atribut `header`/`footer` karena workaround #61992. |
| Doc OPS-DEPLOY ACL OneDrive | DONE | `e7555c0` | 21 Nov 2026 | Mencatat risiko delete-pending + commit race, dan koreksi 30 image fail = environment. |
| UI admin audit (Gate 1) | IN PROGRESS | — | 21 Nov 2026 | Dikerjakan agent lain, read-only, belum ada commit. |
| B2 fee `fee_shopee_fp` = 2000 | DONE | `bb1b26a` | 21 Nov 2026 | Default 109 menjadi 2000, disamakan di 4 sumber: `SettingsSeeder`, default `SettingsController`, fallback `ShippingCalculatorService.php:186`, dan JS fallback `checkout/show.blade.php:381`. Tiga test dikunci ulang (`CheckoutFeeFallbackTest`, `CheckoutFormulaTest`, `SettingsSeederTest`). `fee_co_marketplace` tidak masuk `tagihan_web`, jadi tagihan customer tidak bergeser. |
| B2b–B2g migrasi halaman frontend lain ke x-button/x-card | BACKLOG | `a3c9fc2` (komponen siap) | — | Cart sudah selesai (`594882b`). Sisanya: checkout, pay, orders, product, catalog. |
| B3–B6 (style inline, halaman sukses, copy, sisa UI) | BACKLOG | — | — | Detail per butir ada di section "Backlog UI — belum dikerjakan (B2–B6)" di bawah. Tidak diduplikasi di sini. |
| `SplitBoxService.php:206` `orderBy('id')` | BACKLOG | — | — | Detail di "Backlog teknis" butir 1 di bawah. Kandidat deadlock, konsisten dengan tiga query yang sudah diperbaiki di `e53e11d`. |
| Laravel #61992 named slot | BLOCKED | PR #61992 (closed, tidak di-merge) | — | Menunggu upstream. Workaround atribut dipakai; detail di "Backlog teknis" butir 2. |
| GA4 events 10 minimum | BACKLOG | `resources/views/components/ga4.blade.php` | — | Snippet GA4 sudah dipasang; daftar 10 event minimum belum diimplementasikan. |
| 26 mojibake di `tests/` + 1 komentar migration | BACKLOG | "Catatan sebelum production" butir 8 | — | Non-production, non-user-facing. Wajib dibersihkan sebelum rilis. |
| ACL OneDrive (`DENY(DC)`) | BACKLOG | `doc/OPS-DEPLOY.md` | — | Keputusan user: bersihkan ACL atau pindahkan repo keluar OneDrive. Agent tidak boleh mengubah ACL sendiri. |
| `template_code` di `email_logs` konsisten | BACKLOG | "Catatan sebelum production" butir 12 | — | Jalur `sent` mencatat nama kelas, jalur suppressed mencatat kode template. |
| Listener generik `OrderStatusChanged` | BACKLOG | "Catatan sebelum production" butir 11 | — | Kalau dibuat, transisi `ditahan` ke `menunggu_pembayaran` wajib di-skip supaya tidak dobel dengan `payment_rejected`. |
| Varian 0 gram | DONE | Kueri `product_variants` join `products` `is_active = 1` | 21 Nov 2026 | **0 baris** — tidak ada varian 0 gram pada produk aktif, tidak perlu `UPDATE`, tidak ada risiko ongkir Rp 0. Konteks: 18 varian ber-`weight_gram` NULL memang ada, tetapi semuanya milik produk berstatus draft (id 7 dan 8, `is_active = 0`). Menjawab "Belum bisa dipastikan" butir 6. |
| Verifikasi cron schedule | DONE | `php artisan schedule:list` | 21 Nov 2026 | **18 command** terjadwal terdaftar dan tereksekusi (catatan awal menyebut 4 command — angka itu tidak cocok dengan keluaran perintah saat diperiksa; yang benar 18). Bukti eksekusi terakhir 2026-11-21 16:56:59 berasal dari laporan user, tidak diverifikasi ulang di sini. |
| Settings 18 field hilang | DONE | commit `feat(admin): lengkapi 18 setting field + ratchet 0` | 22 Nov 2026 | 18 key di `VALID_KEYS` yang tidak punya field dipulihkan: Security +9 (termasuk `turnstile_required`), Email +5 (`bell_*` 4 + `note_to_customer_max_chars`), Harga +2 (`payment_deadline_hours`, `price_rounding`), Koin +2 (dengan menghapus `continue` di `index.blade.php:28`). Ratchet `SettingsFormCoverageTest` 18 ke 0; regresi baru `SettingsRoundTripTest` (simpan per section + group tidak berpindah + tepat satu input per key). Full suite 1085 lulus, 1 skipped. |

Catatan tumpang tindih: baris BACKLOG yang detailnya sudah ditulis di section lain hanya menunjuk ke section itu, tidak menyalin isinya — supaya satu sumber kebenaran dan tidak ada dua versi yang bisa menyimpang. Section "Backlog teknis" dan "Backlog UI" di bawah tetap utuh, tidak diubah.

## Backlog teknis (tercatat, belum diperbaiki)

1. **`SplitBoxService.php:206` — `allocateFifo()` masih lock tanpa urutan.** Tiga query ber-lock lain sudah diberi `orderBy('id')` pada 21 Nov 2026 (`:96-99`, `:141-144`, `:178`), tetapi `SplitBoxBatchSlot::...->lockForUpdate()` di `allocateFifo()` belum. Kandidat deadlock yang konsisten dengan yang sudah diperbaiki. Perlu ditambah `->orderBy('id')` sebelum `lockForUpdate()` saat ada jendela untuk menyentuh jalur FIFO.
2. **Laravel #61992 — named slot pada komponen Blade.** Komponen `resources/views/components/card.blade.php` memakai atribut `header`/`footer` sebagai workaround, bukan named slot. Jangan ubah ke `<x-slot:header>` sampai bug upstream diperbaiki. Pantau rilis Laravel; setelah merge, workaround boleh dibongkar dan tes `UiComponentsTest` disesuaikan.
3. **`SettingsController.php:415` - numeric tanpa rule `min:1`.** 10 dari 18 key settings yang baru dipulihkan jatuh ke rule default `nullable|string`: `bell_*` (4), `note_to_customer_max_chars`, `payment_deadline_hours`, `login_lockout_minutes`, `forever_delete_enabled`, `share_restrict_id_only`, `bot_whitelist_*` (3). Admin mengosongkan field = nilai tersimpan `''`, dan efeknya nyata: `bell_polling_seconds` `''` = polling 0 ms (`layouts/app.blade.php:91`), `bell_per_page` `''` = `paginate(0)` (`ProfileController.php:310`), `payment_deadline_hours` `''` = tenggat 0 jam (`CheckoutService.php:127`). Belum dikerjakan karena file itu sedang dipegang agent lain - kerjakan setelah file bebas.
4. **`ensureDefaultSettings()` (`:277-330`) belum mencakup 14 dari 18 key itu** - hanya `SettingsSeeder` yang menyiapkannya. Di DB yang belum pernah di-seed, simpan pertama membuat row lewat `guessGroup()` (`:440-461`) yang default-nya `'display'`, sehingga key nyasar ke tab Umum dan memunculkan input duplikat. Blade sudah memasang default tampilan dari nilai seeder, tapi group tetap ditentukan `guessGroup()`. Fresh install wajib lewat `DatabaseSeeder` (`:16` memanggil `SettingsSeeder`).
5. **Split Box: tutup kloter + refund tidak bisa dijalankan dari admin (TINGGI, task terpisah).** `SplitBoxBatchController::closeRefund` (`:19`) punya route (`routes/web.php:352-353`) tapi tanpa GET page; Livewire `App\Livewire\SplitBoxManager` (`closeRefund` di `:122`) dan view `livewire/split-box-manager.blade.php` tidak di-mount di mana pun (nol route, nol `@livewire`; yang ter-mount hanya `split-box-picker` di `frontend/product/show.blade.php:592`). Akibat tambahan: notifikasi `split_batch_expired` (`app/Console/Commands/CheckSplitBoxBatches.php:27`) menautkan `/office/split-boxes/{id}/batches` yang tidak punya route (`route:list --path=split` hanya 2 route) sehingga selalu 404.

## Post-deploy check - settings field (wajib setelah rilis)

Langkah ini menutup risiko "row belum ada / group salah" yang tidak bisa dibuktikan dari test suite (test selalu menyalakan seeder).

1. Kueri 18 key, bandingkan dengan tabel di bawah:

```sql
SELECT `key`, `group`, `value` FROM settings WHERE `key` IN (
  'bot_whitelist_ai','bot_whitelist_search','bot_whitelist_social',
  'forever_delete_enabled','log_retention_days','login_lockout_minutes',
  'login_rate_limit_per_minute','share_restrict_id_only','turnstile_required',
  'bell_dropdown_limit','bell_per_page','bell_polling_seconds','bell_retention_days',
  'note_to_customer_max_chars','payment_deadline_hours','price_rounding',
  'voucher_birthday_min_belanja','voucher_birthday_nominal'
) ORDER BY `group`, `key`;
```

2. Hasil harus **18 baris**, group persis seperti tabel, dan `value` tidak kosong:

| group | key |
|---|---|
| `security` | `bot_whitelist_ai`, `bot_whitelist_search`, `bot_whitelist_social`, `forever_delete_enabled`, `log_retention_days`, `login_lockout_minutes`, `login_rate_limit_per_minute`, `share_restrict_id_only`, `turnstile_required` |
| `notification` | `bell_dropdown_limit`, `bell_per_page`, `bell_polling_seconds`, `bell_retention_days` |
| `email` | `note_to_customer_max_chars` |
| `pricing` | `payment_deadline_hours`, `price_rounding` |
| `coin` | `voucher_birthday_min_belanja`, `voucher_birthday_nominal` |

3. Buka `/office/settings`, cek tab **Security** (9 field), **Email** (5 field), **Harga** (2 field), **Koin** (2 field `voucher_birthday_*`). Tiap key harus muncul **tepat satu kali**; kalau muncul dua kali, artinya row-nya bergroup `display` dan jatuh ke tab Umum (lihat Backlog teknis butir 4).
4. Simpan satu nilai per tab, lalu jalankan ulang kueri untuk memastikan group tidak berpindah.
5. `turnstile_required`: env `TURNSTILE_REQUIRED` tetap **menang** atas nilai ini (disengaja, jalur darurat). Kalau env diisi, perubahan lewat UI tidak berefek - kosongkan env lalu `config:cache`.

