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
- **D1–D6** deviasi isi PRD yang sudah disetujui (satuan diskon RMB, retensi log 3 hari, status produk 3 keadaan, preorder satu halaman, fee QRIS dibulatkan ke rupiah, ukuran upload 6 MB / 10 MB).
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

**Pertama, tiga kebocoran uang/barang di jalur Split Box dan tenggat waktu.** Ketiganya sudah saya buka sendiri filenya, bukan mengutip laporan agent. Sifatnya bukan "fitur belum dibuat" melainkan "alur yang sudah ada bisa berakhir dengan kerugian": uang pelanggan menggantung tanpa jalur refund, barang bisa dikirim padahal sudah direfund, dan order bisa hangus tanpa pelanggan pernah melihat tenggatnya. **(Ketiganya sudah ditutup 20 November 2026 — riwayat di `doc/CHANGELOG.md`.)**

**Kedua, kontrol akses yang tidak pernah ditegakkan.** Tidak ada satu pun middleware yang membaca state pelanggan, sehingga status `Blocked` — yang di PRD hanya boleh melihat dashboard — tetap bisa berbelanja. Ditambah allowlist crawler yang hanya mencocokkan User-Agent, seluruh pengaturan ban 3 lapis kehilangan arti: cukup mengirim UA `Googlebot` untuk membaca katalog anonim.

**Ketiga, keandalan yang menipu.** Ada dua tempat di mana tes hijau menyembunyikan kerusakan nyata: `ImageShieldTest` memeriksa isi file di `resources/` sementara browser meminta file di `public/js/` yang tidak pernah dibangun, dan `SlotUnavailable`/Split Box hanya diuji secara sekuensial sehingga jaminan atomik saat dua upload bersamaan belum pernah dibuktikan. Ini yang membuat saya menyarankan perbaikan tes, bukan hanya perbaikan kode.

## Detail per domain

Bagian ini hanya memuat butir yang **tidak** `TERPENUHI`. Butir yang sudah sesuai tidak diulang; jumlahnya dicatat per domain agar cakupan audit tetap terlihat.

### 1. Katalog, produk & rumus harga (§13, §14, §20, §21, §22.6, §46, §47)

Diperiksa 35 butir, **24 terpenuhi**. Termasuk yang sudah benar: hierarki Developer↔Game↔Produk→Varian, snapshot bebas produk live, hard delete yang menyisakan snapshot utuh, rumus `modal + 11% + CEILING 5.000` sekali di item, ongkir tiga kaki, dan bulk edit berat.

| Butir | Verdict | Bukti | Catatan |
|---|---|---|---|
| Diskon nominal Rp per produk (§13.10) | `MENYIMPANG (disengaja, D1)` | `ShippingCalculatorService.php:114-120`, label form `admin/products/form.blade.php:151-157` | Diskon diinput RMB lalu dikali rate; order menyimpan hasil konversinya dalam Rupiah (`CheckoutService.php:157`). Sudah diputuskan pemilik: bukan bug, PRD §13.10 yang perlu dikoreksi. Yang perlu dijaga hanya soal penamaan kolom — lihat "Konsekuensi D1". |
| Berat varian fallback ke berat induk (§13.4) | ~~`SEBAGIAN`~~ **DITUTUP 27 Nov 2026.** Jalur CRUD varian sudah dijaga validasi (`VariantFormRequest`: `weight_gram` required `min:1` — kosong = ditolak), dan `storeVariant()`/`updateVariant()` kini menjalankan `enforcePublishRules()` sebagai defense-in-depth (produk terbit dengan varian tanpa berat/harga turun jadi draft). Regresi: `ProductWeightAndSortGuardTest` | `ProductController.php` | — |
| Batas ukuran gambar 1 MB / 2 MB (§13.6) | ~~`MENYIMPANG`~~ **DITUTUP 27 Nov 2026.** `ProductFormRequest` & `VariantFormRequest` kini foto utama/varian `max:1024` (1 MB) dan `description_image` `max:2048` (2 MB) sesuai PRD. Regresi: `ProductImageUploadTest` & `ImageWebpPipelineTest` disesuaikan (upload pipeline diuji dengan gambar ≤1 MB) | — | — |
| Konfirmasi hapus dengan warning jumlah order (§13.5) | ~~`TIDAK ADA`~~ **DITUTUP 27 Nov 2026.** Index produk `withCount('orderItems')`; pesan konfirmasi menyertakan jumlah order yang memakai produk. Regresi: `AdminUiFixTest` | — | — |
| Section "Terakhir Dilihat" 4–5 produk (§13.11) | `TIDAK ADA` | — | `product_views` hanya dipakai untuk kuota view Crush/Ex/ONS. |
| Nama & keyword 8 kategori auto-group persis PRD (§14) | ~~`SEBAGIAN`~~ **DITUTUP 27 Nov 2026.** Nama mengikuti PRD (Standee, Plush — slug lama dipertahankan agar URL/menu tidak rusak) + keyword PRD (shikisi, akrilik, boneka, nui, nuigurumi, gantungan, kaos, jaket, impression wear) | — | — |
| Search ikut membaca `merch_categories.name` + quick filter Rentang Harga (§13.13) | ~~`SEBAGIAN`~~ **SEBAGIAN→backend ditutup 27 Nov 2026.** Pencarian kini ikut mencocokkan nama kategori merch (`orWhereHas('merchCategory')`). Sisa yang masih terbuka hanya quick-filter rentang harga di view (domain UI). | `ProductSearchService.php` | — |
| Filter Ketersediaan "Kosong" (§13.7) | ~~`MENYIMPANG`~~ **DITUTUP 27 Nov 2026.** "Kosong" menampilkan produk aktif stok kosong; visibility katalog dipindah ke `CatalogFilterService::apply()` (lihat Gap P1 #90) | — | — |
| Urutan "Relevansi" (§13.7) | ~~`SEBAGIAN`~~ **DITUTUP 27 Nov 2026.** Opsi "Relevansi" eksplisit di dropdown search (lihat Gap P1 #91) | — | — |
| Termurah/Termahal mengurutkan harga tayang (§13.7) | ~~`SEBAGIAN`~~ **DITUTUP 27 Nov 2026.** `CatalogFilterService::sortByDisplayedPrice()` kini mengurutkan `final_price_bersih` (termasuk ongkir & diskon aktif) dari varian termurah — kolom `price_rmb` induk (0 untuk variable) tidak lagi membuat produk variable dianggap termurah. Regresi: `ProductWeightAndSortGuardTest` | — | — |
| Produk terkait 6 item lintas developer + scroll horizontal (§13.12) | ~~`SEBAGIAN`~~ **DITUTUP 27 Nov 2026.** 6 random dari game sama + fallback developer lintas game; track scroll horizontal (lihat Gap P1 #93) | — | — |
| Modal "Lihat Full" preview deskripsi di admin (§13.6) | ~~`SEBAGIAN`~~ **DITUTUP 27 Nov 2026.** Modal full-height dengan scroll (lihat Gap P1 #94) | — | — |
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
| Share 5 koin per IP unik pengunjung link (§9.5) | ~~`MENYIMPANG`~~ **DITUTUP 27 Nov 2026** (detail di Gap P1 #14): koin kini dikreditkan ke pemilik kode `?ref=` saat pengunjung membuka link — 1x per IP unik per produk, hanya IP Indonesia. Sisa wiring tombol share di view = domain UI | `ShareReferralService` | — |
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

Butir #1–#3 ditutup 20 Nov 2026 dan #6 ditutup 26 Nov 2026 — riwayat di `doc/CHANGELOG.md`. Nomor asli dipertahankan karena komentar kode dan changelog masih merujuknya. Yang masih terbuka:

| # | Gap | Bukti | Dampak |
|---|---|---|---|
| 4 | ~~Tidak ada otorisasi berbasis state~~ **DITUTUP 26 Nov 2026.** Dua lapis: (a) `EnforceCustomerState` memblokir pelanggan `Blocked` dari katalog/keranjang/checkout/orders (terpasang `routes/web.php:369,419`); (b) kuota 10 view (§7.9) kini ditegakkan di `ProductController::show` — kuota habis + produk belum pernah dilihat = redirect dashboard (produk yang sudah dilihat tetap boleh dibuka ulang, sesuai PRD 7.19 view tidak dobel hitung). Regresi: 3 test baru di `CustomerStateEnforcementTest` | — | P0 **habis** — sisa nol |
| 5 | ~~Allowlist crawler hanya cocokkan User-Agent~~ **DITUTUP 26 Nov 2026.** Ban IP sudah lebih dulu menerima hanya `is_verified_bot` (`EnforceIpBlacklist.php:21`); guest barrier kini satu pintu lewat `DetectBotCrawler::mayReadCatalog()` yang dipakai `AllowCrawlerOrAuth` **dan** `PublicSlugController` (halaman game `/{slug}` — bolongan kembar yang ikut tertutup): crawler pencarian wajib reverse+forward DNS (`CrawlerVerifier`, hasil positif di-cache 1 jam / negatif 5 menit, toggle `bot_verify_dns` di settings), bot AI/sosial tetap boleh baca lewat UA tanpa pengecualian ban, klaim `Googlebot` tanpa bukti DNS = manusia → dinding login | `DetectBotCrawler.php`, `AllowCrawlerOrAuth.php`, `PublicSlugController.php`, `EnforceIpBlacklist.php` | Regresi: `CrawlerVerificationTest` (+2: Googlebot palsu tanpa ban masuk dinding login; AI/sosial tetap boleh), `CatalogPageTest` diperbarui (Googlebot UA-doang → `/login`, terverifikasi DNS → 200). Full suite **1107 lulus, 0 gagal, 1 skipped** |
> Dua butir yang sebelumnya masuk P0 — satuan diskon RMB (§13.10) dan retensi log 3 hari (§23/§31) — sudah diputuskan pemilik sebagai deviasi resmi dan dipindahkan ke daftar D1/D2. #5 crawler dan #4 (otorisasi state + kuota view) ditutup 26 Nov 2026 (lihat `doc/CHANGELOG.md`). **Sisa P0: nol.**

## Gap P1

Butir #7, #8, #16, #17, dan #24 sudah ditutup (21–26 Nov 2026) dan dipindah ke `doc/CHANGELOG.md`. Nomor asli tidak diubah ulang karena komentar kode (mis. `P1 #17`, `P1 #24`) dan riwayat changelog merujuk nomor ini.

| # | Gap | Bukti |
|---|---|---|
| 1 | ~~Item-level refund tidak pernah mengubah status order ke `dana_dikembalikan`~~ **DITUTUP 26 Nov 2026 (ditemukan sudah benar saat re-verifikasi).** `RefundService`: full refund pindah status ke `dana_dikembalikan` via `changeStatus` (reversal tier penuh lewat side effect status), partial refund pakai `UserTierService::uncount($order, $amount)`; direct refund juga sama termasuk untuk order terminal `Selesai`. | — | — |
| 2 | ~~Auto-open kloter Split Box (§49.10) tidak ada~~ **DITUTUP 26 Nov 2026.** Migrasi `2026_11_26_181500` menambah `split_boxes.max_auto_batches` (default 3) + `auto_open_batch`, `split_box_batches.is_auto_opened`. `SplitBoxService::maybeAutoOpenBatch()` jalan di dalam transaksi `lockSlotsForOrder`: deadlock (stok normal < kebutuhan pair hot tersisa) atau semua slot habis → buka Kloter N+1 (`is_auto_opened=true`, counter bertambah) + notifikasi Admin `splitbox_auto_open`; lewat batas → notifikasi `splitbox_auto_open_limit` 1x/hari (Admin yang memutuskan). Regresi: `SplitBoxAutoOpenTest` (2) | — | — |
| 3 | ~~`split_role` tidak pernah ditulis ke snapshot~~ **DITUTUP 26 Nov 2026.** Kolom sudah ada sejak migrasi `2026_10_28_155534`; gap-nya tidak pernah ditulis. `CheckoutService` kini membekukan `split_role` (`hot`/`normal` dari modifier attributeValues varian; `null` untuk non-split-box) saat snapshot dibuat. Regresi: test `split_role` di `SplitBoxFifoSchemaTest` | — | — |
| 4 | ~~Urutan akuisisi `lockForUpdate` tidak deterministik (tanpa `orderBy('id')`) → risiko deadlock saat dua upload bersamaan~~ **DITUTUP 26 Nov 2026.** `allocateFifo()` kini `orderBy('id')` sebelum `lockForUpdate()` — pola sama dengan tiga query lain (`:99`, `:145`, `:180`); pengurutan FIFO per `batch_no` tetap setelah fetch | `SplitBoxService.php` | Regresi: 44 test Split Box lulus |
| 5 | ~~Picker memakai `max()` stok satu kloter~~ **DITUTUP 26 Nov 2026.** `SplitBoxPicker::getAvailable()` kini `sum()` antar semua kloter terbuka (PRD 49.10) | — | — |
| 6 | ~~Satu baris order tidak bisa dipenuhi gabungan beberapa kloter~~ **DITUTUP 26 Nov 2026.** Tabel jembatan `order_item_split_allocations` (migrasi `2026_11_26_201000`, backfill dari FK lama): `allocateFifo()` kini mengisi qty lintas beberapa kloter FIFO; slot/batch pertama tetap jadi nilai `order_items.split_box_batch_slot_id` (kompatibel tampilan lama). `releaseSlotsForOrder` dan `closeBatchAndRefund` membaca jembatan. Regresi: `SplitBoxFifoSchemaTest` ditulis ulang (+2 test baru), 49 test Split Box + Refund lulus | — | — |
| 9 | Countdown/timer CO juga tidak muncul di daftar order; "Tagihan Menunggu" tidak ada di `/orders` | `profile/show.blade.php:93-118` |
| 10 | ~~Fee/platform/skema tidak bisa diperbaiki setelah "Buat Pesanan" (§16.1)~~ **DITUTUP 27 Nov 2026.** Route `PATCH /orders/{no_order}/payment-options` + `CheckoutService::updatePaymentOptions()` — ganti platform/skema/metode bayar selama order masih `menunggu_pembayaran` dan belum ada bukti bayar; subtotal & diskon tetap frozen, fee QRIS/CO dihitung ulang; timeline event `payment_options_changed` + `ActivityLog::edit_payment_options`. Regresi: `OrderPaymentOptionsTest` (6). Form UI di halaman bayar diserahkan ke agent UI | — | — |
| 11 | ~~Tombol WA kontekstual per status tidak ada~~ **DITUTUP 27 Nov 2026.** `OrderController::waActionFor()` + kartu Informasi Customer: `sampai_wh_indonesia` → notifikasi barang sampai; `menunggu_pelunasan_pengambilan` → reminder; butuh `no_hp`, tanpa itu tombol sembunyi. Regresi: `AdminUiFixTest` (4 test WA) | — | — |
| 12 | ~~Invoice tanpa 2 badge Role/Tier dan tanpa baris fee marketplace~~ **DITUTUP 27 Nov 2026.** Badge Role/State + Tier (MVP Silver/Gold/Platinum) di samping nama pembeli + baris Estimasi/Fee Checkout Marketplace. Regresi: UAT invoice lulus | — | — |
| 13 | ~~Koin hasil refund dan hadiah admin tidak pernah kedaluwarsa; masa berlaku asli tidak dipertahankan~~ **DITUTUP 26 Nov 2026.** `ExpireCoins` kini memproses `refund_returned` & `admin_gift`; `CoinWalletService::credit()` menerima `expired_at` opsional — refund memakai masa berlaku lot aktif paling cepat kedaluwarsa milik user (fallback 365 hari bila semua lot sudah lewat). Regresi: `CoinExpiryTest` (+3) | — | — |
| 14 | ~~Share koin dikreditkan ke IP si sharer, bukan pengunjung link~~ **DITUTUP 26 Nov 2026.** Service baru `ShareReferralService::track()` dipanggil `ProductController::show`: pengunjung membuka `?ref={kode}` → klik dicatat (`ShareClick.user_id` = pemilik kode, `ip_address` = pengunjung) → 5 koin (`coin_share`) ke pemilik kode, 1x per IP unik per link (index unik `share_clicks_product_ip_unique`, migrasi `2026_11_26_202000`), hanya IP Indonesia bila `share_restrict_id_only` aktif; IP luar tetap tercatat tanpa koin. `ShareController@store` tidak lagi kredit koin ke sharer — jadi pintu redirect ambil link referral (wiring tombol share di view = domain UI). Regresi: `ShareReferralTest` (6, baru), `GeoIpShareTest`/`ShareCoinTest` ditulis ulang ke alur pengunjung (6) | — | — |
| 15 | ~~Pengingat kedaluwarsa koin hanya satu jendela H-30~~ **DITUTUP 26 Nov 2026.** `coin:expiry-notify` kini tiga jendela per-hari (H-30, H-7, H-1) sesuai §9.3 — bukan peringatan harian; dedup per jendela (judul). Koin refund & hadiah admin ikut diingatkan. Regresi: `CoinExpiryTest` (+2) | — | — |
| 18 | ~~Keyword & nama 8 kategori auto-group belum lengkap~~ **DITUTUP 26 Nov 2026.** Keyword 8 kategori (`MerchCategorySeeder`) diperluas untuk merch umum: shikishi (+art board, illustration board), stand (+diorama, chara stand), pendant (+necklace), plushie (+stuffed, mascot, bean doll), keychain (+keyring, key holder), badge (+can/button/tin badge, pinback), apparel (+tshirt, cap, socks, scarf, jersey, tote bag, pouch). Matching tetap `str_contains` lowercase | — | — |
| 19 | Filter Ketersediaan "Kosong" selalu kosong; urutan "Relevansi" tidak ada | `CatalogFilterService.php:26-28`; `search/index.blade.php:212-218` |
| 20 | ~~Event GA4 `admin_late_penalty_unlock`, `admin_hangus_permanent` tidak ada~~ **DITUTUP 27 Nov 2026.** Keduanya di-track di `Admin/OrderController::unlockPenalty`/`::hangusPermanent` | — | — |
| 23 | ~~Seluruh taksonomi event GA4 (§38, ±100 event) belum ada — hanya loader `config`~~ **DITUTUP 27 Nov 2026.** Arsitektur: `app/Services/Seo/Ga4EventService.php` (taksonomi §38 + queue session flash `ga4_events`, max 30) dirender `components/ga4.blade.php` (config + `gtag('event')` + helper `window.mtGa4`) di app/guest/admin layout. Wiring: mirror `ActivityLog::record`/`AdminLog::record` (ACTIVITY_MAP + ADMIN_MODEL_MAP); middleware `LogUserActivity` (view_*/begin_checkout/view_cart); eksplisit — purchase (verify), view_limit_reached, referral_click/share_link_click/first_visit/referral_source_captured/share_reward_*, referral_signup, coin_earned/coin_used, mvp_tier_upgraded, filter_applied/filter_price_applied/sort_changed/pagination_changed, view_order_detail/view_order_timeline, checkout_with_note, payment_method_viewed, add_payment_info (client), click_bayar_unggah_bukti (client), click_cara_belanja_guide, user_notification_received/clicked/mark_all_read, admin_send_gift/admin_bulk_status_update/admin_cancel_split_batch/admin_send_note_to_customer/admin_download_packing_list/inject_data_used/admin_search_used/forever_delete_used, guest_redirected_to_login, bot_crawler_blocked (ban IP). Catatan: event asal cron (coin_expired, voucher_expired, cart_reminder_sent, order_hangus, birthday_reward_received, crush_auto_deleted, state_warning_h7) tidak dirender ke browser (tanpa sesi) — tetap tercatat di activity log; bila butuh GA4 server-side, pakai Measurement Protocol (backlog) — **tertutup 27 Nov 2026**: `Ga4MeasurementProtocolService` + setting `ga4_api_secret`, allowlist `CRON_EVENTS`, regresi `Ga4MeasurementProtocolTest`. Review lanjutan: role_upgraded_to_customer, use_voucher, download_invoice, spammer_added/unblocked di-wire; mapping ACTIVITY_MAP tanpa produser log di kodebase (email_verified, share_product, bot_crawler_verified, view_counter_reset, blocked_user_unblocked, state_changed web) tidak akan terkirim sampai ada wiring/fiturnya. **Update 27 Nov 2026:** `admin_send_note_to_customer` dihapus dari taksonomi — alur Note to Customer dibongkar, lihat deviasi **D8** | — | — |
| 21 | ~~Email order dikirim langsung, bukan lewat template~~ **DITUTUP 26 Nov 2026.** `CheckoutService` kini `$user->notify(new OrderCreatedNotification)` yang memakai `EmailTemplateService::override('order_created')` — bisa diedit admin, tercatat `email_logs` (`template_code` = nama kelas), dan kill-switch `pause_customer_emails` menahan lewat listener `MessageSending` (tercatat `suppressed_maintenance`), bukan gate manual. `OrderCreatedMail` dihapus. Regresi: `EmailTest` (2 test diperbarui), `MailRegressionTest` (2 test disesuaikan) | — | — |
| 22 | ~~Retensi bell admin 90 hari, PRD 30 hari~~ **DITUTUP 26 Nov 2026.** Keputusan pemilik: 30 hari mengikuti PRD — tercatat sebagai deviasi resmi **D7** di `doc/DEVIASI-PRD.md` (dulu K3). `SettingsSeeder` + fallback `PurgeOldNotifications` kini 30; setting `bell_retention_days` tetap bisa dinaikkan admin | — | — |
| 23 | ~~Seluruh taksonomi event GA4 (§38, ±100 event)~~ **DITUTUP 27 Nov 2026** — duplikat baris; penutupan lengkap di atas (#23 baris pertama) | — | — |
| 25 | ~~`APP_LOCALE` masih `en`~~ **DITUTUP 26 Nov 2026.** Default `config/app.php`, `.env`, dan `.env.example` kini `id` (fallback tetap `en` untuk string yang belum diterjemahkan) | — | — |
| 26 | ~~Item bell admin tidak bisa diklik~~ **DITUTUP 27 Nov 2026.** Item dengan `target_url` dirender sebagai tautan (dropdown menutup saat diklik) | — | — |
| 27 | Tombol bulk mark read/unread/delete di pusat notifikasi tidak punya handler maupun route | `frontend/profile/notifications.blade.php:37-41` |
| 28 | ~~`confirm()`/`alert()` bawaan browser masih dipakai di 10+ view admin~~ **DITUTUP 27 Nov 2026.** Komponen global `admin/confirm-modal` (Alpine): 16 `confirm()` → `data-confirm`, 5 `alert()` → `adminAlert()`, termasuk bulk produk dengan pesan dinamis. Nol `confirm(`/`alert(` tersisa di `resources/views/admin/`. Regresi: `AdminUiFixTest` | — | — |

## Catatan verifikasi batch (koreksi laporan)

1. **Revert varian weight tidak pernah ada di commit.** Guard-nya — `VariantFormRequest.php:42` (`weight_gram` wajib) dan `ProductVariant::booted()` (`ProductVariant.php:41-68`) — sudah masuk lewat `54dd3fc` dan `f7f2f0c` sebelum batch ini, dan tidak diubah di dalamnya. `e0104be` hanya menyentuh dokumen ini; tidak ada commit revert. Klaim laporan sebelumnya bahwa revert "sudah di-commit" keliru.
2. **Gerbang sebelum production — static analysis belum dikonfigurasi.** Tidak ada `phpstan.neon`, tidak ada job CI, dan `vendor/larastan/larastan/extension.neon` tidak ada di instalasi vendor sehingga Larastan tidak termuat. Klaim "Pint bersih" tidak boleh dipakai sebagai bukti kualitas sampai Pint + PHPStan/Larastan level 5 (syarat Backlog) bisa dijalankan dan outputnya ditempel.
3. **30 test gagal di environment lokal (PHP Windows).** `php vendor/bin/pest` → **1009 lulus, 30 gagal**; semuanya jalur gambar — **10 grup** (`GameDeveloperPhotoTest`, `HeroSlideTest`, `HeroSlideUploadTest`, `ImageOptimizerServiceTest`, `ImageWebpPipelineTest`, `ProductDuplicateCopyTest`, `ProductImageCleanupTest`, `ProductImageUploadTest`, `SettingsEffectTest`, `WatermarkTest`). Akar masalah: `is_writable()` PHP mengembalikan `false` di mesin ini padahal `file_put_contents()` berhasil menulis, sehingga Intervention Image melempar `NotWritableException` ("Directory is not writable"). Ini artefak environment, bukan bukti kode rusak — tetapi **bukan** suite hijau. Wajib diverifikasi di CI sebelum production; jangan klaim "full suite green" sampai ada hasil CI.
4. **Koreksi item 3: 30 image fail = environment-dependent, bukan kode, dan kini hijau.** Per 2026-11-21 ketiga penanda bernilai `true` — `is_writable(storage_path())`, `is_writable(storage_path('app/private/products'))`, `extension_loaded('gd')` — dan 10 grup test gambar dijalankan eksplisit → **59 lulus, 0 gagal, 0 skip**, jadi tidak ada test yang diloloskan dengan cara di-disable. Perubahan terjadi di luar git: tidak ada commit yang menyentuh test gambar setelah `4b63e48` (2026-11-11), sedangkan klaim 30 gagal dicatat di `e9bc653` (2026-11-21 00:55). Kandidat penyebab ketidakstabilan: ACL warisan OneDrive `Everyone:(DENY)(DC)` — detail di `doc/OPS-DEPLOY.md`. **Kalau 30 fail muncul lagi: cek `is_writable()` + ACL OneDrive dulu sebelum menyalahkan kode.**

## Catatan sebelum production (belum diperbaiki)

0. **Cookie sesi `secure` belum diset — wajib di production.** `config/session.php:172` membaca `SESSION_SECURE_COOKIE` tanpa default; di VPS production yang melayani HTTPS, env itu harus diisi `true` supaya cookie sesi tidak terkirim lewat koneksi polos. `http_only` dan `samesite` sudah benar (`true` / `lax`). `.env.example` sudah diperbarui 26 Nov 2026 dengan dokumentasi ini — penempatan nilai nyatanya ada di `.env` VPS production (jangan diset `true` di lokal HTTP; browser membuang cookie secure di koneksi polos).
0b. ~~**Migrasi baru menunggu dijalankan user.**~~ **SELESAI 26 Nov 2026** — `php artisan migrate` dijalankan user (batch 12); verifikasi read-only `db:table spammer_ips`: kolom `spammer_id` ada (FK `spammers.id` on delete set null) + index `spammer_id, expires_at`, nol migrasi pending. Fitur "IP terkait" di `/office/spammers` aktif; risiko SQL error di `recordAttempt()` hilang.
1. **`buyer_protection` menandai "email ini pelanggan"** ke pengunjung form register (`app/Http/Requests/Auth/RegisterRequest.php:119`, test `tests/Feature/RegisterTest.php:198`). Ini enumerasi parsial yang disengaja untuk UX buyer protection; keputusan produk, bukan bug yang diperbaiki diam-diam.
2. **Jalur batas 3x daftar menaruh error di `no_hp`, bukan `email`** (`app/Http/Requests/Auth/RegisterRequest.php:127-129`). Pesannya sudah generik, tetapi field yang error bisa membedakan kondisi "sudah 3x daftar" dari kondisi identitas lain.
3. **30 test gagal di environment lokal** — terverifikasi Gate A1+A2: 30/30 jalur gambar/media, tidak ada auth/register/reset/2FA. Detail di item 3 "Catatan verifikasi batch" di atas.
4. **`UploadedFile::fake()->image()` rapuh bila `sys_temp_dir` hilang** — `tmpfile()` mengembalikan `false`, lalu `TypeError: fwrite(): Argument #1 ($stream) must be of type resource, false given` di `vendor/laravel/framework/src/Illuminate/Http/Testing/FileFactory.php:97`. Itu artefak environment lokal (bukan kode repo, tidak ada `sys_temp_dir` di repo); belum diverifikasi di CI.
5. ~~**Race condition payment.**~~ **DITUTUP 27 Nov 2026** — `PaymentProofService::upload()` kini me-lock row order (`Order::query()->whereKey(...)->lockForUpdate()`) di awal transaksi sebelum cek `alreadyUploaded`; dua upload true-concurrent terserialisasi dan yang kedua tertolak ('Bukti bayar sudah pernah diunggah'). Pembuktiannya analog dengan protokol konkurensi di `doc/OPS-DEPLOY.md` (row lock MySQL terbukti lewat `OrderNumberTest` di DB test).
6. **Utang gaya lama di `app/Helpers/helpers.php` (batch terpisah).** Pint tidak bisa menulis di environment lokal — `is_writable()` mengembalikan `false` (artefak sama dengan item 3) — dan versi file ini sebelum pekerjaan nomor order sudah gagal 3 fixer: `fully_qualified_strict_types`, `unary_operator_spaces`, `not_operator_with_successor_space`. Bukan berasal dari pekerjaan nomor order; normalisasi menunggu batch gaya terpisah, bukan disentuh diam-diam.
7. **Dua format `invoice_number` koeksistensi.** `Order::booted()` menurunkan invoice dari `substr(no_order, 4)`, jadi order lama `MER-ABCD-0001` → `INV-MER-ABCD-0001` (17 char) dan order baru `MER-0001` → `INV-MER-0001` (12 char). Keduanya muat di kolom `string(20)`, jadi tidak perlu migration pelebaran; konsekuensinya laporan/CS harus menerima dua bentuk nomor invoice.
8. **Mojibake dari tool edit (insiden, sudah diperbaiki di `48f9689`).** Tool edit sesi lain menghasilkan mojibake pada `—` / `→` / `×`: karakter UTF-8 salah di-decode sebagai CP1252 lalu di-encode ulang, sehingga satu em dash menjadi tiga karakter sampah. Yang terkena **string user-facing**: deskripsi transaksi koin (`"Bonus referee — pembayaran pertama order …"`, `"Bonus referral — referee …"`) dan pesan `InvalidOrderTransitionException` (`… → …`). Total 29 baris di `app/Services/Order/OrderStatusService.php` (26) + `app/Services/Cart/CheckoutService.php` (3). Dipulihkan dengan restore dari HEAD lalu re-apply perubahan minimal, sehingga diff tinggal 4 baris. **Kalau mojibake muncul lagi, periksa tool edit + encoding, bukan kodenya.** Contoh byte rusaknya sengaja tidak ditempel di dokumen ini supaya pola grep pendeteksinya tetap bisa dipakai sebagai alarm.
   Sisa **26 kemunculan di 10 file** setelah `OrderTimeoutTest.php:34` dibersihkan di `96918f7` — semuanya komentar dan judul test, **nol di `app/` produksi**. ~~Belum dibersihkan karena di luar scope; bersihkan sebelum rilis sebagai batch terpisah.~~ **DITUTUP 27 Nov 2026** (`05737be`): seluruh 26 kemunculan di 10 file test + 1 migration dipulihkan mekanis (cp1252→UTF-8 round-trip); verifikasi ulang 27 Nov 2026: **0 kemunculan mojibake** di `app/`, `tests/`, `resources/`, `database/` — file itu sendiri sudah ikut ter-squash ke migrasi dasar. Non-produksi dan tidak user-facing, jadi bukan blocker.
9. **`down()` migration deadline mengembalikan nama key, tetapi tidak mengembalikan value.** `2026_11_21_163015_rename_payment_deadline_setting_to_hours::down()` mengubah `payment_deadline_hours` kembali ke `payment_deadline_days` tanpa menyentuh `value`. Jadi rollback menghasilkan **nama lama + value 24**, bukan 7. Ini by design: 7 adalah bug (tenggat jadi 7 jam, bukan 24), bukan state yang perlu dipulihkan.
10. **Email perubahan status & penolakan bukti: template ADA di DB, yang tidak ada adalah kode yang mengirimnya.** `database/seeders/EmailTemplateSeeder.php` menyemai **28 template** sebagai row DB, termasuk `payment_rejected` (:22) dan `order_status_changed` (:23), lengkap dengan subject + body. Mesin `EmailTemplateService::override($code, …)` berfungsi dan sudah dipakai 5 notifikasi lain (`admin_otp`, `cart_reminder`, `admin_payment_notification`, `user_gift_notification`, `verify_email`). Yang tidak ada: (a) view Blade di `resources/views/emails/` — hanya ada `order-created.blade.php`; (b) `OrderStatusChanged` di-dispatch di `app/Services/Order/OrderStatusService.php:114` tetapi tanpa listener (`app/Listeners` hanya berisi `LogSentNotification` dan `SuppressCustomerEmailWhenPaused`); (c) jalur tolak bukti (`app/Http/Controllers/Admin/OrderPaymentController.php`) tidak mengirim mail maupun notifikasi apa pun.
    **Koreksi versi sebelumnya di dokumen ini:** catatan lama menyebut template "tidak ada sama sekali" — itu salah, hasilnya dari hanya memeriksa view Blade dan kelas Mail tanpa memeriksa seeder. Yang benar: template ada sebagai row DB dan bisa diedit lewat halaman admin, tetapi tidak ada kode yang mengirimnya. Konsekuensi estimasi backlog: tinggal membuat listener/notification yang memanggil `override('order_status_changed', …)` dan `override('payment_rejected', …)` — **bukan** menulis template dari nol. Thread terpisah.
    **Status:** sebagian sudah ditutup lewat dua send-site eksplisit (`orders:expire-unpaid` → `OrderStatusChangedNotification`, `OrderPaymentController::reject` → `PaymentRejectedNotification`). Yang masih backlog: listener generik, lihat item 11.
11. **Listener generik `OrderStatusChanged` masih backlog — dan berisiko double email.** Event `App\Events\OrderStatusChanged` di-dispatch di `app/Services/Order/OrderStatusService.php:116` tanpa listener. Kalau nanti dibuat listener generik, transisi `ditahan → menunggu_pembayaran` (jalur tolak bukti, `app/Http/Controllers/Admin/OrderPaymentController.php:85`) **harus di-skip**, karena transisi itu sudah mengirim `payment_rejected` (`PaymentRejectedNotification`) di send-site yang sama. Tanpa skip, satu aksi tolak = dua email. Alasan listener generik belum dibuat sekarang: hazard overlap dengan template `payment_verified`, `order_completed`, `settlement_reminder`, dan `order_hangus`.
12. **`template_code` di `email_logs` tidak konsisten antar jalur.** Baris `sent` mencatat `class_basename($event->notification)` (`app/Listeners/LogSentNotification.php:31`), sedangkan baris `suppressed_maintenance` mencatat header `X-Mercatoria-Template` (`app/Listeners/SuppressCustomerEmailWhenPaused.php:55`) — yaitu kode template DB. Untuk notifikasi baru, nama kelas dan kode template berbeda (mis. `OrderStatusChangedNotification` vs `order_status_changed`), sehingga laporan email_logs tidak bisa diagregasi per template tanpa normalisasi. Backlog.
13. **Caveat migrasi data `2026_11_21_171500_add_link_to_order_email_templates`.** Dua hal yang harus diingat saat operasi:
    - **`down()` menimpa edit admin.** Rollback mengembalikan body `order_status_changed` dan `payment_rejected` ke teks bawaan seeder (tanpa `{{link}}`). Kalau admin sudah mengedit body kedua template itu sesudah migrasi, rollback menghapus edit tersebut. Karena itu rollback hanya untuk kasus migrasi salah, bukan operasi rutin. Komentar yang sama ada di file migrasinya.
    - **Row hilang di produksi = no-op senyap.** `up()` memakai `where('code', …)->update(…)`; kalau row tidak ada (terhapus manual / data corrupt), update-nya tidak berefek dan tidak melempar error — email akan terkirim tanpa `{{link}}` tanpa ada alarm. Guard ini benar untuk fresh install (seeder yang menyiapkan), tetapi di produksi artinya: kalau row hilang, **pulihkan lewat halaman admin Email Template atau jalankan `EmailTemplateSeeder`**, lalu cek ulang bahwa body memuat `{{link}}`.

## Backlog UI — ~~belum dikerjakan~~ DITUTUP 28 Nov 2026

~~Diparkir sampai ada instruksi eksplisit. Jangan dikerjakan sekarang.~~
Instruksi eksplisit pemilik 28 Nov: "tanggungan UI kerjain" — semua butir ditutup; bukti per butir di tabel status di atas dan changelog.

- **B2 design system:** `<x-button>` (primary/secondary/danger/ghost), `<x-card>` (slot header/body/footer), `<x-input>` (label/error/hint/prefix/suffix), `<x-alert>` (error/warning/info/success); migrasi bertahap cart → checkout → pay → orders → product → catalog.
- **B3 layout & overflow:** 8 blok `<style>` inline dipindah ke `resources/css/app.css` — `cart/index.blade.php:18-106`, `product/show.blade.php:43-484`, `checkout/show.blade.php:17-136`, `order/pay.blade.php:8-27`, `orders/index.blade.php:8-42`, `order/show.blade.php:8-64`, `search/index.blade.php:8-139`, `catalog/game.blade.php:8-101`. Satu pola container; hilangkan `translateX(-50%)` (overflow 1268 vs 1300).
- **B4 state & feedback:** halaman sukses pembayaran, spinner global (cart/checkout/pay), confirm hapus cart, komponen `<x-empty>`.
- **B5 copy:** satu format harga (`Rp1.000`), "Full Payment" → "Bayar Penuh", "Down Payment" → "DP", judul checkout/pay disatukan.
- **B6 sisa SEDANG/RENDAH:** breadcrumb, nav active cart/orders, modal/confirm, lebar pay 640px, font Roboto vs layout, skala tipografi, cancel order, empty class seragam, layout login, nama route `catalog.game` + dead method `CatalogController@game`.

## Belum bisa dipastikan

1. **Keamanan paralel Split Box.** Semua tes berjalan sekuensial; serialisasi `lockForUpdate + orderBy('id')` di MySQL nyata hanya bisa dibuktikan lewat protokol manual di VPS — kini terdokumentasi di `doc/OPS-DEPLOY.md` § "Verifikasi konkurensi Split Box" (jalankan sekali sebelum go-live). Kontensi sekuensial (dua order berebut stok terakhir, gagal satu gagal semua) sudah dites di `SplitBoxLockTest`.
2. **Isi tabel `settings` di produksi.** Banyak default berbeda antara PHP dan JS (`fee_shopee_fp` 109 vs 2000, `qris_threshold`, `log_retention_days`, `heavy_watermark`). Perilaku nyata bergantung baris DB, bukan nilai fallback.
3. **Cron benar-benar berjalan.** `coin:expire`, `orders:hangus-expired`, `cart:remind`, `splitbox:check-batches` terdaftar di `routes/console.php`, tapi eksekusi hanya terbukti dengan `schedule:list` dan log di server.
4. **GA4 sama sekali belum terpasang.** Domain admin/sistem belum selesai diaudit; temuan sementara menunjukkan hanya ada setting `ga4_measurement_id` tanpa kode `gtag`.
5. **`heavy_watermark` dan `turnstile_required` aktif atau tidak** di produksi.
6. ~~**Berat varian historis.**~~ Terjawab 21 Nov 2026: 0 baris varian 0 gram pada produk aktif (18 varian `weight_gram` NULL semuanya milik produk draft) — riwayat di `doc/CHANGELOG.md`.

## Rekomendasi urutan kerja

Urutan ini saya susun berdasarkan risiko uang dan risiko hukum, bukan berdasarkan kemudahan.

Butir lama #1 (tiga kebocoran uang/barang — selesai 20 Nov), #3 (asset image shield — ditutup 26 Nov), dan #4 (batas ukuran gambar — diputuskan sebagai D6 pada 26 Nov) sudah tuntas; riwayatnya di `doc/CHANGELOG.md`. Nomor diperbarui mengikuti sisa daftar.

1. **Tegakkan state (§7.9) dan verifikasi crawler (§8.8).** Satu middleware state + pengecekan rDNS. Ini yang membuat ban 3 lapis dan pembatasan view punya arti.
2. **Sinkronkan dokumen, sekarang dengan daftar yang jelas.** Perbarui PRD mengikuti `doc/DEVIASI-PRD.md` (A1–A4 dan D1–D6), tambahkan komentar satuan pada kolom `discount_amount` yang berbeda Rupiah/RMB (**selesai 27 Nov** — @property Product/ProductVariant/Order), lalu redaksi PII di `doc/kodingan/` (**selesai 27 Nov** — email, nama, dan No HP pembeli diganti placeholder di 3 file referensi; `cs@mercatoria.id` dipertahankan karena kontak bisnis publik). Tanpa ini, setiap AI atau developer baru akan membaca PRD dan "memperbaiki" kode yang sebenarnya sudah sengaja dibuat begitu.
3. **Lengkapi Split Box otomatis (§49.10)** — auto-open kloter dan `split_role` di snapshot. Ini fitur, bukan perbaikan; nilainya tinggi tapi tidak mendesak selama admin masih bisa membuka kloter manual.

## Status Pekerjaan

Diperbarui 26 Nov 2026. Hanya butir yang belum tuntas yang tertinggal di sini — seluruh baris **DONE** dipindah ke `doc/CHANGELOG.md` (26 Nov 2026) lengkap dengan commit dan bukti regresinya.
Status: **IN PROGRESS** · **BACKLOG** · **BLOCKED**.

| Item | Status | Commit/Bukti | Tanggal | Catatan |
|---|---|---|---|---|
| UI admin audit (Gate 1) | IN PROGRESS | — | 21 Nov 2026 | Dikerjakan agent lain, read-only, belum ada commit. |
| ~~B2b–B2g migrasi halaman frontend lain ke x-button/x-card~~ **DITUTUP 28 Nov** — semua CTA utama checkout/pay/orders/product/catalog/search kini `<x-button>`; tombol "mentah" yang tersisa adalah kontrol fungsional (stepper qty, thumbnail, lightbox, copy-link, voucher "Pakai", resend verifikasi) yang bukan ranah komponen CTA | DITUTUP | `af5675b` + gelombang agent UI | 28 Nov 2026 | Operate: affordance yang tepat untuk tiap kontrol, bukan migrasi paksa |
| ~~B3–B6~~ **DITUTUP 28 Nov** — B3 (8 blok style → app.css) ditutup agent UI (`625f4a1`); B5 copy + format harga terverifikasi konsisten; B4: confirm hapus cart ✅, spinner pay + state "Memproses..." checkout ✅, feedback sukses via flash + status hint ✅, `<x-empty>` baru dipakai di cart/orders/game (`af5675b`); B6 sisa: nav aktif (aria-current) ✅, breadcrumb sengaja tidak dibuat (site tidak punya kosakata breadcrumb), route `catalog.game` diputuskan dibiarkan (butir "dead method" ternyata stale — `CatalogController@game` dipakai `PublicSlugController`) | DITUTUP | komit ini | 28 Nov 2026 | Detail di changelog "Tanggungan UI ditutup auditor" |
| ~~`SplitBoxService.php:206` `orderBy('id')`~~ **DITUTUP 26 Nov** — `orderBy('id')` ditambahkan sebelum `lockForUpdate()`; detail di "Backlog teknis" butir 1 | DITUTUP | `e53e11d` | 26 Nov 2026 | Konsisten dengan tiga query lock lainnya | Detail di "Backlog teknis" butir 1 di bawah. Kandidat deadlock, konsisten dengan tiga query yang sudah diperbaiki di `e53e11d`. |
| Laravel #61992 named slot | BLOCKED | PR #61992 (closed, tidak di-merge) | — | Menunggu upstream. Workaround atribut dipakai; detail di "Backlog teknis" butir 2. |
| ~~GA4 events 10 minimum~~ **DITUTUP 27 Nov 2026** | — | `853ef12` | 27 Nov 2026 | Taksonomi §38 lengkap via `Ga4EventService` (lihat butir #23). |
| ~~26 mojibake di `tests/` + 1 komentar migration~~ **DITUTUP 27 Nov 2026.** 26 kemunculan di 9 file test + 1 migration dipulihkan mekanis (cp1252→UTF-8 round-trip); sisa non-ASCII diverifikasi simbol sah | — | — |
| ~~ACL OneDrive (`DENY(DC)`)~~ **DITUTUP 27 Nov 2026 — diverifikasi tidak ada** | — | icacls root + app/tests/resources/database/doc/storage = 0 entri DENY; 0 file cloud-only (Offline/RecallOnDataAccess) | 27 Nov 2026 | Keputusan user: repo tetap di path ini (DeepCode hanya support path ini). Bila kelak OneDrive mengaktifkan kembali placeholder/deny, insiden bisa muncul lagi — pantau bila ada operasi file gagal diam-diam. |
| ~~`template_code` di `email_logs` konsisten~~ **DITUTUP 27 Nov 2026** | — | komit ini | 27 Nov 2026 | Jalur `sent` kini membaca properti `$emailTemplateCode` kelas Notification (kode template); suppressed membaca header `X-Mercatoria-Template`. |
| Listener generik `OrderStatusChanged` | BACKLOG | "Catatan sebelum production" butir 11 | — | Kalau dibuat, transisi `ditahan` ke `menunggu_pembayaran` wajib di-skip supaya tidak dobel dengan `payment_rejected`. |

Catatan tumpang tindih: baris BACKLOG yang detailnya sudah ditulis di section lain hanya menunjuk ke section itu, tidak menyalin isinya — supaya satu sumber kebenaran dan tidak ada dua versi yang bisa menyimpang. Section "Backlog teknis" dan "Backlog UI" di bawah tetap utuh, tidak diubah.

## Backlog teknis (tercatat, belum diperbaiki)

Butir 3 lama (`SettingsController` numeric tanpa rule `min:1`) ditutup 26 Nov 2026 — riwayat di `doc/CHANGELOG.md`; nomor asli dipertahankan.

1. ~~**`SplitBoxService.php:206` — `allocateFifo()` masih lock tanpa urutan.**~~ **DITUTUP 26 Nov 2026** — `orderBy('id')` ditambahkan sebelum `lockForUpdate()`; pola konsisten dengan tiga query yang sudah diperbaiki di `e53e11d`. Lihat `doc/CHANGELOG.md`.
2. **Laravel #61992 — teks menempel setelah tag penutup slot merusak slot.** **Diperiksa ulang 27 Nov 2026:** bug direproduksi di Laravel v13.39.0 (`@endslot` bocor ke output); PR #61992 ditutup tanpa di-merge, jadi **naik versi framework tidak menolong**. Mitigasi di repo: format multi-baris (selalu newline setelah `</x-slot...>`) + **guard test permanen** di `UiComponentsTest` yang memindai seluruh `resources/views` — bila pola muncul lagi, CI merah. Workaround atribut `header`/`footer` di `card.blade.php` tetap dipakai sampai fix upstream masuk rilis.
4. ~~**`ensureDefaultSettings()` belum mencakup key non-default.**~~ **DITUTUP 27 Nov 2026** — seluruh 63 key SettingsSeeder kini juga ada di `ensureDefaultSettings()` (52 key ditambah, dikelompokkan per group); DB tanpa seed tidak lagi menaruh key nyasar ke tab Umum.
5. ~~**Split Box: tutup kloter + refund tidak bisa dijalankan dari admin (TINGGI).**~~ **DITUTUP 27 Nov 2026** — halaman `office/split-boxes/{split_box}/batches` (`SplitBoxBatchController::batches`) menampilkan semua kloter + jumlah order terdampak + tombol Tutup & Refund; bell `split_batch_expired` tidak lagi 404. Regresi `SplitBoxBatchesPageTest`. (Perpanjang `closes_at` masih lewat `setClosesAt` Livewire yang belum di-mount — dicatat sisa.)

## Post-deploy check - settings field (wajib setelah rilis)

Langkah ini menutup risiko "row belum ada / group salah" yang tidak bisa dibuktikan dari test suite (test selalu menyalakan seeder).

1. Kueri 18 key, bandingkan dengan tabel di bawah:

```sql
SELECT `key`, `group`, `value` FROM settings WHERE `key` IN (
  'bot_whitelist_ai','bot_whitelist_search','bot_whitelist_social',
  'forever_delete_enabled','log_retention_days','login_lockout_minutes',
  'login_rate_limit_per_minute','share_restrict_id_only','turnstile_required',
  'bell_dropdown_limit','bell_per_page','bell_polling_seconds','bell_retention_days',
  'payment_deadline_hours','price_rounding',
  'voucher_birthday_min_belanja','voucher_birthday_nominal'
) ORDER BY `group`, `key`;
```

2. Hasil harus **17 baris**, group persis seperti tabel, dan `value` tidak kosong:

| group | key |
|---|---|
| `security` | `bot_whitelist_ai`, `bot_whitelist_search`, `bot_whitelist_social`, `forever_delete_enabled`, `log_retention_days`, `login_lockout_minutes`, `login_rate_limit_per_minute`, `share_restrict_id_only`, `turnstile_required` |
| `notification` | `bell_dropdown_limit`, `bell_per_page`, `bell_polling_seconds`, `bell_retention_days` |
| `pricing` | `payment_deadline_hours`, `price_rounding` |
| `coin` | `voucher_birthday_min_belanja`, `voucher_birthday_nominal` |

3. Buka `/office/settings`, cek tab **Security** (9 field), **Email** (5 field), **Harga** (2 field), **Koin** (2 field `voucher_birthday_*`). Tiap key harus muncul **tepat satu kali**; kalau muncul dua kali, artinya row-nya bergroup `display` dan jatuh ke tab Umum (lihat Backlog teknis butir 4).
4. Simpan satu nilai per tab, lalu jalankan ulang kueri untuk memastikan group tidak berpindah.
5. `turnstile_required`: env `TURNSTILE_REQUIRED` tetap **menang** atas nilai ini (disengaja, jalur darurat). Kalau env diisi, perubahan lewat UI tidak berefek - kosongkan env lalu `config:cache`.

