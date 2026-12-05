# Changelog Mercatoria

Log perubahan harian. Catat setiap perubahan kode yang signifikan: tanggal, area, file, apa yang berubah, dan alasannya. Keputusan yang *membangkang PRD* tetap dicatat di `doc/DEVIASI-PRD.md` — di sini cukup satu baris penunjuk.

## 2026-12-01 — Admin: ritme header & tombol dijadikan seragam satu aturan (ronde 5)

Pemilik menegaskan syarat selaras-seragam-konsisten, maka tiga sisa ketidakseragaman dituntas sekaligus: (1) jarak blok judul → konten 40px (sebelumnya 24px, voucher 20px di Template Email) diberlakukan sebagai standar pada 29 halaman admin (Logs×3, Laporan, Pengaturan, Orders, Products, Users, Payments, dst.) lewat sweep terarah hanya pada blok yang berisi h1; (2) teks tabel voucher 13px → 14px persis tabel Logs, sel sekunder Min Belanja/Masa #757575 → #555 ala sel keterangan log; (3) tombol Filter & Reset di ketiga halaman Log Sistem radius 8px → pill 9999px setinggi 38px, menyusul keluarga tombol CTA (Ekspor CSV, Tambah Voucher, ord-btn). Verifikasi browser: gap 40px di voucher & logs, sel 14px, Filter pill; suite penuh 1197 lulus (1 skip MySQL-only).

## 2026-12-01 — Voucher: jarak header→kartu dilebarkan (ronde 4, permintaan pemilik)

Pemilik merasa jarak blok judul ("Voucher / Kode diskon…") ke kartu statistik mepet. Pengukuran nyata: 24px — sama persis dengan Log Sistem (24px), tapi terasa sesak di layar lebar. Dilebarkan mb-6 → mb-10 (40px) + mt-0.5 → mt-1 pada subtitle; terverifikasi browser (40px) dan terlihat lega di 1280px. Halaman lain tetap 24px sampai pemilik minta sama.

## 2026-12-01 — Voucher: tabel diselaraskan ke standar Log Sistem (ronde 3)

Lanjutan ronde 2 lewat pembanding screenshot pemilik (voucher vs Log Sistem yang sudah disetujui): th band beralih border #ddd + bg 50% → bg #F9FAFB solid dengan border-b #F9FAFB halus (ala tabel Log Sistem); padding sel px-5 (20px) → px-4 (16px) dan py-3; teks sel 12px → 13px dengan hierarki dua tingkat ala Log (utama #26222f medium/mono 600, sekunder #757575); badge Aktif/Nonaktif dihilangkan bordernya dan diberi ikon (check-circle/slash-circle) sesuai badge aksi Log; empty state ala Log (ikon 40px, padding 48px). Fungsi tak berubah; test 15/15.

## 2026-12-01 — Voucher: selaras Dashboard, Laporan & Pengaturan (ronde 2)

$impeccable atas permintaan pemilik ("beda jauh" dari Dashboard/Laporan/Settings setelah ronde 1): kartu stat, form & kartu tabel beralih border #F9FAFB → #ddd + rounded-2xl + shadow-sm persis kartu Dashboard/Laporan; kartu stat kini memakai chip ikon 36px tinted (ticket #F1F0F4/#26222f, send #E8F5E9/#167A3D, gift #FEF3C7/#92400E) ala Dashboard, label mono uppercase 10px, angka mono text-2xl bold; kartu Daftar Voucher memakai header-bar border-b #ddd (ala kartu "Pesanan Terbaru") dengan tabel th 11px uppercase tracking 0.08em #555 + divide-y #F9FAFB + hover bg-[#F9FAFB]/50; tombol utama & aksi tabel berbentuk pill (radius 9999px, ala Laporan rp-btn); label form 12px → 13px. Fungsi & semua alur tak berubah — dibuktikan end-to-end di browser (buat UIHARMONI → dialog sunting → hapus via modal konfirmasi, AdminLog delete tercatat, DB bersih). Test VoucherClaim/AdminUiFix/UiComponents 15/15.

## 2026-12-01 — Migrasi rapikan log admin LAMA

Pemilik masih melihat log lama yang teknis — perbaikan format hanya berlaku untuk log baru. Migrasi `2026_12_01_190816_humanize_admin_logs` menulis ulang historis: keterangan `Ubah setting <key>` → `Ubah pengaturan: <deskripsi manusia>` (label dari data setting; fallback humanize bila setting sudah tak ada) dan log EmailTemplate create/update: isi HTML mentah → `(isi lengkap di editor — N karakter)`; isi yang sudah manusia tidak disentuh. Jalankan `php artisan migrate` di v2. down() sengaja no-op (log yang sudah dirapikan tak dibalikkan). Suite penuh 1197 hijau.

## 2026-12-01 — Log admin jadi manusiawi (permintaan pemilik)

Keluhan pemilik: keterangan log memakai bahasa teknis — “Ubah setting seo_home_description” dan kolom Perubahan berisi isi HTML email mentah “<p>Halo {{nama_user}}… BERHASIL DIB..”. Perbaikan di sumbernya: log ubah setting kini memakai deskripsi manusia dari data setting (“Ubah pengaturan: Rate RMB ke IDR”, “Tanamkan watermark MERCATORIA”), bukan key; log tambah/ubah template email tidak lagi menyalin isi HTML — cukup “(isi lengkap di editor — N karakter)”; Log Admin ditambah label yang belum ada (document_design, email, tujuan, catatan, jumlah koin, dsb). Test SuperAdminRoleTest ikut disesuaikan. Suite penuh 1197 hijau.

## 2026-12-01 — Log Sistem (3 halaman): selaras Dashboard & Laporan

$impeccable atas permintaan pemilik; aktivitas/autentikasi/admin log diterapkan penyelarasan identik: wrapper padding tetap 24px → p-4 sm:p-6 lg:p-8; h1 24px → 20px tracking rapat + titik akhir subtitle; tab bar, filter card & card tabel #F9FAFB → #ddd; th #757575 → #555 dengan letter-spacing 0.08em; badge aksi tanpa border (tint + warna saja, konvensi badge dashboard) dengan amber #FFF3E0 → #FEF3C7 dan biru #E8F0FE → #E8F5FA; chip IP/URL/email → Roboto Mono; pagination Previous/Next → Sebelumnya/Selanjutnya. Log Admin: label field & model yang masih Inggris/jargon di-ID-kan (Store→Toko, User→Pengguna, Refund→Pengembalian Dana, Hero Slide→Banner Slider, Store Default→Toko Bawaan, Metode Bayar→Metode Pembayaran, Role→Peran, Keyword→Kata Kunci) dan warna diff #991B1B → token #9E2B25. Data, filter & ekspor tak berubah. Suite penuh 1197 hijau.

## 2026-12-01 — Laporan Penjualan: selaras Pengaturan & Dashboard

$impeccable redesain atas permintaan pemilik (“samakan dengan halaman setting dan dashboard”): border kartu (statistik, filter, chart) #F9FAFB yang nyaris tak terlihat → #ddd seperti kartu Pengaturan/Dashboard; label kartu sans 14px → mono uppercase 10px; angka → Roboto Mono; warna tile ikon dari palet Tailwind bawaan (#E8F0FE/#DBEAFE/#FFFBEB, emerald-600 #059669) → token (info #E8F5FA/#0C6FA6, sukses #E8F5E9/#167A3D, warning #FEF3C7/#92400E, penjualan = tint ink #F1F0F4); h1 24px → 20px tracking rapat + subtitle berakhiran titik; judul chart 18px → 16px; wrapper padding tetap 24px → p-4 sm:p-6 lg:p-8 (konsisten Dashboard). Struktur (header + Ekspor CSV, filter tanggal, 6 kartu statistik, chart ink), data & JS chart tak berubah. HP: kartu menumpuk, filter aman. Suite penuh 1197 hijau.

## 2026-12-01 — Dashboard: harmonisasi token dengan Pengaturan Sistem

Hasil pembandingan konsistensi dashboard vs Pengaturan (permintaan pemilik “rapikan, selaras & konsisten”): 6 titik diselaraskan tanpa menyentuh rasa yang disukai pemilik. Angka statistik & pusat donut jadi Roboto Mono; judul kartu diseragamkan text-base bold (dari campuran text-lg/base); th tabel Pesanan Terbaru uppercase 11px/600; “Lihat Semua” & link No Order biru → ink + underline hover; tile ikon statistik dipetakan ke token (info #E8F5FA/#0C6FA6, sukses #E8F5E9/#167A3D, warning #FEF3C7/#92400E, pengguna = tint ink #F1F0F4) menggantikan palet Tailwind bawaan (emerald/pink/indigo); pemisah tabel gray-100 → #F9FAFB; warna trend green-600/red-600 → token #167A3D/#9E2B25. Baris Butuh Perhatian berwarna, tile ikon, angka tebal, ikon api, dan badge kuning tetap. Suite penuh 1197 hijau.

## 2026-12-01 — Dashboard: tampilan lama dikembalikan atas permintaan pemilik

Pemilik menilai hasil redesain sebelumnya “jelek” dan ingin tampilan lama. Dashboard dikembalikan 1:1 ke versi sebelumnya (tile ikon berwarna per kartu statistik, baris Butuh Perhatian berwarna orange/red/yellow, angka bold, ikon api Produk Terlaris) — hanya dua perbaikan fungsional dipertahankan: 4 baris Butuh Perhatian beneran berlink (payments/refunds/orders?status=menunggu_pelunasan_pengambilan/spammers, sebelumnya 3 mati href="#") dan label Verifikasi Bukti Bayar & Pengembalian Dana Menunggu. Pelajaran: dashboard dengan warna fungsional penuh adalah rasa pemilik; jangan di-flatten.

## 2026-12-01 — Redesign halaman Dashboard

$impeccable redesain dashboard admin ke bahasa kartu Pengaturan/Developer. Kartu statistik: label mono uppercase 10px + angka Roboto Mono (sebelumnya teks biasa), tile ikon 4 warna (indigo/emerald/amber/pink) dihapus — aksen satu per tampilan; trend pakai ikon caret + token hijau/merah, bukan ↑↓ green-600. Border kartu #ddd → #F9FAFB. Butuh Perhatian: blok warna penuh (orange/red/yellow-50) → baris tenang #F9FAFB dengan chip ikon bulat berwarna status + count pill mono; dan yang terpenting, 4 baris kini beneran berlink (sebelumnya 3 mati href="#"): Verifikasi Bukti Bayar → payments, Pengembalian Dana Menunggu → refunds (ganti dari "Refund Pending"), Hampir Hangus → orders?status=menunggu_pelunasan_pengambilan, Spammer Baru → spammers. Produk Terlaris: baris sub-blok, rank chip mono (tanpa # dan ikon api). Tabel Pesanan Terbaru: th uppercase 11px, No Order mono, Lihat Semua ink, divider #F9FAFB. Header halaman h1 + "Ringkasan toko hari ini." Judul kartu 16px semibold (bukan text-lg bold). Angka legenda donut mono. HP: kartu menumpuk, tabel scroll aman. Suite penuh 1197 hijau.

## 2026-12-01 — Redesign shell admin (layout admin.blade.php)

$impeccable redesain frame yang menampung semua halaman /office. Item nav aktif di sidebar: ink di atas ink (kontras nyaris nol) → pill putih berbayang — "lembar" dari dunia konten. Brand: MERCATORIA 22px/800 → mark kotak putih 28px "M" + wordmark 14,5px/700 yang menyembunyikan diri saat collapse. Breadcrumb "Dashboard / X" hardcode → seksi induk sebenarnya dari $navItems (Produk / Developer; di dashboard tidak dobel). Duplikat Logout (sidebar + topbar) dihapus — topbar saja. Detail dunia: Fraunces & IBM Plex Mono berhenti dimuat di admin (dunia sans penuh, hemat 2 font); ring fokus search indigo → ink; divider gray-200 → #ddd; flash message token (hijau #A8D5B9/#167A3D, merah outline #F3C4C4/#9E2B25) radius 12px; scrollbar tipis bertema; skip-link "Langsung ke konten"; label JS hasil cari Orders/Users → Pesanan/Pengguna. Topbar mobile diatur ulang: search lebih ramping, globe & nama disembunyikan di layar kecil agar logout tidak terdorong keluar. Semua kelas struktural (nav-link, nav-text, nav-link-active, admin-search-*) dan perilaku JS (collapse, drawer, scroll restore) tak berubah — 3 test sidebar/UAT hijau; suite penuh 1196/1197 (1 gagal = WIP peer di ProductVariableFlowTest, bukan file ini).

## 2026-12-01 — Redesign halaman Developer dengan bahasa Pengaturan

$impeccable redesain atas permintaan pemilik (menyukai bahasa visual halaman Pengaturan). Form Tambah kini baris label kiri + kontrol kanan dalam sub-blok abu: Nama, Slug (dengan hint “otomatis dibuat dari nama — boleh diubah”), Status jadi toggle switch (paritas baris daftar), tombol + Tambah Developer pill. Kartu Daftar Developer diberi header + deskripsi; sel Nama kini bermonogram awal (kotak 36px tint) di samping input; tombol bulk pill; footnote pivot diganti bahasa wajar (“Nonaktif hanya menyembunyikan developer dari form produk”); duplikasi copy “Edit langsung di baris” di footer dibuang (sudah ada di header kartu). HP: baris menumpuk, tabel scroll aman. Semua name field, JS bulk save/delete, auto-slug & modal tidak berubah. Suite: 2 test developer hijau; 1 test gagal berasal dari file WIP peer (ProductVariableFlowTest belum commit), bukan dari perubahan ini.

## 2026-12-01 — Redesign halaman Pengaturan Sistem ala WooCommerce

$impeccable redesain. Tab strip atas → **nav vertikal kiri bericon** (sticky, item terpilih border penuh ink, paritas daftar tipe email); di HP jadi chip scroll horizontal. Panel generik (Umum/Koin/MVP & Sanksi/SEO/Lainnya) yang tadinya dinding baris datar kini **dipecah sub-grup berjudul** dengan pola sub-blok #F9FAFB yang sudah dipakai tab Harga/Email/Security — Umum: Beranda & Katalog / Pesanan & Invoice / Kanal Sosial & Marketplace; Koin: Perolehan & Diskon / Referral / Bonus & Masa Berlaku; MVP & Sanksi: Tier MVP / Sanksi Keterlambatan; SEO: Beranda / Teknis / Analytics; Lainnya: Keranjang Ditinggalkan / Crush Ex & ONS / Akun & Verifikasi — urutan sub-grup eksplisit, bukan urutan baris DB. Lebar input dibatasi 420px (angka tidak lagi stretched), deskripsi tab ditambah, row grid 2 kolom dan menumpuk di HP. Efek samping dibenahi: unit dobel di 14 deskripsi setting (sumber controller & seeder memuat “(detik)/(hari)/(Rp)” yang view tambahkan lagi otomatis). Semua name field, validasi, kill-switch email, test-email & modal tidak berubah. Verifikasi: dump desktop (Umum + semua panel terbuka) & HP 390px; suite 1197 pass / 1 skip; ratchet form coverage tetap hijau; detector bersih.

## 2026-12-01 — Polish ronde 4: paritas kontrol, detail order, mobile

$impeccable polish. Baris edit-inline “Aktif” kini toggle switch seragam: payment-methods (checkbox polos → toggle 40×22 desain identik games/developers, dengan focus-visible). Sisa “Export” di tombol daftar pesanan → “Ekspor” (terlewat ronde 3, indentasi beda). Salam “Anda” terakhir di copy invoice (default controller + fallback blade) & pesan validasi register → “kamu”. Detail order dicek lewat dump: pill, badge, stamp timeline, tombol aksi sudah sesuai; tabel padat di HP 390px aman (overflow-x:auto di 4 halaman). Suite 1197 pass / 1 skip; detector bersih.

## 2026-12-01 — Audit ronde 3: baris berdata (badge, tombol aksi, tanggal, kode internal)

Ronde pertama-dua cuma ngecek halaman kosong; ronde ini dump 9 halaman dengan data. Temuan: tanggal bahasa campur — orders/order-show/cart-abandonments/settings/reports pakai format('d M') ("01 Dec 2026") sedangkan logs pakai translatedFormat ("01 Des 2026") → semua translatedFormat; badge & tombol Inggris: Published/Hidden/Draft → Terbit/Sembunyikan/Draf (badge, sejajar tab; pesan controller “sebagai Draft”→“sebagai Draf” + 4 assertion test), Edit→Sunting (produk, voucher, user), Preview→Pratinjau, Issue→Terbitkan (voucher), Blocked→Diblokir, Unblock→Buka Blokir, Export→Ekspor (6 tempat), tab logs Activity/Auth/Admin Log → Log Aktivitas/Log Autentikasi/Log Admin; badge role user customer/admin/super_admin → Pelanggan/Admin/Super Admin (label select & badge, nilai DB tetap); alasan spammer kode internal no_purchase_3x/manual/auto_ban → label Indonesia; jargon footnote games & developers (“products.game_id / pivot”) dihapus; “Bisa diklaim user”→pelanggan; + Tambah User→+ Tambah Pengguna; Hero Slides→Banner Slider (h1 sejajar sidebar); Default Store→Toko Bawaan; ROLE→PERAN. Suite 1196 pass / 1 skip; detector bersih.

## 2026-12-01 — Audit ronde 2: seragamisasi bahasa judul & header tabel admin

Sweep lanjutan setelah ronde pertama, fokus copy & a11y. Temuan terbesar: judul halaman bahasa campur dengan sidebar — Users/Vouchers/Spammers/Stores/Refund/Settings/Metode Bayar → Pengguna/Voucher/Spammer/Toko/Pengembalian Dana/Pengaturan Sistem/Metode Pembayaran; th refunds penuh Inggris (Order/Amount/Status/Reason → Pesanan/Nominal/Status/Alasan) plus th Store/Keywords/Badge/Total Order/AOV/Order di games, merch-categories, rank, split-boxes/batches → Toko/Kata Kunci/Lencana/Total Pesanan/Rata-rata Belanja/Pesanan. Label Metode Bayar “Code”→“Kode”; footnote Tag buang jargon “product_tag pivot”; tab Settings “State”→“MVP & Sanksi” (fix lengket: list in_array panel harus ikut, kena ratchet test form coverage); deskripsi settings buang “(detik)” dobel (suffix otomatis dari kunci *seconds); “Preorder”→“Pre-order” di sidebar & breadcrumb; 3 img dapat alt. Visual: text-gray-400 kontras 2,5:1 → #757575 di split-box-manager. Suite 1196 pass / 1 skip; detector bersih.

## 2026-12-01 — Audit “gak boleh belang” semua halaman admin

$impeccable audit menyeluruh 26 area admin + komponen Livewire. Temuan-belang yang dibetulkan: (1) split-box-manager di form produk pakai bahasa Tailwind sendiri — kartu 12px→16px, border gray→#F9FAFB, th tak uppercase→11px/600, input 4px→8px, tombol aksi link→outline kecil, tombol utama→pill, label status Inggris (open/full/closed/cancelled)→Buka/Penuh/Ditutup/Dibatalkan, teks closes_at→tutup otomatis; (2) border kartu #F0F0F0 di email-templates (8x) & products/form → konvensi #F9FAFB; (3) input pembayaran 4px→8px; (4) tombol kelas pe-btn/pe-col-btn 6px→pill; (5) 12x font-family:monospace generik→'Roboto Mono' (8 file: developers, games, orders, payment-methods, payments, spammers, tags, vouchers); (6) icon mati bi-fire-double di split-box-picker (frontend, defect nyata)→dua bi-fire. Sweep lain bersih: tanpa solid red di luar modal, tanpa bar satu-sisi, tanpa hover hilang, wire:key Livewire lengkap. Suite 1195 pass / 1 skip; detector tanpa temuan baru.

## 2026-12-01 — Polish halaman Template Email (pasca rombak peer)

$impeccable polish atas halaman baru b954e4f. Fix fungsional: tombol "Kirim Uji ke Email Kamu" tadinya di dalam `<form>` utama — form bersarang diabaikan browser sehingga kliknya malah menyimpan template, bukan mengirim email uji; kini form kirim-uji terpisah (pola `form=` id, seperti tombol hapus). Fix visual per craft-floor: bar seleksi satu-sisi (`inset 3px`) di daftar tipe diganti border penuh (ban one-sided bar); latar pratinjau kembali ke `#F8F9FA` (paper #F2EFE8 sisa eksperimen yang ditolak). Copy: buang meta-copy "ala WooCommerce", customer→pelanggan (7 deskripsi tipe di controller), "Emailku"→"Email Kamu". Mobile: grid 2 kolom kini runtuh 1 kolom di bawah 960px (media query `!important` untuk menang atas inline style), scroll internal daftar dilepas. Suite 1192 pass / 1 skip; detector tanpa temuan baru.

## 2026-12-01 — Penyamaan penuh UI admin + bugfix laporan crash tanggal pertama bulan

Permintaan pemilik: "samakan semua halaman admin, jangan ada yang terlewatkan". Audit menyeluruh lalu dirapikan: (1) kontrol form edit-inline yang masih 6px (users, games, developers, tags, merch-categories, payment-methods, variants/attributes) diseragamkan 8px — 30+ elemen; (2) tombol bahaya solid merah di halaman (Hapus/Tolak/Tutup & Refund/Ya Hentikan, 6 tombol) jadi outline merah — merah solid kini eksklusif langkah konfirmasi modal (aturan dicatat DESIGN-ADMIN.md); (3) 25 header tabel di vouchers/cart-abandonments/refunds/split-boxes diseragamkan ke standar 11px/600 uppercase; (4) pagination `links()` di 6 halaman admin ikut gaya pill: rule sentral menimpa styling app.css ber-palet frontend, view vendor dipublish, teks Indonesia via `lang/id.json`; summary dobel di products dihapus; (5) **bugfix nyata**: Tailwind v4 tidak memindai vendor/ (gitignored) sehingga class pagination Laravel tidak pernah digenerate — pagination admin tampil rusak dobel; fix `@source` eksplisit di app.css + npm run build; (6) **bugfix laporan 500 tiap tanggal pertama bulan**: `diffInDays()` Carbon 3 mengembalikan float, `to` endOfDay menghasilkan span 0.99 hari < step 1 → `range()` ValueError — laporan crash setiap awal bulan; fix bandingkan startOfDay→startOfDay. Suite 1193 pass / 1 skip; detector tanpa temuan baru.

## 2026-11-30 — Skin modern halaman admin: tombol pill, kartu 16px, hover halus (kalibrasi Devault/Inspora/Saaspo)

Permintaan pemilik: layout & alur tetap WooCommerce, tapi kulit jangan "pasaran" — acuan selera inspora.design, devault.design, saaspo.com (audit: ketiganya galeri inspirasi; yang bisa diambil tone-nya, bukan layout-nya). Diterapkan hanya di dunia `/office`, frontend tidak tersentuh: (1) semua tombol jadi pill 9999px — CSS sentral di `layouts/admin.blade.php` meng-override inline `border-radius:8px/6px` tombol/a/label pilih-file, class `or-btn`/`ord-btn`/`rp-btn`/`lg-export`/`lg-page` diupdate langsung; aksi kecil di baris tabel (Edit/Notif/Hapus, radius 6px) ikut pill; (2) kartu standar radius 16px (`ord-card` 12→16); sub-blok dalam kartu tetap 12px; (3) input/tabel/dropdown sengaja tetap 8px — area padat data butuh kotak tenang; (4) `main h1` tracking -0.02em; (5) hover kartu = bayangan menguat halus tanpa translateY; (6) ikon topbar bulat penuh. Aturan dicatat di `DESIGN-ADMIN.md` bagian baru "Skin Modern". Verifikasi visual dump 6 halaman (dashboard, vouchers, orders, logs, reports, settings, users) di 1440px & 390px; suite 1194 pass / 1 skip; detector impeccable tanpa temuan baru.

## 2026-11-30 — Redesain halaman Voucher ($impeccable) — selaras bahasa visual Dashboard/Laporan

Permintaan pemilik. `admin/vouchers/index.blade.php` ditulis ulang dari gaya inline-style ke kosakata Tailwind halaman model: header `text-xl tracking-[-0.02em]`, tiga kartu stat ala Dashboard (Total Template · Sudah Diterbitkan · Bisa Diklaim Publik — angka mono), kartu tanpa strip abu-abu di kepala, tombol ber-state Tailwind (hover transition, focus ring hitam pada input), tabel hover halus, dialog `rounded-2xl` dengan autofocus ke input pertama (kotak fokus jelek di tombol × hilang). Fungsi identik: buat/sunting/terbitkan/hapus + confirm AppModal, semua diperiksa end-to-end di browser. Dua perubahan isi: (1) kolom tabel "Tipe" dihapus karena seluruh voucher memakai satu jenis (Nominal Rp) — diberi catatan kecil di bawah tabel; (2) badge Aktif/Total di header diganti kartu stat. Temuan detector = advisory palet incumbent + beberapa milik layout bersama, bukan drift.

## 2026-11-30 — Halaman Template Email dirombak ala WooCommerce: daftar tipe + editor + preview email utuh

Permintaan pemilik: `/office/email-templates` bentukan UI-nya seperti template email WooCommerce — ada editor dan bisa lihat versi HTML seperti email yang terkirim. Sebelumnya halaman ini cuma daftar form polos (semua template di satu halaman, preview = teks plain). Kini dua kolom: **kiri = editor** (subjek, isi mono 12 baris, chip variabel klik-untuk-sisip, toggle Aktif, Kirim Test, Hapus), **kanan = daftar 27 tipe email bawaan (PRD 24.2) bergrup** (Pesanan · Akun · Koin & Voucher · Layanan Pelanggan · Lainnya · Khusus Admin) dengan badge status: Pakai default / Nonaktif — default / Kustom aktif. Pemilihan tipe via `?code=`.

**Preview baru**: iframe yang merender email utuh seperti yang diterima customer — amplop From/Subject, kartu putih + logo + footer ala `vendor/notifications/email.blade.php` di latar kertas. Data contoh dari `renderSample()`; ada route POST baru `email-templates.preview-live` sehingga editor bisa dipreview live (debounce 600ms) **tanpa simpan dulu**. Body di-sanitasi `clean_html`; teks biasa dirender `nl2br`.

File: `EmailTemplateController` (KNOWN_TYPES 27 tipe + grouping + previewLive + emailFrame), `EmailTemplateService::VARIABLES` jadi public, `routes/web.php` +1 route, view rebuild. Test: EmailTemplateTest/EmailTest/AdminUiFixTest 15/15. Alur simpan diperiksa end-to-end di browser (ubah → flash "diperbarui" → DB berubah → restore). Temuan detector impeccable = advisory bahasa visual incumbent (warna/font admin lain), bukan drift.

## 2026-11-30 — Bugfix: Alpine.js tidak ter-load — modal gift tampil memaksa di halaman Edit User

Laporan pemilik: klik Edit pada user customer → halaman edit langsung dipenuhi modal "Kirim Gift". Akar: modal (dan modal preview gambar di form produk) pakai directive Alpine (`x-show="open"`), tapi Alpine tidak pernah diimpor di entry admin `resources/js/app.js` — overlay tidak pernah disembunyikan dan semua klik Alpine mati. Fix: import + start Alpine di `app.js` (paketnya sudah ada di package.json) + rule `[x-cloak]{display:none!important}` di app.css. Verifikasi di browser: halaman Edit User bersih, modal hanya terbuka via tombol Kirim Gift dan bisa ditutup.

## 2026-11-30 — Form Tambah User: alamat pakai dropdown berantai ala Edit Profil

Umpan pemilik: UX alamat di Tambah User (admin) jauh dari Edit Profil. `admin/users/form.blade.php` (create) ditukar dari input teks bebas jadi dropdown berantai Provinsi → Kota/Kabupaten → Kecamatan → Kode Pos dari `api/regions` (data Kemendagri), ID region ikut tersimpan (`provinsi_id`, `kota_id`, `kecamatan_id` — nullable saat fallback input manual bila API gagal). `UserController::store()` menerima 3 ID baru (nullable). Test baru di `InjectUserTest` (ID tersimpan); verifikasi visual cascade di browser (39 provinsi, rantai ke kode pos 12110 berjalan).

## 2026-11-30 — Pre-order Builder dirombak: editor galeri foto menggantikan GrapesJS

Keputusan pemilik setelah melihat hasil: editor GrapesJS (ala Elementor) tidak sesuai kebutuhan — halaman preorder pada dasarnya **galeri foto**: 1 banner besar + baris foto 1–5 kolom, tanpa editor teks. Dibangun editor khusus (vanilla JS, bundle 4.95 KB vs ratusan KB): kartu Banner Besar (pilih/ganti/hapus), daftar baris dengan pemilih jumlah kolom 1–5, slot upload per kolom dengan geser/urut, pindah urutan baris, dan judul kecil opsional di atas banner. Konten disimpan JSON v2 di kolom `content` yang ada (tanpa migration); server memvalidasi ulang (hanya path `preorder/*`, tolak traversal) dan membangun ulang struktur. Frontend `/preorder-baru` merender grid N kolom; di HP baris 3–5 foto menjadi 2 kolom; konten HTML legacy era GrapesJS tetap dirender sebagai fallback. Paket `grapesjs` + `grapesjs-preset-webpage` dihapus dari npm. Test: PreorderBuilderTest + PreorderPageTest 17/17 (4 baru), suite penuh hijau, phpstan 0.

## 2026-11-30 — Hapus fitur "Kirim Notifikasi manual" dari daftar Pengguna (deviasi D10)

Keputusan pemilik: tombol **Notif** di `/office → Pengguna` dibuang — kasus penggunaannya semua sudah terotomatisasi (`order_status` untuk verifikasi bukti/status order, `coin_expiring` untuk koin kedaluwarsa, `split_batch_*` untuk kloter), sisa kasus nyata lebih tepat lewat kontak personal. Dibongkar: tombol + modal di `admin/users/index.blade.php`, route `office.users.notify`, `UserController::notify` (+import tak terpakai), test `AdminManualNotifyTest`. Deviasi tercatat di DEVIASI-PRD **D10** (PRD §22.6 perlu dikoreksi). Riwayat notif `admin_manual` lama di DB tetap tampil di bell customer sampai retensi normal.

## 2026-11-29 — Bugfix audit orphan storage + kolom Logo zombie di halaman Developer

Audit permintaan pemilik "replace foto tidak boleh menyisakan orphan": foto produk/varian/deskripsi, logo game, hero slide, dan QR metode bayar sudah benar menghapus file lama (tayang + master originals + compressed + thumb). Dua kebocoran justru ada di jaring pengamannya: (1) `storage:cleanup-orphans` mingguan masih mengueri kolom `developers.logo_path` yang sudah di-drop — scheduler bakal crash tiap Minggu 03:00; (2) gambar yang ditanam editor Quill hidup di kolom `content` HTML (halaman CMS & preorder), bukan kolom path, sehingga dianggap orphan dan dibuang tiap minggu. Kini konten Page + PreorderPage ikut diskan. Test baru: StorageCleanupOrphansTest 7/7.

Sekalian critique `$impeccable` halaman Developer: header tabel 5 kolom vs body 4 (kolom Logo zombie, sisa fitur dihapus) membuat toggle Aktif nyasar + gap mati; kontrol tanpa nama bagi screen reader; fokus toggle tak terlihat; modal tanpa role/Esc. Semua dibeneri.

## 2026-11-29 — Alur varian dirombak ala WooCommerce: Simpan Varians terpisah + pagination

Request pemilik: simpan varian jangan nyatu dengan Simpan produk utama, dan tabel varian harus ber-pagination. Panel Varian sekarang punya tombol **Simpan Varians** (AJAX, endpoint `POST office.products.variants-save`, transaksi sendiri + Admin Log + aturan terbit) — input varian pindah ke `form-variants-save` (atribut `form=""`) sehingga tombol Simpan utama tidak lagi mengirim data varian. Tabel varian dipaginasi 15/halaman dengan info "Menampilkan 1–15 dari N", tombol Tampilkan Semua, dan navigasi AJAX; markup pindah ke partial `admin/products/partials/variants.blade.php` (sumber tunggal render awal & hasil AJAX). Bonus bugfix: hapus varian tunggal/semua kini AJAX + konfirmasi AppModal (atribut `data-form-confirm` lama tidak pernah di-handle siapa pun — delete jalan tanpa modal). Redirect setelah tambah/bulk kembali ke halaman pagination aktif (`vpage`).

Test baru `AdminProductVariantsTableTest` (5): pagination & clamp halaman, Simpan Varians tidak menyentuh produk induk, SKU duplikat 422, hapus AJAX balas HTML, struktur form. Suite penuh hijau, phpstan 0.

## 2026-11-30 — Clarify: satu nada suara + satu glosarium istilah (sesi impeccable)

Suara brand tercatat di PRODUCT.md: "sopan dan langsung, bukan bahasa korporat". Sapu copy admin & auth yang menyimpang: slang "gak checkout" → "belum checkout", "Silakan buat…" → "Buat… langsung", "Cart" → "Keranjang", "Anda" → "kamu" (web; dokumen invoice tetap "Anda"). Glosarium istilah diseragamkan: customer→pelanggan, user→pengguna, order→pesanan (label & kalimat; istilah domain "no. order", "Issue", "Follow-up", "checkout" tetap). Alert denda di Input Order yang pakai border satu sisi diganti border penuh. Bonus temuan teknis: angka chip filter status pesanan tampil "1.00" → cast int. Suite 1193/1194 passed.

## 2026-11-30 — Polish frontend: auth, errors, beranda, dashboard pembeli (sesi impeccable)

Audit 20+ halaman frontend (login, register, lupa/reset password, 2FA, error 403/404/419/429/500, coming-soon, katalog game/developer, keranjang, bayar, pesanan, profil, koin, voucher, referral) menemukan tiga pola lokal yang menyimpang: (1) **eyebrow** di atas judul kartu ("AKUN", "PENDAFTARAN", "KEAMANAN", "ERROR 404", "INFO", "GAME") di 14 blade — dihapus beserta CSS-nya, judul jalan sendiri; (2) heading beranda "MERCH BARU" uppercase sedangkan "Jelajahi Game Favoritmu" normal-case — dinormalisasi ke "Merch Baru" bold; (3) angka metrik akun (Total Pesanan, Koin Aktif, "0 Berhasil") pakai display monospace — diganti sans tabular-nums. Identitas dunia frontend yang konsisten dipertahankan: tombol CTA uppercase, label form uppercase, footer gelap, Roboto. Dua test pin string di-update. Suite 1193/1194 passed.

## 2026-11-30 — Normalisasi sisa label uppercase di rantai order & dokumen (sesi impeccable)

Susulan "jangan ada yang dikecualikan": label kelompok form di layout order (ord-col-title, ord-subhead) dinormalisasi ke sans normal-case 12px/600, label "DETAIL ONGKIR" di detail pesanan jadi normal-case, label "IP TERKAIT" di Spammer juga. Di dokumen: judul "INVOICE / RECEIPT" dan label "BILLED TO" / "PAYMENT & FULFILLMENT" di invoice asli maupun preview Desain Dokumen jadi normal-case, chip status/tier dan tagline brand ikut; stempel LUNAS/DP dan header tabel item di dokumen tetap uppercase karena memang konvensi stempel & header tabel. Suite 1193/1194 passed; detector 0 temuan non-font.

## 2026-11-30 — Polish pass kedua: audit penuh 30+ halaman admin (sesi impeccable)

Re-audit seluruh halaman admin (termasuk yang belum pernah dicek: Pesanan, Detail Order, Input Order, Users, Edit User, Rank Pelanggan, Desain Dokumen, Log Sistem) untuk pass polish final. Tiga temuan kecil, semuanya dibenahi: label "TIPE PRODUK" & "STATUS" di form produk yang masih uppercase → normal-case mengikuti label lain; kartu utama halaman Edit User yang pakai border #F9FAFB (nyaris tak terlihat di atas putih) → #ddd sesuai konvensi kartu admin. Label kelompok form ala WooCommerce (ord-col-title), label di preview dokumen, dan monospace data teknis dinyatakan sengaja dan dipertahankan. Suite 1193/1194 passed.

## 2026-11-30 — Polish halaman admin: selaraskan ke model Dashboard & Laporan (sesi impeccable)

Audit 18 halaman admin (kecuali Dashboard & Laporan yang jadi model) menemukan dua pola menyimpang: **eyebrow** label kategori di atas judul ("TRANSAKSI", "PROMOSI", "KONTEN", "KATALOG") dan label/header pakai **monospace uppercase letter-spaced** ("BUAT VOUCHER BARU", header tabel "ORDER/AMOUNT", label statistik). Dihapus/dinormalisasi ke gaya model: judul halaman polos 24px, header kartu normal-case 16px/600, header tabel sans 11px/600 uppercase, label statistik sans normal-case. Diterapkan di: Vouchers, Refund, Verifikasi Pembayaran, Keranjang Ditinggalkan, Kloter SplitBox, Preorder Builder. Monospace pada nilai data (kode voucher, no. order, slug, IP) tetap dipertahankan karena memang data teknis. Suite penuh hijau; detector 0 non-advisory.

## 2026-11-30 — Audit ulang upload foto admin: 4 belang terakhir dibungkus (sesi impeccable)

Sisa ketidaksamaan widget upload yang ketemu & dibungkus: (1) baris "Tambah Variasi Manual" di form produk masih pakai input file native `width:110px` — diganti widget mini ala baris varian (frame 64px + tombol Pilih/Ganti + error + Batal); (2) form tambah Hero Slides menaruh tombol "Pilih Gambar" di dalam frame — dirapikan ke pola produk (frame preview "Seret & lepas di sini", tombol di bawah, hint & error di bawah tombol), placeholder ikon ikut disembunyikan saat gambar dipilih; (3) tombol gambar deskripsi produk di-inline-jadi full-width seperti Foto Utama; (4) hint format/limit form Game pindah ke bawah tombol (catatan bawah form kini cuma info). Verifikasi interaksi via browser dump: pilih file valid → preview + Batal; file salah → error inline. Suite penuh hijau.

## 2026-11-30 — Bugfix beranda: strip putih di bawah kartu game dihapus

Kartu game di beranda (grid "Jelajahi Game Favoritmu") punya `background:#fff; padding-bottom:15px` di anchor `.hp-game` — tampil sebagai strip putih nyembul di bawah tiap kotak, plus `row-gap: 44.7px` (nilai pecahan aneh) bikin jarak antar baris gak konsisten dengan antar kolom (20px). Keduanya dibuang: kartu sekarang murni gambar square dengan label di dalam, gap grid seragam 20px. Berlaku untuk beranda utama & beranda bot (partial `_home-style` bersama).

## 2026-11-29 — Widget upload gambar admin diselaraskan ke pola form produk (sesi impeccable)

Halaman admin dengan upload foto kini memakai pola yang sama dengan form produk: frame dashed dengan preview ("Belum ada … / Seret & lepas di sini"), tombol Pilih/Ganti, hint "JPG, PNG, atau WebP · maks N MB", baris error inline, drag & drop, dan validasi tipe/ukuran di sisi klien sesuai limit server (game & hero 5 MB, QR & logo dokumen 2 MB). Diubah: Game (form tambah jadi frame 120px + kolom Logo baris jadi thumbnail dashed 44px yang bisa diklik, avatar duplikat di buang), Metode Pembayaran (QR form tambah 96px + baris & baris dinamis 44px, tanpa upload instan tetap lewat Simpan Perubahan), Desain Dokumen (logo 96px + preview live invoice tetap jalan), Hero Slides (tambah validasi tipe/ukuran + baris error). Suite penuh hijau; detector hanya advisory.

## 2026-11-29 — Developer tanpa foto (keputusan pemilik)

Developer tidak lagi memakai logo/foto sama sekali: form upload & tombol "Ganti" di admin Developer dihapus, kolom Logo di tabel dibuang, controller berhenti validasi/menyimpan/menghapus file, model & factory dibersihkan, header katalog per-developer tak lagi menampilkan gambar, dan kolom `developers.logo_path` di-drop via migration. Test logo developer diganti nama jadi `GamePhotoTest` (sisa cover logo game). Suite penuh hijau.

## 2026-11-29 — Bugfix: harga varian di form produk tidak lagi muncul "45.00"

Input Harga pada baris varian (form produk admin) memakai nilai mentah kolom decimal dari DB, jadi angka bulat yang diisi admin tampil kembali sebagai `45.00`. Sekarang dipakai helper `format_rmb` di Harga utama, Diskon, dan Harga varian (termasuk partial `variants.blade.php` hasil refactor). Helper diperketat sesuai keputusan pemilik: yang di-input itulah yang tampil balik — angka bulat tampil tanpa desimal (`45.00` → `45`), desimal tampil tanpa trailing zero (`50.50` → `50.5`, `50.55` → `50.55`). Suite penuh hijau.

## 2026-11-29 — Pembaruan dependensi menyeluruh: Laravel 13.44.1 + 3 upgrade major + 1 paket mati dibuang

Persiapan launch VPS (pemilik: "gas semua"). Bloker mesin: Avast Web Shield memintasi SSL semua download composer (curl error 60) — diatasi pemilik dengan menonaktifkan scan HTTPS sementara.

| Paket | Sebelum → Sesudah | Catatan |
|---|---|---|
| laravel/framework | 13.39.0 → 13.44.1 | minor/patch, tanpa perubahan kode |
| spatie/laravel-sitemap | 7.4 → 8.2 | API dipakai kompatibel (Sitemap::create, Url, lastmod) |
| spatie/laravel-activitylog | 4.12 → **dihapus** | audit menemukan paket tidak pernah direferensikan — repo pakai `App\Models\ActivityLog` buatan sendiri |
| intervention/image | 3.11 → 4.4 | API v4: `ImageManager(new Gd\Driver)`, `read()`→`decode()`, `encodeByExtension()`→`encodeUsingFileExtension()`, `align(h,v)` grid 9-titik; watermark kini wajib font file → DejaVuSans.ttf ikut repo (`resources/fonts/`, lisensi bebas) |
| livewire/livewire | 3.8 → 4.4 | satu breaking: data render `'slots'` bentrok fitur internal SupportSlots (SlotProxy) → rename `slotRows` di SplitBoxPicker |

Verifikasi per-langkah: sitemap SeoTest 12/12, gambar ProductImageUploadTest 16/16 + SettingsEffectTest watermark 3/3, SplitBox* 26/26, **full suite 1186/1187** (1 skip MySQL) di setiap step, phpstan 0.

## 2026-11-29 — Dashboard user: kartu Absen Harian naik ke bawah kartu statistik + selaras design system (keluhan pemilik)

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Posisi kartu | `frontend/profile/show` | Section Absen Harian pindah dari dalam area tab "Pesanan Saya" ke langsung di bawah 4 kartu statistik (di atas navigasi tab) | Permintaan pemilik: absen bukan bagian tab pesanan |
| Konsistensi UI | `frontend/profile/show` + `resources/css/app.css` | Isi kartu dibungkus `.ac-body` (padding 20px seperti section lain — sebelumnya full-bleed menempel tepi kartu); token teks ci-* diseragamkan (14px/20px, line-height eksplisit, gap sel 8px, padding sel 10px) | Kartu absen terlihat "aneh" karena konten tak berpadding — sekarang selaras dengan Tagihan/Daftar Pesanan |

## 2026-11-29 — Form produk: slug, developer & toko wajib (keputusan pemilik)

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Validasi produk | `ProductFormRequest` | `developer_id` & `store_id` → `required` (ada di `exists`). Slug: wajib di UI (tanda *) + JS auto-isi dari nama; validasi `nullable` + controller auto-generate bila kosong (auto-draft tanpa nama tetap bisa disimpan) | Permintaan pemilik: developer & toko tidak boleh kosong, slug tidak lagi opsional |
| Form produk | `admin/products/form` | Field Developer (setelah Game), Toko, Kategori, Tag masuk grid "Informasi Produk"; Slug diberi tanda wajib; blok "Kategori & Toko" + Tag di sidebar dihapus; sidebar tinggal Terbitkan + Foto Utama | Susunan baru sesuai permintaan: Nama/Slug → Game/Developer → Toko/Kategori → Tag |
| Test | 14 file feature | Payload test kini mengirim `developer_id`/`store_id` (factory) mengikuti validasi baru | Paritas suite: 1186/1187 hijau (1 skip MySQL) |

## 2026-11-29 — Cookie remember-me dipendekkan: 5 tahun → 30 hari (keputusan pemilik)

Diskusi audit security (9 poin pemilik). Default Laravel untuk cookie "Ingatkan saya" itu ~5 tahun — terlalu panjang untuk toko retail. Kini dikunci di `config/auth.php` (`guards.web.remember` = 60×24×30 menit, fitur bawaan Laravel 13 via `setRememberDuration`). VPS KVM 1 → **tetap bcrypt cost 12, gak upgrade argon2id** (argon2 butuh ~64 MB RAM per hash — rentan saat bruteforce di VPS 1 GB; bcrypt 12 + rate limit + lockout sudah pas).

Verifikasi: test baru `RememberMeDurationTest` (Set-Cookie remember_web expires ±30 hari), regresi auth 78/78 hijau.

Audit lain yang ikut dipastikan aman (tanpa perubahan kode): SQL injection (semua raw fragment pakai bindings/konstanta, sort whitelisted), honeypot 3 field + Turnstile di login/register, hash password bcrypt@12, lockout login 3 lapis (rate limit 5/menit setting, lockout 15 menit setting, 20× per akun anti-DoS), logout menghancurkan session server + regenerate CSRF, role tidak mass-assignable + whitelist + minimal 1 super_admin, cookie session httponly+same_site lax+secure otomatis di HTTPS.

## 2026-11-28 — Bugfix: "Simpan Atribut" tidak lagi bikin produk + reload (ala WooCommerce)

Laporan pemilik: di form produk variable baru, klik "Simpan Atribut" malah memunculkan "Produk berhasil dibuat." + halaman reload — beda dengan WooCommerce yang menyimpan atribut in-place.

Penyebab: tombol itu `type=submit` di dalam form utama produk — di mode create dia benar-benar meng-submit `products.store`.

Fix:
- **Endpoint baru** `POST /office/products/{id}/attributes` (`products.attributes`): validasi + `syncAttributes` saja (transaksi, guard orphan varian tetap), balas JSON berisi daftar atribut hasil re-render (partial baru `admin/products/partials/attributes`)
- **Mode edit**: tombol kini AJAX → swap `#attributes-list` in-place (listener pakai delegasi di container, selamat swap), fingerprint atribut direset, flash inline "Atribut tersimpan." — tanpa reload
- **Mode create**: produk belum punya id → **silent store** via AJAX (draft + atribut ikut tersimpan, jalur JSON `products.store` yang sudah ada), lalu pindah ke halaman edit `#atribut` dengan pesan sessionStorage "Produk draft dibuat & atribut tersimpan…" — gak ada flash membingungkan
- Validasi gagal (mis. nama/field wajib) kini tampil inline tanpa kehilangan input

Verifikasi: `AdminProductAttributesTest` 4/4 baru (endpoint memperbarui/swap, tolak hapus nilai terpakai varian, silent-store create mengembalikan product_id + atribut tersimpan, guest ditolak), full suite 1185/1186 (1 skip MySQL), phpstan 0.

## 2026-11-28 — Rapi-kan rantai migration: drop-migration admin_note dibuang

Permintaan pemilik: "masukin di migration biar nanti bisa migrate fresh". Drop-migration `2026_11_28_100000` (dibuat peer di 8393ce4) kini redundan — base migration `create_orders` sudah tidak membuat `admin_note`, jadi file itu hanya no-op pemberat di rantai. Dibuang dari `database/migrations/`; referensi `orders.admin_note` di kode kini nol (UI/backend dibersihkan di 8393ce4); catatan sejarah di `doc/DEVIASI-PRD.md` D8 disesuaikan. `migrate fresh` langsung menghasilkan schema final tanpa file drop. Verifikasi: InjectOrderTest 27/27, Cart+Invoice 12/12, full suite 1180/1181 (1 skip MySQL).

## 2026-11-28 — Blok Q&A accordion untuk halaman CMS + bugfix purifier menelan heading

Lanjutan editor CMS (permintaan pemilik: "accordion kek gini: di editor blok rapi yang bisa diedit langsung; di halaman accordion klik-buka").

- **Tombol Q&A di toolbar Quill** — klik → sisip skeleton `<h4 class="faq-q">Pertanyaan baru?</h4>` + paragraf jawaban di posisi kursor, pertanyaan langsung terseleksi siap diketik over. Di editor tampil sebagai chip indigo (label ikon speech bubble), tetap teks biasa yang bisa diedit di tempat
- **Accordion di halaman publik** — helper `faq_to_details()` (helpers.php) mengelompokkan pasangan `h4.faq-q` + node jawabannya menjadi `<details class="faq-item"><summary>…</summary><div class="faq-a">…</div></details>` saat render `frontend/page/show`; pakai `<details>` native (crawlable, aksesibel, tanpa JS). Konten di luar blok Q&A lolos tanpa disentuh; styling chevron digambar CSS (bukan glyph), selaras dunia frontend
- **BUGFIX purifier**: profil `default` di `config/purifier.php` tidak mengizinkan heading & blockquote — konten CMS yang disimpan lewat admin lama kehilangan seluruh H1–H6/quote-nya (terverifikasi: `<h2>Judul</h2><blockquote>x</blockquote>` dicerna jadi `<p>Judulx</p>`). Sekarang mengizinkan `h1,h2,h3,h4[class],h5,h6,blockquote`; marker Q&A lewat `h4[class="faq-q"]`. Catatan: konten lama yang sudah tersimpan masih dalam kondisi flat — perlu di-edit ulang dari admin
- Verifikasi: `FaqBlockTest` 4/4 baru (purifier menyimpan struktur, faq_to_details mengubah pasangan, lolos tanpa Q&A, halaman publik render accordion), full suite 1180/1181 (1 skip MySQL), phpstan 0; editor & accordion dicek visual di browser

## 2026-11-29 — Proporsi kolom halaman order: kiri (form) dilebarkan

Umpan pemilik: halaman Input Order (dan Detail Order — keduanya satu komponen layout) tidak proporsional; kolom kanan (Aksi Order/Bukti Pembayaran/Pelunasan & Denda) makan ±1/3 lebar padahal isinya kartu sempit. `components/admin/order-layout.blade.php`: grid `2fr : 1fr` diganti `minmax(0,1fr) : minmax(300px,360px)` — form kiri makan sisa lebar, kartu aksi kanan cukup 300-360px. Verifikasi visual via browser di 1280px (592:360) dan suite order hijau.

## 2026-11-29 — Cron lokal DIHAPUS pemilik — penjadwalan hanya di VPS

Pemilik menghapus sendiri Task Scheduler **"Mercatoria Schedule"** + `scripts/local-schedule.bat` karena menjalankan schedule tiap 1 menit di local itu **mengganggu** (proses php berulang tiap menit di mesin kerja). Keputusan: **jangan buat cron di local, pasang di VPS**. Konsekuensi: command cron (expired coin/voucher/cart reminder, hangus, denda, dsb. — 19 command) **tidak berjalan di lokal** sampai pindah VPS; hapus cek command di lokal tetap bisa via `php artisan schedule:run` manual. `OPS-DEPLOY.md` baris cron diperbarui: status ✖ VPS-only + perintah cron standar saat pindah.

## 2026-11-29 — Kartu produk kembali ke referensi katalog.txt: chip game & developer dibuang

Permintaan pemilik: kartu katalog menampilkan label `[GAME]` + chip developer **di atas nama produk** padahal nama produk sudah diawali `[GAME]` — di referensi `doc/kodingan/katalog.txt` (katalog lama) kartu = gambar → nama → harga saja. Perbaikan di `components/product-card.blade.php`: blok `.pc-meta` (`.pc-game` + `.pc-dev`) dihapus beserta CSS-nya, prop `$simple` jadi tidak diperlukan dan dihapus bersama 2 pemanggilnya (`product/show`, `search/index`). Tag presale/new/limited di pojok gambar tetap (ada di kartu baru sekarang). Verifikasi: `view:cache` hijau, `CatalogPageTest`+`UiComponentsTest`+`CrawlerVerificationTest` 25/25, render langsung komponen dari dev DB → kartu = flag → nama → harga. Detektor impeccable: 0 temuan baru (Roboto + palet file = bahasa visual incumbent, advisory saja).

## 2026-11-28 — Keputusan pemilik: hapus template & revoke voucher

Pemilik memutuskan (referensi WooCommerce):
1. **Hapus template voucher**: dibiar­kan seperti sekarang (FK cascade menghapus semua user_voucher ikut template). Alasan pemilik: di WooCommerce hapus voucher juga boleh; kalau voucher yang mau dikembalikan saat refund ternyata sudah terhapus, ya hilangkan saja. Terverifikasi: refund sudah diam-diam skip bila baris voucher hilang (`RefundService` where→update = no-op) dan view pakai null-safe — **tanpa perubahan kode**.
2. **Revoke user_voucher**: hanya untuk voucher yang **belum dipakai di order** (`order_id` null). Kalau sudah dipakai → ditolak dengan pesan (baris tetap ada supaya refund FP bisa mengembalikan voucher). Implementasi di `VoucherController::revoke()` + 2 test regresi baru di `VoucherClaimTest` (5/5). Pemilik: di WooCommerce tidak ada revoke; semantik yang masuk akal = ala "restrict".

Full suite **1182/1183 (1 skipped MySQL)**, PHPStan 0, Pint bersih.

## 2026-11-28 — Audit ronde baru: 1 bug difix, 2 butir butuh keputusan pemilik

Audit menyapu seluruh controller admin yang belum pernah diaudit dalam (Voucher, PaymentMethod, Store, CartAbandonment, CustomerRank, Dashboard, Report, Search, Notification, Spammer, Log, EmailTemplate, HeroSlide, Game, Developer, Tag, MerchCategory) + fitur absen harian (CheckInService) + ProfileController. Kesimpulan umum: kualitas bagus (guard role, AdminLog konsisten, csv-safe anti CSV injection, region chain tervalidasi).

**Fix (commit `c718194`)**: `ProfileController::claimVoucher()` — cek `exists()` lalu `create()` tanpa proteksi = race dobel-klik bisa bikin **user_voucher ganda** (tabel `user_vouchers` sengaja tak punya unique(user_id, voucher_id) karena gift admin boleh issue voucher sama lebih dari sekali). Kini cek exists dilakukan SETELAH `lockForUpdate` row user dalam transaksi — pola sama dengan guard koin `2f25593`/`f5b8a67`. Test `VoucherClaimTest` 3/3 hijau, full suite 1180/1181, PHPStan 0.

**Butir yang butuh keputusan pemilik (belum diubah):**
1. **Hapus template voucher menghapus semua voucher milik user** — FK `user_vouchers.voucher_id → vouchers.id` = `cascadeOnDelete`, dan `VoucherController::destroy()` langsung `delete()`. Voucher aktif, kadaluwarsa, dan yang sudah dipakai ikut lenyap; refund FP yang seharusnya mengaktifkan ulang voucher (`RefundService` baris ~456) jadi tidak bisa. Pilihan: (a) larang hapus template yang masih ada user_voucher, (b) hapus jadi nonaktifkan (soft), atau (c) tetap cascade kalau memang mau.
2. **`revoke()` menghapus baris user_voucher** — kalau voucher itu sudah terpakai di order (status `used_at_checkout`), hapus membuat refund FP tak bisa mengembalikan voucher; riwayat penggunaan juga lenyap. Pilihan: (a) revoke = tandai status baru `revoked` (butuh status enum), (b) larang revoke voucher yang sudah dipakai, atau (c) biarkan.

Catatan lain (tidak diubah): `ReportController::getChartData()` bila filter from > to menghasilkan grafik aneh (minor, admin-only); `ProfileController::coins()` memuat semua transaksi tanpa paginasi (performance jauh di hari); WIP agent UI menambah `api/`, `vercel.json`, `.vercelignore` + file temp berserakan di root — Vercel bukan runtime PHP native, perlu konfirmasi pemilik sebelum dianggap serius.

## 2026-11-28 — Resep fix `npm run build` di salinan v2 (OneDrive, server localhost:8000)

Salinan v2 (`C:\Users\BayuD\OneDrive\Documents\GitHub\v2\mercatoria`) gagal build karena 3 hal berlapis — sudah dibereskan auditor di tempat, bukan di repo ini:

1. **Paket `quill` hilang** → `npm install quill@^2.0.3` (kini ada di `package.json` v2).
2. **esbuild "Access is denied" saat build** — chunk input >1 MB ditulis ke file temp (`esbuild-<hex>`) dan proses Go esbuild gagal menghapusnya; deterministik di Windows ini. Workaround permanen: threshold temp-file dinaikkan `1MB → 64MB` di `node_modules/esbuild/lib/main.js` (baris `input.length > 1024 * 1024`) sehingga input selalu lewat pipe. **Catatan: patch ini hilang kalau `npm install` dijalankan ulang di v2** — backup ada di `node_modules/esbuild/lib/main.js.orig-bak`.
3. **"Transforming destructuring ... is not supported yet"** di kode quill (`const { tooltip } = this.quill.theme`) — default target Vite memicu lowering destructure yang esbuild tak dukung. Fix: `build: { target: 'es2020' }` di `vite.config.js` v2. Plus perbaikan kecil di `resources/js/quill-editor.js` v2 (destructure `await` dipecah dua baris — semantik sama persis).

Hasil: `npm run build` v2 hijau berulang (±12 s). Repo utama TIDAK berubah (build-nya sendiri sudah hijau).

## 2026-11-28 — Preorder Builder diverifikasi end-to-end oleh auditor (tugas pindah v2 Elementor)

Pemilik minta halaman `pre-order-baru` di Elementor bisa direplikasi & diatur posisinya oleh admin. Audit hasil: **fiturnya sudah ada** — `PreorderPage` (halaman tunggal `preorder-baru`) + editor **GrapesJS 3 kolom ala Elementor** (`/office/preorder`, blok: Banner Atas, Teks, Baris Foto 3/4/5, panel style Ukuran/Tipografi/Dekorasi, preview desktop/tablet/mobile, undo/redo, upload gambar privat `/office/preorder/assets`). Verifikasi di browser: builder render, simpan → DB → sanitasi `clean_html('preorder')` (class & `<style>` grid dipertahankan, script dibuang) → halaman publik `/preorder-baru` menampilkan replika struktur halaman Elementor (banner + overlay judul → blok teks bonus berwarna → baris 5 thumbnail → poster full-width → heading Durasi merah → baris 3 thumbnail) dengan CSS grid utuh. `PreorderBuilderTest` + `PreorderPageTest` 12 test hijau. **Tidak ada kode diubah** — konten demo (placeholder) dibiarkan publish di lokal agar pemilik bisa lihat; tinggal diganti gambar asli lewat builder.

Catatan penting yang ditemukan saat verifikasi (bukan bug builder):
1. **`localhost:8000` bukan folder kerja repo ini** — server jalan dari `C:\Users\BayuD\OneDrive\Documents\GitHub\v2\mercatoria` (salinan v2), tapi DB-nya SHARED (`mercatoria` MySQL). Hati-hati: tinker di repo ini menulis DB yang sama, tapi storage/cache beda folder.
2. Gambar `data:` URI tampil di DB kalau ditulis langsung, tapi jalur resmi admin harus upload lewat tombol **Gambar/Media** (masuk `/storage/preorder/`, privasi terjaga).
3. **Handoff UI kecil**: item nav frontend "Pre-order Baru" masih menunjuk anchor `#merch-baru` — sebaiknya diarahkan ke URL `/preorder-baru` setelah builder diisi.

## 2026-11-28 — Editor halaman CMS diperbarui: Quill self-hosted + upload gambar + alt text

Permintaan pemilik: editor lama (Quill dari CDN) terasa tidak enak dipakai, dan halaman statis (tnc, kebijakan-privasi, faq, tentang-kami, cara-belanja) butuh editor teks yang bisa menyisipkan gambar seperlunya — semacam editor Pages di WordPress. Pola yang dipertahankan: `clean_html` (Purifier), draft/publish, preview, meta description.

- **CDN jsdelivr dihapus** — Quill 2 (npm, terkunci lockfile) di-bundle Vite, self-hosted; form pages tidak mati lagi kalau CDN lambat/blokir
- **On-demand** — `resources/js/app.js` hanya `import()` editor bila `#editor` ada di halaman; halaman admin lain tidak membawa bundle Quill (app entry 1,4 KB + chunk lazy ±90 KB)
- **Gambar bukan base64** — tombol gambar di-handle sendiri: pilih file → dialog alt text (prefill dari nama file, wajib diisi, pratinjau gambar) → upload ke `POST /office/pages/assets` (`PageAssetController`, penyimpanan `storage/app/private/pages/`, optimasi `ImageOptimizerService`, batas 6 MB selaras D6) → `<img src="/storage/pages/…">` disisipkan di posisi kursor
- **Whitelist** `/storage/pages/*` ditambahkan di `ProtectedImageController` agar gambar halaman tayang
- **Toolbar dirampingkan** 1 baris: H1–H3, bold/italic/underline, ordered/bullet list, blockquote, link, gambar, clear — sesuai konten "kebanyakan teks"

Verifikasi: `AdminPageAssetTest` 3/3 baru (upload sukses, tolak tipe kosong/svg, guest ditolak), full suite 1177/1178 (1 skip MySQL), phpstan 0 error; editor dicek visual: toolbar render, dialog alt prefill/validasi/upload, preview, sinkronisasi ke field konten.

## 2026-11-29 — Form produk: Kategori & Toko + Tag digabung ke Informasi Produk (perintah pemilik)

Komisi pemilik: "Informasi Produk harusnya ada isi 'Tag Produk' dan 'Kategori & Toko'" — pola sama dengan merge order-detail (29 Nov). Koreksi lanjutan pemilik: "nama 'Kategori dan Toko'/'Tag Produk' gak perlu ada, intinya gabung aja" — blok merged tampil flat tanpa subjudul.

| Area | Perubahan |
|---|---|
| `products/form` | Kartu "Kategori & Toko" (kategori/developer/store) & "Tag Produk" keluar dari sidebar kanan, masuk ke baris bawah kartu "Informasi Produk" (grid 2 kolom + divider, **flat tanpa subjudul**) — id/name field tak berubah (JS aman); kotak tag diberi placeholder "Belum ada tag" |
| Sidebar kanan | Kini: Terbitkan + Foto Utama saja (dinormalisasi) |

Verifikasi: dump form create 1440px; full suite 1186/1187 (1 skip MySQL).

## 2026-11-29 — Paritas seeder + hapus Mailable yatim

| Area | Perubahan | Alasan |
|---|---|---|
| `SettingsSeeder` | `late_penalty_max_days` 0 → **30** + deskripsi baru (paritas dengan default `SettingsController` dari entri 28 Nov) | aturan pemilik: 30 hari → Hangus Permanen otomatis; fresh DB dapat 30 langsung dari seeder |
| `app/Mail/OrderCreatedMail.php` | **DIHAPUS** (untracked, tak direferensikan siapa pun) | Mailable yatim sisa era migrasi — keputusan pemilik |

Catatan: DB yang sudah ada nilainya 0 tetap perlu diset 30 sekali di Pengaturan Sistem (atau `UPDATE settings SET value='30' WHERE key='late_penalty_max_days';`).

## 2026-11-28 — Pelunasan turunan otomatis + kartu denda jadi live (komisi pemilik "make it simple")

Komisi pemilik: "kenapa harus admin catat manual?" + keputusan denda: rate Rp 1.000/hari jalan dari hari pertama setelah lewat 7 hari CO, batas 30 hari → Hangus Permanen otomatis (barang dilelang, tidak bisa direfund), pembayaran denda diurus pemilik di marketplace (tanpa alur web).

Fakta investigasi: engine-nya ternyata sudah ada (PRD 51.1 `LatePenaltyService` + PRD 17.5 timer 7 hari CO → Hangus + cron 15 menit) — yang salah cuma UI + satu setting mati.

| Area | Perubahan |
|---|---|
| Settings | `late_penalty_max_days` default 0 → **30** (+ deskripsi baru) — Hangus Permanen otomatis kini aktif; `late_penalty_per_day` sudah 1.000/hari sesuai maunya pemilik |
| Kartu "Pelunasan & Denda" (rename dari "Catat Pelunasan & Denda") | **Pelunasan turunan**: baris "Pembayaran (Web)" + "Pelunasan · {platform} (di marketplace)" dihitung otomatis; tombol satu-klik "Tandai Pelunasan Diterima" (tanpa input nominal — `storeSettlement` menerima nominal kosong dan menghitung `total − verified`) |
| Denda status Hangus | Input nominal manual dihapus → tampil **"Denda berjalan: Rp X · Y hari × Rp 1.000"** live + tombol "Customer Ambil Kembali — Tebus via Denda" (nominal auto = `unlockViaPenalty(null)`) + Hangus Permanen |
| Denda status Menunggu Denda | Tampil nominal dibekukan + batas bayar; lewat batas → cron balik Hangus (hitungan jalan terus) |
| Catatan DB | Nilai setting tersimpan di DB lama (MySQL mati saat kerja) — set `late_penalty_max_days = 30` di Pengaturan Sistem sekali, atau akan kuupdate saat DB nyala |

Verifikasi: AdminPenalty/LatePenalty/PenaltyUpload/AdminOrder/Inject 49/49; full suite 1182/1183 (1 skip MySQL).

## 2026-11-28 — Bersihkan teks hint membludak di halaman inject order (perintah pemilik)

Pemilik menandai 4 teks "gak perlu" di halaman inject:

- "Pastikan user, status tujuan, dan item pesanan sudah benar..." (Aksi Order) — dihapus
- "Atribusi kunjungan terisi otomatis dari data visitor tracking customer." — dihapus
- "Pilih user dulu untuk melihat ringkasannya." (placeholder customer) — dihapus; JS `syncCustomerCard` dijaga (`empty` element tidak ada lagi, body tampil langsung saat user terpilih)
- "Refund Qty per baris dicatat otomatis ke modul Refund saat order disimpan." — dihapus; tombol Pengembalian Dana naik ke kanan baris

Verifikasi: InjectOrderTest + AdminOrderTest 35/35; full suite 1180/1181 (1 skip MySQL); build ok.

## 2026-11-28 — Kartu Informasi Customer & Atribusi digabung ke Detail Order (ala WooCommerce)

Komisi pemilik: "Informasi Customer dan Atribusi/Asal seharusnya gabung di Detail Order karena di WooCommerce itu ada yg digabung" — struktur kolom kiri–kanan order detail kini mengikuti pola WooCommerce (general box menampung info customer & atribusi; kanan tinggal aksi).

| Area | Perubahan |
|---|---|
| `orders/show` | Isi kartu "Informasi Customer" (email, jumlah pesanan, total belanja, CTA WA kontekstual PRD 18.2) & "Atribusi / Asal" pindah ke baris bawah kartu "Detail Order" (grid 2 kolom + divider); dua kartu sidebar dihapus |
| `orders/inject` | Merge identik (placeholder + `data-customer-*` dipindah utuh — selector JS `data-customer-*` global, JS tetap hidup); sidebar kini: Aksi Order, Bukti Pembayaran, Catat Pelunasan & Denda |
| `order-layout` | Grid baru `.ord-cols-2` (2 kolom, collapse di ≤900px) |
| Pola | Nomor urutan kartu kanan dinormalisasi (1 Aksi, 2 Bukti, 3 Pelunasan) di kedua halaman — test "urutan kartu inject & show identik" tetap jalan |

Verifikasi: dump render kedua halaman; AdminOrderTest + InjectOrderTest + OrderTest 44/44; full suite 1181/1182 (1 skip MySQL).

## 2026-11-28 — Catatan Admin per order dihapus total (perintah pemilik)

Pemilik: "intinya cuman butuh catatan dari pembeli aja" — nama "Catatan Pesanan / Catatan Admin" juga dinilai rancu. Lanjutan keputusan D8 (27 Nov): catatan admin privat yang tadinya dipertahankan kini dihapus juga (dicatat sebagai amandemen D8 di DEVIASI-PRD).

| Area | Perubahan |
|---|---|
| UI | Kartu "Catatan Pesanan → Catatan Admin" di `orders/show`; field di `orders/inject` (+ renumber komentar) |
| Backend | Route `office.orders.admin-note`, `OrderController::adminNote`, validasi & pemetaan di `InjectOrderController` |
| Model & DB | `orders.admin_note` keluar dari fillable/phpdoc + migrasi drop `2026_11_28_100000`; base migration dibersihkan |
| Log admin | Label "Catatan Admin" di peta `logs/admin` |

Yang tetap: **Catatan Pembeli** (`customer_note`) — form checkout "Catatan untuk Mercatoria", tampil readonly di Detail Order & inject.

## 2026-11-28 — Design system order-layout admin diselaraskan ke bahasa visual modern

Temuan pemilik: `/office/orders/MER-SMHM-0001` masih beda vibe dengan halaman admin lain — komponen `order-layout` punya design system sendiri ala WP postbox.

| Elemen | Sebelum (WP) | Sesudah (selaras admin) |
|---|---|---|
| Kartu | radius 3px, tanpa shadow | radius 12px + shadow `0 1px 2px rgba(38,34,47,.06)` |
| Input | min-height 30px, border `#757575`, radius 3px | 36px, border `#ddd`, radius 8px; fokus ink (bukan biru) |
| Tombol | 28px, radius 3px; danger outline merah penuh | 32px, radius 8px; danger outline `#F3C4C4` + hover `#FFF5F5` |
| Tabel | header ink, divider `#ddd`, padding 6px 8px | header muted `#757575`, divider `#F0F0F0`, padding 10px 12px |
| Mono | IBM Plex Mono | Roboto Mono (keluarga angka sitewide) |
| Label seksi | `#555` 11px/600 | `#757575` 11px/700 + letter-spacing `.06em` |
| Pill varian | radius 3px border abu | radius 9999px; aktif tint `#E8F0FE` (bukan `#EEF2FF` indigo) |
| Grid | gap 16px | gap 24px |

Berlaku untuk `orders/show` + `orders/inject` (pemakai komponen sama). Verifikasi: dump render kedua halaman 1440px selaras; InjectOrderTest 27/27.

## 2026-11-28 — Invoice "Official Receipt" desain baru (mockup pemilik) + kontrol template di admin

Komisi pemilik: "aku suka invoice yg begini" (mockup `mercatoria_invoice_receipt[_v2].html`) — buat desain itu di invoice, sekalian template bisa diatur di dashboard admin.

| Area | Perubahan | Alasan |
|---|---|---|
| `frontend/order/invoice` (dipakai admin & frontend, output Dompdf) | Redesain penuh: bar identitas 3 warna (royal/iris/sky), brand + kontak kiri, `INVOICE / RECEIPT` + stempel `LUNAS`/`DP DIBAYAR` (rotate −5°) kanan, kartu `Payment & Fulfillment` (metode/referensi/skema/platform), billed-to + badge state/tier (PRD 18.7), tabel item borderless + kolom varian, kartu total tint `#EEF1FB`, baris `Sudah Dibayar` + `Sisa Pelunasan` untuk order DP, badge `Partial Refund` (amber) bila ada refund partial selesai, footer + baris sosial | mockup pemilik; layout pakai tabel (dompdf tanpa grid/flex), gradient diganti 3-sel (dompdf tidak dukung linear-gradient), dompdf 3.1.2 dukung transform ✓ |
| Stempel status | Berbasis pembayaran terverifikasi: sum verified ≥ total → `LUNAS`; 0 < paid < total → `DP DIBAYAR` + baris sisa pelunasan; tanpa pembayaran → tanpa stempel | data-driven, bukan teks statis |
| Settings baru | `doc_social_ig/threads/x/fb` (handles, footer invoice) | pemilik atur template |
| Aksen dokumen | Opsi `#202585 Royal` ditambah di `ACCENTS`; fallback invoice `#141B22` → `#202585` (nilai tersimpan di DB tidak berubah otomatis — pilih Royal di admin untuk tampilan persis mockup) | warna brand mockup |
| Admin document-design | Section "Kanal Sosial" (4 field) + preview kanan direnov ke desain baru (bar trio, stempel, kartu totals tint, baris sosial) + JS sinkron sosial | kontrol template |
| Pengaman PRD | Tidak ada alamat jalan pembeli di invoice (tetap email + no HP) | aturan alamat |

Verifikasi: dump HTML (900px, sesuai mockup) + PDF Dompdf valid 1 halaman A4; test invoice/document-design 14/14; full suite 1173/1174 (1 skip MySQL).

## 2026-11-28 — Tanggungan UI ditutup auditor (atas perintah pemilik "tanggungan UI kerjain")

- **PHPStan 9 → 0**: anotasi generik relasi `ProductAttribute::values()` & `ProductAttributeValue::variants()`, `find()` → `firstWhere()` di ProductController (dapat koleksi generik penuh), arm `default => throw` di match aksi bulk. **`phpstan-baseline.neon` DIHAPUS** (0 error tinggal — baseline kosong tidak diizinkan). Gerbang `composer analyse` hijau penuh.
- **Pint**: 3 file pegangan agent UI lunas + 2 file lintasan (SettingsController, OrderStatusService — indentasi hasil edit lock kemarin).
- **B4 `<x-empty>`**: komponen baru (`message` + `action`/`actionUrl` + slot); dipakai di empty state keranjang, daftar pesanan, dan katalog game — CSS halaman tak berubah (class halaman tetap lewat attribute).
- **B2b–B2g/B5/B6 diverifikasi terserap**: semua CTA utama 6 halaman kini x-button; sisa tombol mentah = kontrol fungsional (stepper/thumbnail/lightbox/copy/confirm) yang memang bukan ranah komponen CTA; copy "Bayar Penuh"/"DP" dan format harga `Rp ` konsisten (helper + JS); nav aktif `aria-current` ada.
- **TimezoneTest**: invoice didesain ulang agent UI ("28 Nov 2026, 18:19 WIB") — test lama menuntut format lama; assertion diperbarui, intent WIB tetap.
- Backlog B–B6 di AUDIT ditandai DITUTUP. Full suite **1173 lulus, 0 gagal, 1 skipped**; detektor impeccable: 1 advisory (13px pre-existing).

## 2026-11-28 — HANDOFF UI untuk agent UI (dari auditor non-UI)

Tugas UI berikut dikumpulkan dari diskusi refund + audit; pegangan agent UI, auditor non-UI tidak menyentuh:

1. ~~**Harga coret ala WooCommerce**~~ **DITUTUP 28 Nov (dikerjakan auditor atas perintah pemilik; agent UI sibuk)** — admin + frontend order detail: baris item `refunded_qty > 0` menampilkan jumlah refund merah "(direfund)" + harga baris dicoret; qty kolom menampilkan `−N` coret. Regresi UI di `RefundPolicyTest` (asserts `direfund` + coret di admin & frontend).
2. ~~**Sisa pelunasan di order DP**~~ **DITUTUP 28 Nov (auditor)** — card biaya admin & ringkasan frontend menampilkan "Sudah Dibayar" + "Sisa Pelunasan" (formula `total − pembayaran terverifikasi − refund`) untuk scheme DP saja; FP tidak menampilkannya. Regresi di test yang sama.
3. **Bawaan sebelumnya (masih terbuka)**: 9 error PHPStan + Pint 3 file `Admin/ProductController.php` (+ regenerasi `phpstan-baseline.neon`, cara di entri burn-down), backlog B2b–B2g & B3–B6.
4. WIP absen harian milik agent UI sendiri (CheckIn*, CoinTransaction::typeLabel, ProfileController, routes, ExpireCoins/NotifyExpiringCoins) — WalletTest sudah dipuluskan sendiri.
5. Butir VPS-only (bukan pekerjaan siapa pun sekarang): `SESSION_SECURE_COOKIE=true` + kredensial GA4 — lihat entri "Checklist ops".

## 2026-11-28 — SEO: meta beranda diatur admin + sitemap lastmod/kategori/developer + robots diperluas + noindex auth

Audit SEO pra-deploy (permintaan pemilik: "kalo beneran ke VPS, terbaca dan rank bagus"). Fondasi PRD 8.8/29 sudah kuat (crawler verifikasi DNS, sitemap, robots, meta lengkap, JSON-LD); gap yang ditambal:

| Gap | Fix |
|---|---|
| A: deskripsi beranda cuma "MERCATORIA." | meta beranda jadi setting: `seo_home_title` & `seo_home_description` (Settings → SEO) dengan default copy jualan; admin bisa ubah sendiri |
| B: login/register/2FA bisa terindeks | `layouts/guest.blade.php` → `noindex, follow` + meta description |
| C: robots.txt belum menutup /search & auth | tambah Disallow `/search`, `/login`, `/register`, `/password`, `/2fa`, `/verify-email` + baris tambahan dari setting `seo_robots_extra` (textarea, tipe `text` baru di renderer generik; validasi format per baris) |
| D: sitemap bolong halaman indexable | sitemap kini memuat `/developer/{slug}` & `/{game}/kategori/{kategori}` — hanya yang memuat produk visible (halaman kosong tidak diindeks) |
| E+F: sitemap tanpa lastmod | semua entri membawa `<lastmod>` dari `updated_at`; route dinamis & `sitemap:generate` (Spatie `setLastModificationDate`) ikut |
| G: duplikat host www & http tanpa redirect | tutorial VPS: instruksi Force HTTPS + 1 baris `if ($host != ...) 301` untuk www → apex |

Verifikasi: SeoTest 12/12 (5 test baru: robots diperluas, setting robots_extra, meta beranda dari setting, kategori/developer masuk-sitemap, sitemap tanpa halaman kosong), regresi Settings/Schedule/Catalog/Auth 69/69, phpstan file teredit 0 error.

## 2026-11-28 — Harmonisasi tombol admin ke sistem dua ukuran

Audit varian inline menemukan ~37 tombol solid ink dengan 7 kombinasi padding/font berbeda. Diselaraskan ke dua ukuran sah:

- **Large (submit/CTA):** padding `10px 20px`, font 14px/600 — 24 tombol
- **Small (toolbar/modal/label):** padding `8px 16px`, font 13px/600 — 13 tombol
- Radius semua 8px (outlier 12px di CTA produk dibereskan)
- Yang dipertahankan: tab `10px 16px` (elemen tab, bukan tombol), pill `4px 10px` (chip), `6px 10px` (mini)

Verifikasi: render products/settings/vouchers 1440px normal; build ok; full suite 1173/1174 (1 skip MySQL) —InjectOrderTest dulu terlihat fail karena tree transisi sebelum `c3470a6` masuk, sekarang hijau termasuk saat dijalankan sendirian (27/27).

## 2026-11-28 — Audit struktur admin: outlier distandardkan + WP-era palette di components/admin tersapu

Lanjutan colorize admin: audit struktur per-halaman menemukan (a) outlier layout, (b) satu direktori yang lolos sweep sebelumnya: `resources/views/components/admin/` (order-layout, confirm-modal) yang memakai palet era WP admin klasik (`#1D2327`, `#8C8F94`, `#D63638`, `#2271B1`, `#F6F7F7`...).

| Area | Perubahan | Alasan |
|---|---|---|
| Layout | `orders/inject` & `orders/show`: wrapper padding 20→24, header margin 16→24, h1 20→24, subtitle 12.5→14px; `preorder/form` h1 Tailwind → inline 24px | pola standar 26 halaman lain: 24/24/24 |
| `components/admin/order-layout` | Palet WP → token (ink `#26222f`, muted `#757575`, border `#ddd`, bg `#F9FAFB`, danger `#9E2B25`, link `#0C6FA6`, radius 3→8px) | tombol Simpan/Tambah tadi masih indigo & WP-abu |
| `components/admin/confirm-modal` | idem + komentar diperbarui | idem |
| Keluarga semantik | Hijau mentah `#047857`/`#10B981`/`#065F46` dst → `#167A3D` + tint `#E8F5E9`/`#CDE8D4`; merah `#DC2626`/`#EF4444`/`#B91C1C` → `#9E2B25` + tint `#FFF5F5`/`#F3C4C4`; amber `#D97706`/`#B45309`/`#F59E0B` → `#92400E` + border `#F0DCC0` | keluarga semantik = frontend |
| Sisa straggler | `#1D4ED8`/`#9333EA`/`#FAF5FF`/`#FFF3CD`/`#FFE08A`/`#F2F2F2`/`#FCF0F1`/radius 3px → token | sweep straggler |

Palet `#FFFBEB` tetap (banner semantic amber muda, sama dengan frontend). Palet badge status config tetap (bersama frontend).

Verifikasi: render inject/orders-show/users/products 1440px normal; grep hex off-token = 0; full suite 1163/1164 (1 skip MySQL).

## 2026-11-28 — Colorize panel admin selaras dunia frontend (komisi pemilik: "mirip halaman user, modern simple clean minimalist")

Sweep token seluruh panel /office (36 view + layout). Palet badge status di `config/order_statuses` SENGAJA tidak diubah — dipakai bareng frontend & sudah lulus audit kontras ≥6,37:1.

| Token lama | Token baru | Skala |
|---|---|---|
| Ink navy `#141B22`, netral `#111827` | ink `#26222f` | ~210 |
| Rule beige `#D8D2C4`, border `#E5E7EB`/`#D1D5DB`/`#C3C4C7`/`gray-100` | border `#ddd` | ~550 |
| Indigo `#4F46E5` + hover `#4338CA` + remnant `#3730A3`/`#1A56A8`/`#2563EB` | ink `#26222f` / hover `#3F3A4A` / biru link `#0C6FA6` | ~155 |
| Muted `#6B7280`, `gray-500/600/700`, `#9CA3AF` (permukaan terang; sidebar gelap tetap) | `#757575` / `#555` | ~450 |
| Danger `#E53935` | `#9E2B25` | 5 |
| Success `#16A34A`/`#047857`-family tint `#ECFDF5`/`#F0FDF4` | `#167A3D` / `#E8F5E9` | ~30 |
| Hover ivory `#F2EFE8`/`bg-gray-*` | `#F9FAFB` | ~230 |
| Kelas Tailwind `text-gray-*`/`border-gray-*`/`bg-gray-*` | token arbitrary `#26222f`/`#757575`/`#555`/`#ddd`/`#F9FAFB` | ~70 |

**Font**: Schibsted Grotesk pensiun — admin kini Roboto (satu keluarga huruf seluruh situs, keputusan pemilik 28 Nov); mono angka admin → Roboto Mono (keluarga angka statistik frontend), di-scope di layout admin. Google Fonts link dibersihkan.

Dokumen: `DESIGN-ADMIN.md` diperbarui (token, tipografi, catatan palet badge bersama).

Verifikasi: build sukses; render dashboard admin 1440px normal; full suite 1163/1164 (1 skip MySQL).

## 2026-11-28 — Sweep regresi impeccable: render ulang seluruh halaman frontend

Inventarisasi ulang semua rute frontend vs catatan audit: semuanya sudah kepegang (satu-satunya parkir: halaman pre-order dinamis, nunggu sisi admin). Karena banyak perubahan global (navbar ink, base body, paginasi, product-card, invoice) landing SETELAH audit per-halaman masing-masing, 18 halaman dirender ulang (dump test) dan diukur overflow programatik di 360px.

| Area | Perubahan | Alasan |
|---|---|---|
| Katalog | Counter hasil `'&ndash;'` string di-escape `{{ }}` → tampil mentah "1&NDSH;1"; diganti karakter – literal (sama seperti search) | bug live ketemu sweep |
| Semua halaman | 18/18 OVF ok di 360px & produk di 1440px — nol overflow baru | verifikasi setelah gelombang token |

Verifikasi: CatalogFiltersTest 5/5; full suite 1163/1164 (1 skip MySQL).

## 2026-11-27 — Audit impeccable: kartu absen harian selaras token

Review UI fitur check-in (komisi pemilik): struktur kartu & modal sudah keluarga ac-* (ac-sec, ac-modal, ac-btn) — 4 warna off-token diperbaiki.

| Area | Perubahan | Alasan |
|---|---|---|
| `.ci-*` | Label slot `#777` & reward `#999` → `#757575` (muted token) | abu non-token |
| `.ci-*` | Hijau `#1A7A3C` (sudah absen/flash) → `#167A3D` (hijau sukses pp-modal) | hijau dobel |
| Bonus hari-7 | Gold `#D4A017` → keluarga sukses `#E8F5E9`/`#167A3D` (tint saat belum, filled saat tercapai) | gold = warna baru keenam di dashboard; preceden: progress tier #FFC107 → ink; halaman koin sendiri nol hex |
| B3 | Blok `<style>` `.ci-*` di `profile/show.blade.php` → `app.css` (seksi "Dashboard — absen harian") | hukum B3: CSS halaman di app.css |

Verifikasi: render dashboard — track & modal normal; CheckInTest 9/9 + regresi 20/20.

## 2026-11-27 — Fitur baru: absen harian (check-in koin)

User minta fitur absen harian: +1 koin per hari (login + klik tombol), beruntun 7 hari = bonus +3 (total minggu penuh 10 koin), cycle balik ke hari 1; bolong satu hari → streak reset ke 1 (ala Shopee). Keputusan hasil diskusi: reset tanggal WIB, modal pengingat muncul di dashboard sesuai login hanya jika belum absen (ditutup = tidak muncul lagi di sesi itu), tombol absen langsung di modal, 1 akun 1x/hari tanpa treatment khusus, expiry 1 tahun sama seperti koin lain.

| Komponen | Isi |
|---|---|
| `user_checkins` (migrasi baru) | `user_id` + `checkin_date` unique — penjaga idempotensi; race dobel-klik lewat `insertOrIgnore` |
| `CheckInService` | `status()` (streak/day_in_cycle untuk kartu) & `checkIn()` (DB::transaction, idempotent); streak dihitung dari rantai tanggal mundur, window 400 hari |
| Koin | via `CoinWalletService::credit()` — ledger, notif bell, GA4 `coin_earned` otomatis; 2 tipe baru `earned_checkin` (+1) & `earned_checkin_bonus` (+3) di hari ke-7 |
| Expired/pengingat | kedua tipe didaftarkan di `ExpireCoins` & `NotifyExpiringCoins` (ikut H-30/H-7/H-1) |
| UI dashboard | kartu "Absen Harian" (7 slot cycle + streak 🔥 + tombol) & modal post-login di `profile/show.blade.php`, style scoped `.ci-*` mengikuti token ac-*; riwayat di `/profile/koin` kini pakai label ramah (`typeLabel()`) |
| Route | `POST /checkin` → `checkin.store` (di luar EnforceCustomerState — semua state boleh absen); guest = redirect login |

Verifikasi: CheckInTest 9/9 (idempotent, bonus hari-7, hari-8 cycle, bolong reset, HTTP dobel-klik, guest ditolak), regresi koin 42/42, phpstan file baru/teredit 0 error.

## 2026-11-27 — Audit impeccable: halaman search + paginasi frontend/admin

Halaman search belum pernah diaudit penuh (cumu sweep warna); hasilnya masih zaman WP: tombol indigo, judul 32px, warna root/navy di base layer.

| Area | Perubahan | Alasan |
|---|---|---|
| Search (app.css) | Tombol CARI & TERAPKAN indigo `#4F46E5`/`#4338CA` → ink `#26222f`/`#3F3A4A`; root `.sr-wrap` `#3d3439`→`#26222f`; `.sr-count` `#6f6a72`→`#757575`; `.sr-title` 32px→28px/34 (hukum judul satu dunia); scrollbar koin `#d8d2c4`→`#ddd` | tombol utama & judul keluarga situs |
| Base layer app.css | `body` base `#f2efe8` + noise tekstur + `#141b22` → `#f7f7f7` flat + `#26222f`; `::selection` tetap sky | noise dead code (tidak pernah tampil — semua layout override bg); nilai dasar kini senada token |
| Paginasi | Rule global `nav[role=navigation]` DIRESTORE ke nilai asli admin (IBM Plex Mono, border `#d8d2c4`, ink `#141b22`) — regesi dari sweep ini dipulihkan; dunia admin tetap mono per hukum DESIGN.md | rule itu milik dunia admin; frontend tidak memakainya lagi |
| Paginasi frontend | `cgp-*` dipindah ke app.css (dari `_account-style`) — pager kotak 41px token-aligned; katalog & search kini pakai `links('vendor.pagination.catalog-pager')` (sebelumnya default Tailwind yang menyasar rule admin); notifikasi tetap aman | satu pager untuk semua halaman frontend |
| Pager | Halaman hasil search punya pager cgp yang sama dengan katalog | konsistensi navigasi |
| Ditemukan mati | `frontend/catalog/catalog-pager.blade.php` duplikat tak dirujuk (yang dipakai `vendor/pagination/`) — menunggu izin hapus pemilik | cleanup |

Verifikasi: render search 1440px & 360px — nol overflow, tombol ink, kartu token; full suite 1153/1154 (2 error `CatalogPageTest` = file peer `fakeHosts()`, bukan scope; 1 skip MySQL).

## 2026-11-27 — Komponen tanpa pemakai dihapus: x-card & x-alert

Keputusan pemilik: komponen yang tidak dipakai dihapus, bukan standby.

| Area | Perubahan | Alasan |
|---|---|---|
| Komponen | `x-card` & `x-alert` dihapus beserta 4 test-nya di `UiComponentsTest` (3 test sisanya: button, input, guard bug Blade) | nol pemakai di frontend; kartu & pesan halaman pakai kelas halaman yang token-aligned; kalau fitur baru butuh kartu/pesan, buat ulang dari pola halaman |
| Riwayat | Alert sempat diselaraskan ke token di B2 gel. 2 sebelum diputuskan dihapus | pemakai tetap nol |

## 2026-11-27 — Re-audit impeccable: straggler abu terakhir di seluruh frontend

Sumber audit: sweep hex langsung di kode (palet lama + tangga abu `#333/#888/#999/#aaa/#ccc/#e1e1e1`) — menutup straggler yang lolos sweep per-halaman sebelumnya. Pembanding baseline: keluarga `ac-*` (root `#26222f`, isi `#555`, muted `#757575`, border `#ddd`).

| Area | Perubahan | Alasan |
|---|---|---|
| Search (app.css) | `.sr-chip`/`.sr-sel` teks `#333`→`#555`; `.pp-lightbox-close` border `#ccc`→`#ddd` | terlewat sweep katalog |
| Navbar | ~25× `text-[#333]`→`text-[#26222f]`; `text-[#999]`→`text-[#757575]` (Menyusul/chevron); tombol Login border+teks `#333`→`#26222f` | `#333`/`#999` bukan token |
| Auth style | `.au` root & `.au-label` `#333`→`#26222f` (dashboard sudah override au-label ke ink); `.au-check` `#333`→`#555`; eye `#999` & note ikon `#888`→`#757575`; input/hr/ghost border `#e1e1e1`→`#ddd` | selaras ac-input `#ddd` |
| Page show | `.cm` root→`#26222f`; `.cm-prose`→`#555`; `.cm-hr` `#e1e1e1`→`#ddd` | idem |
| Footer | `text-[#888]`→`text-[#757575]` | muted token |
| Invoice | teks `#333`→`#555`, `#888`→`#757575`, border `#e1e1e1`/`#c3c4c7`→`#ddd`, bg badge `#f6f7f7`→`#fbfbfb` | dokumen ikut bahasa visual |
| Product card (pc-*) | root `#333`→`#555`; name `#000`→`#26222f`; game/dev/noimg `#888`/`#aaa`→`#757575`; border kartu/chip/dev `#e1e1e1`→`#ddd`; hover border `#000`→`#26222f`; was-price `rgba(0,0,0,.4)`→`#757575`; **flag tertukar**: is-presale `#0C6FA6`→`#0277BD`, is-new `#0277BD`→`#0C6FA6` | kini sama dengan pp-flag di halaman produk |
| Account | `.ac-badge` border/bg `#e1e1e1`/`#f7f6f7`→`#ddd`/`#fbfbfb` | token |
| Notification bell | border `#e1e1e1`→`#ddd`, teks `#333`→`#26222f` | token |

Verifikasi: grep sisa off-token di frontend/auth/layouts/components/two-factor + app.css = **0**; render live localhost:8111 (beranda + login) normal; full suite 1156/1157 (1 skip MySQL).

## 2026-11-27 — Backlog B2 gelombang 3: mode bare x-input + migrasi form profil

Lanjutan B2 (gel. 1 cart tombol, gel. 2 token + tombol 4 halaman). Analisis: input di checkout/pay/produk/katalog adalah widget bespoke (radio `ck-opt`, file input khusus, qty) dengan CSS/JS nempel di elemen — dipaksakan ke wrapper generik `x-input` = double border & rawan rusak, jadi **sengaja dibiarkan custom** (sudah token-aligned). Yang bentuk form murni: profil.

| Area | Perubahan | Alasan |
|---|---|---|
| `x-input` | Prop baru: `bare` (tanpa wrapper border/gap), `inputClass` (kelas halaman ke input), `errorClass` (kelas halaman ke error); kelas default input jadi variabel `$defaultInputClass` yang bisa ditimpa | komponen bisa dipakai halaman yang sudah punya bahasa visual sendiri tanpa mengubah tampilan |
| Profil edit | 6 field (nama, email, no HP, 3 kata sandi) → `<x-input bare inputClass="au-input" errorClass="au-err">`; label au-label & wrapper div halaman tetap | error handling terpusat di komponen; look identik |
| Sisa raw | birthdate & referral (tanpa name), alamat textarea, 3 field wilayah dinamis (dirender ulang via JS `outerHTML`) tetap raw | di luar bentuk komponen |

Verifikasi: dump render profil edit 1440px = identik; ProfileEditTest 8/8, UiComponentsTest 6/6; full suite 1154/1155 (1 skip MySQL).

## 2026-11-27 — Keputusan mono: harga frontend tetap Roboto (DESIGN.md diperbarui)

Keputusan pemilik: harga/angka di frontend memakai Roboto, bukan mono — hukum "angka = mono" dicabut untuk permukaan depan.

| Area | Perubahan | Alasan |
|---|---|---|
| DESIGN.md | Hukum "Pakai mono untuk setiap angka" diganti: angka frontend (harga, nomor order, tanggal, jumlah) memakai Roboto; mono frontend hanya input OTP & token `--font-mono`; aturan mono tetap berlaku di admin | mono di satu halaman = inkonsistensi; kenyataan implementasi = Roboto |
| DESIGN.md | Deskripsi IBM Plex Mono diperjelas (mono admin = angka/kode; mono frontend = OTP/teknis) | idem |

## 2026-11-27 — Backlog B2 gelombang 2: token Tailwind selaras + komponen dipakai di 4 halaman

Lanjutan B2 (gelombang 1 = cart). Fondasi: token Tailwind `ink`/`rule`/`paper` masih nilai zaman WP (`#141b22`, `#d8d2c4`, `#f2efe8`) dan dipakai body semua layout frontend — frontend hidup dengan dua nilai ink berbeda.

| Area | Perubahan | Alasan |
|---|---|---|
| `app.css` token | `--color-ink` `#141b22` → `#26222f`; `--color-rule` `#d8d2c4` → `#ddd`; `--color-paper` → `#f7f7f7` (tidak dipakai view) | satu nilai ink/rule untuk seluruh frontend; efek: titik timeline order & border notice/scroll-up ikut token sistem |
| Komponen | `x-button` radius 6→8px; `x-input` & `x-card` & `x-alert` radius → 0 (kartu frontend kotak per hukum desain); `x-alert` 4 varian Tailwind palette luar → permukaan semantik situs (error `#fff5f5`/`#9E2B25`, warning `#FFF3E0`/`#725426`, success `#E8F5E9`/`#167A3D`, info putih/rule) | komponen kini satu dunia dengan frontend |
| Migrasi tombol | checkout `ck-go`, pay `pay-submit`, produk `pp-add`, katalog `au-btn is-sm` (Terapkan) → `<x-button class="...">`; cart sudah gel. 1 | CSS halaman (unlayered) menang atas utility komponen → tampilan identik |
| Test | `UiComponentsTest` diperbarui ke kelas baru (radius, varian alert) | assert kelas lama |

Verifikasi: dump render checkout/cart/wallet 1440px = identik; checkout & katalog tetap hidup; full suite 1154/1155 (1 skip MySQL). CTA berupa link (orders `ol-pay`/`od-cta`) tetap `<a>` — x-button merender `<button>`; migrasi input (`x-input`) menyusul bila diminta.

## 2026-11-27 — Audit visual order list, order detail, wallet/voucher

Sweep satelit terakhir alur belanja, render penuh via dump (1440px).

| Area | Perubahan | Alasan |
|---|---|---|
| Order list | `.ol-pay` indigo `#4F46E5`/`#4338CA` → ink `#26222f`/`#3F3A4A`, radius 6→8px; teks `#3d3439`→`#555`, `#6f6a72`→`#757575` | tombol utama & teks keluarga situs |
| Order detail | `.od-cta` sama → ink; sisa warna sama | idem |
| Wallet/voucher | nol perubahan — sudah pure sistem `ac-*` | diverifikasi render |

Verifikasi: sisa indigo/off-token nol; 16/17 test pass (1 skip MySQL-only). File dump/test temp dihapus.

## 2026-11-27 — Audit visual halaman pay — inline style off-token dirombak

Audit dengan render penuh (dump via alur checkout nyata → `/orders/{no}/pay`) di 1440px & 360px. Temuan & fix:

| Area | Perubahan | Alasan |
|---|---|---|
| Tombol unggah bukti | `background:#111` inline → ink `#26222f`, radius 8px; loading `#555` → `#3f3a4a` | satu-satunya tombol utama di frontend yang bukan ink |
| Kartu metode bayar | inline `#f4f9ff`/`#d0d0d0` → kelas `.is-method` (white + `#ddd`) | warna biru pucat off-token |
| Teks & label file | `#333` → `#555`; label dashed & file-name pindah ke CSS (radius 8px) | selaras cart/checkout |
| Judul | `.pay-title` 24px/600 → 28px/500 | satu skala judul semua halaman |
| Kartu | border `#eee` → `#ddd`; bg `#fafafa` → `#fbfbfb` | token kartu |

Verifikasi: render 1440/360 nol overflow; 19 test payment terkait pass.

## 2026-11-27 — Polish UI form admin produk (impeccable)

Audit halaman `/office/products/create` (login admin via browser) di 800px; fix tanpa mengubah struktur/desain:

| Area | Perubahan | Alasan |
|---|---|---|
| Helper text | 7 teks bantu `#9CA3AF` (kontras 2,5:1) → `#6B7280` (4,8:1) | bacaan sehari-hari admin, gagal WCAG 4.5:1 |
| Placeholder | opacity default 0.5 → 0.65 via `#pf-page ::placeholder` | placeholder ~3,3:1 → ≥4,5:1 |
| Terminologi | copy "tabel Variasi"/"semua variasinya" → "tab Varian"/"semua variannya" | tab-nya bernama Varian; label tombol "Buat Variasi Otomatis" tetap (dipakai test) |
| Helper diskon | 2 teks bantu diskon dihapus: "Produk variable: isi nominal di tab Varian…" & "Berlaku untuk produk ini dan semua variannya" | dianggap tak penting oleh pemilik |
| Hover | tab non-aktif hover → ink; tombol submit hover dim (`brightness 0.94`); ikon × nilai atribut hover merah bata | inline style tak bisa mengekspresikan `:hover`, semua tombol sebelumnya mati feedback |
| Fokus keyboard | `button:focus-visible` outline indigo `#4F46E5`; file input `display:none` → sr-only dengan ring di label (`label:has(...)`) | file input tak fokusable keyboard sebelumnya |

Semua state baru di satu blok `<style>` ber-prefix `#pf-page`. Verifikasi: helper text nol `#9CA3AF`; ring fokus terukur; test terkait 30/30 pass.

## 2026-11-27 — Audit visual penuh checkout (impeccable) — verdict: SAMA

Audit dengan render penuh halaman checkout (dump via sesi test + CSS build di-inline, karena halaman dijaga auth) di 1440px & 360px. Hasil: struktur kartu section = keluarga `ac-sec`; judul 28px pola `ac-title`; opsi radio kartu dengan border ink; panel ringkasan hierarki benar; CTA ink besar; mobile 360 satu kolom nol overflow; warna/font nol off-token. **Tidak ada kode yang berubah** — checkout resmi satu bahasa desain dengan beranda/auth/dashboard/produk/katalog/cart. Dua observasi tanpa tindakan: "Biaya CO Marketplace Rp 1" pada FP adalah placeholder yang dihitung ulang JS live; preview tanpa JS membuat dropdown Metode Bayar tampak kosong (di browser asli normal). File test dump sementara sudah dihapus.

## 2026-11-27 — Batas upload gambar produk kembali ke D6 (6 MB / 10 MB) — keputusan pemilik

- Owner minta batas foto di form produk disesuaikan dengan D6; keputusan 1/2 MB (PRD 13.6) dari gelombang audit pagi ini dicabut.
- `ProductFormRequest`: `image` & `variants.*.image` `max:1024` → **`max:6144`** (6 MB); `description_image` `max:2048` → **`max:10240`** (10 MB). `VariantFormRequest`: `max:6144`.
- `admin/products/form.blade.php`: label upload + guard client-side (`MAX_BYTES_DEFAULT` 6 MB, `MAX_BYTES_DESC` 10 MB) mengikuti D6; label helper cukup “JPG, PNG, atau WebP · maks 6/10 MB” (gaya sama dgn uploader admin lain — rujukan PRD/D6 cukup di komentar kode & DEVIASI-PRD, bukan di UI), error client-side kasih saran pulih (“Perkecil dulu…”).
- `UploadError`: teks batas server "maks 2 MB" → "maks 10 MB". `doc/Tutorial VPS Mercatoria.html`: alasan `upload_max_filesize 10M` kini merujuk D6. `DEVIASI-PRD.md` baris D6 kembali aktif dengan histori re-aktivasi.
- `ProductImageUploadTest`: kasus batas ditulis ulang ke D6 (terima 6 MB/10 MB, tolak 6145 KB/10241 KB). Verifikasi: test suka gambar pass.

## 2026-11-27 — GA4: taksonomi event PRD §38 di-wire end-to-end

## 2026-11-28 — Aturan refund final (diskusi pemilik): proporsional-diskon, DP vs FP

Diskusi panjang dengan pemilik, dipatenkan dari **kasus nyata WooCommerce #321** milik pemilik (refund item 219.536 dari harga list 255.000 — refund = harga setelah share diskon; koin/kupon hangus pada partial; status global tetap "Sedang diproses"; item dicoret):

1. **Nilai refund per item = harga bersih × qty − share diskon level-order PROPORSIONAL** (koin+voucher satu kuali; pemilik pilih proporsional, bukan rata per item — "Shopee/Lazada/Tokopedia juga begitu").
2. **FP**: uang keluar sebesar nilai refund. Partial → koin/voucher share **hangus**, status **tetap**. Full → koin kembali sebagai koin (lot terdekat) + voucher **kembali aktif**, status → Dana Dikembalikan.
3. **DP**: nilai refund = **harga penuh tanpa share** ("jangan refund koin sama voc, agak repot" — pemilik). Refund **dikredit ke sisa pelunasan** (`sisa = total − refund − dibayar`): sisa > 0 → uang TIDAK keluar, order lanjut; sisa < 0 → kelebihan kembali sebagai uang + status Dana Dikembalikan.
4. **Fee QRIS tidak direfund**; **tanpa cap** ("tidak ada batasan, itu uang mereka") — `assertWithinPaidCap` dari kemarin dihapus.
5. **Total order BEKU** — refund tercatat di tabel `refunds` + `refunded_qty` per item; `subtotal/total/tagihan_web` tidak lagi dimutasi (sebelumnya ikut mengecil).
- Implementasi: `RefundService::refundItems()` ditulis ulang (cabang DP/FP, share proporsional berbasis subtotal asli, `$cash` vs `$refundValue`, note refund "dikredit ke sisa pelunasan").
- Regresi: `RefundPolicyTest` BARU — 6 skenario angka persis dari diskusi (E-1 s/d E-4b + tanpa-cap); `RefundTest` & `InjectOrderTest` disesuaikan (total beku). Full suite **1173 lulus, 0 gagal, 1 skipped**; PHPStan 0 error baru.
- **Handoff UI (agent UI)**: harga coret ala WC di list/detail order utk item `refunded_qty > 0` (ref. WC #321); tampilan "sisa pelunasan" DP = `total − pembayaran terverifikasi − refund`.

## 2026-11-27 — Re-audit ronde 6: Inject/User/Voucher/Game dicek; 1 pertanyaan ke pemilik

- Zona bersih: **InjectOrderController** (status item bebas → lowestOf; tanggal historis via timestamps-off; koin di-debit nyata dengan lock; voucher atomic; AdminLog wajib; refund "kelebihan bayar" historis sengaja bypass cap — desain inject), **UserController::destroy** (tolak hapus akun dengan riwayat order; tolak super_admin/self), **VoucherController** (issue tanpa kuota — skema voucher pribadi, tidak ada kolom kuota), **GameController** (hapus game cascade ke produk, tapi order_items FK `nullOnDelete` + snapshot terpisah → riwayat order selamat, PRD 18 utuh), **OrderStatusController/FormRequest** (whitelist dinamis dari `OrderStatus::cases()` — status baru otomatis).
- **Pertanyaan terbuka ke pemilik (tidak diubah tanpa persetujuan)**: `refundItems()` (refund per qty) menghitung nominal dari harga snapshot item — pada order DP, total refund per item bisa melebihi yang benar-benar dibayar (DP 50%). WooCommerce mengizinkan refund melebihi paid (saldo negatif). Perlu keputusan: (a) biarkan seperti sekarang (ala WC), atau (b) cap refund per item ke sisa pembayaran terverifikasi. Jangan diubah sebelum diputuskan.

## 2026-11-27 — Re-audit ronde 5: cap refundable jadi atomic di RefundService

- **RefundService** — 3 titik cap refundable sebelumnya hanya divalidasi di controller (read-then-check, tanpa lock) atau **tidak dicek sama sekali saat diproses**: (1) `request()` (refund full/partial/customer request) — kini dalam transaksi + `assertWithinPaidCap` (lock row order → hitung paid verified − sudah refunded → tolak bila melebihi); (2) `directRefund()` — cap yang sama sebelum Refund::create; (3) `complete()` — cek ulang cap saat REQUESTED → COMPLETED (dirinya dikecualikan dari perhitungan). Dua refund serentak kini terserialisasi; total refund tidak bisa melebihi pembayaran terverifikasi.
- Order tanpa pembayaran terverifikasi (refund kloter Split Box sebelum bukti diverifikasi) **dikecualikan dari cap** — tidak ada uang yang bisa berlebih, alur tutup kloter tetap jalan.
- Verifikasi: RefundOrderStatusTest + RefundTest + SplitBoxBatchTest 21/21; PHPStan 0 error baru; full suite **1162 lulus, 0 gagal, 1 skipped**.
- Zona bersih ronde ini: CrawlerVerifier (reverse+forward DNS + cache host, negatif 5 menit), PublicSlugController (urutan Page → PreorderPage → coming-soon → game), OrderPaymentController (guard pending refund; verify saat order sudah gagal tetap mencatat dana; email tidak dobel), RefundController (semua jalur mengecap cap yang kini atomic).

## 2026-11-27 — Re-audit ronde 4: SplitBox/Share/Shipping/Cron dicek; 1 fix bell spam

- **`splitbox:check-batches` (bell spam)**: notifikasi "kloter lewat closes_at" dibuat ulang **tiap 30 menit** (48x/hari per kloter) sampai admin bertindak — kini dedup **1x/hari** (pola sama dengan `maybeAutoOpenBatch`). Regresi SplitBox* hijau; full suite **1163 lulus, 0 gagal, 1 skipped**.
- Verifikasi bersih di ronde ini: **SplitBoxService** penuh (FIFO lintas kloter + deterministik orderBy id, release lewat tabel jembatan, closeBatchAndRefund membuat refund REQUESTED — aman untuk order yang pembayarannya masih pending; auto-open dedup 1x/hari), **ShareReferralService** (lock + unique index backstop, share-sendiri tidak dapat koin, non-ID tanpa koin), **ShippingCalculatorService** (D1: profit + ceiling 5000 dibulatkan sekali; D5: fee QRIS dihitung dari nominal yang benar-benar dibayar; free ongkir lokal jika harga ≥ min belanja), **SplitBoxPicker Livewire** (bundle_group_id = UUID → bebas tabrakan; TOCTOU availability ditolong validasi ulang ber-lock di checkout), **ExpireCoins** (idempoten via note lot:{id}, cek dalam lock), **middleware crawler/blacklist** (UA spoof ditangani verifikasi DNS), **SnapshotImageService** (gagal copy = order batal, PRD 32).
- PHPStan: tetap 9 (semua di Admin/ProductController, pegangan agent UI).

## 2026-11-27 — Re-audit ronde 3: lock idempotensi tier (total_belanja)

- **UserTierService::countOrder / restoreForPaidPenalty**: cek `tier_counted_at` berjalan di model in-memory **tanpa lock** — dua transisi status serentak pada order yang sama bisa dobel-hitung `total_belanja` (total belanja/tier korup). Kini cek berjalan setelah `lockForUpdate` row order dalam transaksi; yang kedua melihat `tier_counted_at` sudah terisi dan berhenti.
- Verifikasi: `TierServiceTest` + `TierProgressTest` + `AdminPenaltyTest` + `RefundOrderStatusTest` hijau; PHPStan 0 error baru; full suite **1163 lulus, 0 gagal, 1 skipped**.
- Juga diverifikasi aman di ronde ini: CheckoutService (stok boolean, whitelist metode bayar, atomic voucher, kart item ter-lock), LatePenaltyService (denda beku + deadline), ExpireUnpaidOrders/Penalties (loop per order, exception dilewati), inject (status bebas, validasi item), route office (auth+admin).

## 2026-11-27 — Re-audit lanjutan: lock idempotensi koin + WalletTest tuntas

- **WalletTest**: agent UI memperbarui assertion (label ramah) sendiri — test kini hijau. Temuan di atas tutup.
- **Hardening non-UI baru**: 3 guard koin di `OrderStatusService` (`creditRefereeFirstPayment`, `creditReferrerFirstOrder`, `creditOrderCompletion`) tadinya cek `exists()/count()` lalu credit **tanpa lock** — dua order referee selesai bersamaan bisa dobel-kredit 3.000/1.000/1%. Kini cek berjalan **setelah row lock user** (`lockForUpdate`) di dalam transaksi: serentak terserialisasi, yang kedua berhenti. Regresi `CoinEarnTest` + `OrderStatusTest` + `CoinExpiryTest` + `ShareCoinTest` 25/25; PHPStan 0 error baru; `tests/Feature` 1152/1153 (1 skipped MySQL-only).
- Voucher usage terverifikasi aman-nya sendiri (`update where status=active`, 0 baris = ditolak); RefundService sudah ber-lock di proses refund; route `office/*` terlindungi `auth+admin`.

## 2026-11-27 — Re-audit auditor: temuan untuk agent UI (WalletTest merah karena WIP absen harian)

- ~~**WalletTest gagal di working tree**~~ **TUNTAS — agent UI memperbarui assertion sendiri** (`assertSee('Koin dari Pesanan')`; string mentah `earned_order` tidak lagi muncul karena kolom "Sumber" memakai label ramah).: WIP absen harian agent UI mengubah kolom "Sumber" riwayat koin ke label ramah (`CoinTransaction::typeLabel()` + `coins.blade.php`), sehingga string mentah `earned_order` tidak lagi muncul di halaman. **Test baseline ini WAJIB diperbarui oleh agent UI** — ganti assertion ke `assertSee('Koin dari Pesanan')` (di baris 25 dan cek juga test lain di file yang sama). Auditor tidak menyentuh file WIP milik agent UI.
- Sisanya suite hijau: 1162 lulus, 0 gagal (di luar temuan di atas), 1 skipped (MySQL-only).

### Tindak lanjut agent UI

- **WalletTest diperbarui**: `assertSee('earned_order')` → `assertSee('Koin dari Pesanan')` (label ramah via `CoinTransaction::typeLabel()`, temuan auditor ditindaklanjuti). WalletTest + WalletVoucherTest 5/5; full suite **1162/1163** hijau (1 skip MySQL).

## 2026-11-27 — Re-audit: 4 titik status `sedang_dikirim` yang tertinggal di view

- **Kritis**: dropdown "Ubah Status" di detail order admin tidak punya opsi `Sedang Dikirim` → admin tidak bisa memindahkan order dari Sedang Dikemas ke Sedang Dikirim (alur D9 buntu dari sisi admin). Diperbaiki (`admin/orders/show.blade.php` `$statusList`).
- Kosmetik 3 titik: palet warna badge status di `admin/orders/index.blade.php`, `show.blade.php`, komponen `x-order-status-badge` (frontend), dan daftar warna chart dashboard — `sedang_dikirim` kini indigo `#E0E7FF/#3730A3` sesuai `config/order_statuses.php`, bukan fallback abu.
- Verifikasi: inject bebas status (form pakai `OrderStatus::cases()` dinamis — otomatis ikut); laporan/pendapatan memakai `whereNotIn` (ikut benar); PHPStan tetap 9 (baseline, milik agent UI); `OrderStatusTest` + `AdminOrderDetailAdoptionTest` + `AdminUiFixTest` 23/23; `view:cache` lulus.

## 2026-11-27 — Checklist ops dipenuhi di server lokal (belum VPS)

- **Cron lokal aktif**: Task Scheduler "Mercatoria Schedule" → `scripts/local-schedule.bat` (`php artisan schedule:run`) tiap menit; 19 command terverifikasi, log `storage/logs/schedule-run.log`.
- **Settings**: `ensureDefaultSettings` dijalankan — 113 key lengkap; key sisa `note_to_customer_max_chars` (dead data D8) dihapus dari DB lokal; `ga4_measurement_id`/`ga4_api_secret` ada (kosong, menunggu kredensial).
- **Konkurensi**: `SplitBoxFifoSchemaTest` + `OrderNumberTest` 12/12 hijau di MySQL test (protokol manual 20x tetap berlaku sekali saat pindah VPS).
- **Secure cookie**: `.env` lokal eksplisit `false` (HTTP lokal) — item VPS tetap terbuka sampai pindah VPS + HTTPS; peta status checklist ditulis di `doc/OPS-DEPLOY.md` § "Server lokal".

> **CATATAN UNTUK AGENT LAIN — dua butir ini TIDAK BISA dikerjakan di server lokal, baru bisa dilakukan setelah pindah ke VPS:**
> 1. **`SESSION_SECURE_COOKIE=true`** — lokal masih HTTP; mengaktifkan secure cookie di HTTP membuat browser menolak cookie sesi (login rusak). Aktifkan hanya setelah VPS + HTTPS terpasang, di `.env` VPS.
> 2. **Isi `ga4_measurement_id` + `ga4_api_secret` di settings produksi** — menunggu kredensial GA4 milik pemilik; dan nilainya baru relevan diterapkan di environment produksi (VPS). Jangan diisi di lokal.
>
> Butir lain dari checklist ops sudah dipenuhi di lokal (cron, verifikasi settings, uji konkurensi MySQL — lihat di atas dan `doc/OPS-DEPLOY.md` § "Server lokal").

## 2026-11-27 — Race condition upload bukti bayar ditutup (catatan production #5)

- `PaymentProofService::upload()`: pemeriksaan "sudah ada bukti" kini berjalan **setelah row lock order** di dalam transaksi — dua upload true-concurrent terserialisasi, yang kedua tertolak. Sebelumnya read-then-write tanpa lock bisa membuat dua Payment PENDING sekaligus.
- Regresi `OrderTimelineTest` + `PaymentProofCleanupTest` hijau; suite 1153 lulus, 0 gagal, 1 skipped.
- Baris status tabel AUDIT "SplitBoxService orderBy" dirapikan (DITUTUP 26 Nov, sebelumnya masih tertulis BACKLOG).

## 2026-11-27 — 1 skipped di suite: identitas & cara menjalankannya

- Test yang skip otomatis: `OrderNumberTest — counter memakai row lock (MySQL)` (warisan batch nomor order, `edfa2de`). Skip **by design**: `lockForUpdate` no-op di SQLite, jadi tidak bisa dibuktikan di default suite (:memory:).
- Kini **terverifikasi hijau di MySQL**: database test terpisah `mercatoria_test` dibuat (BUKAN dev), test 5/5 lulus — row lock counter nomor order benar.
- Perintah jalan (terdokumentasi di dalam file test): `DB_CONNECTION=mysql DB_DATABASE=mercatoria_test php vendor/bin/pest tests/Feature/OrderNumberTest.php` — **jangan** arahkan suite ke DB dev karena `RefreshDatabase` menjalankan `migrate:fresh` (drop semua tabel).
- Suite default tetap 1156 lulus, 0 gagal, 1 skipped (test MySQL-only).

## 2026-11-27 — K1 tuntas + status baru "Sedang Dikirim" (deviasi D9)

- **K1 (keputusan pemilik):** `Menunggu Pelunasan & Pengambilan → Selesai` kini transisi sah (langsung, tanpa lewat Sedang Dikemas). Regresi +1.
- **Status `sedang_dikirim` (17 status):** enum case + transisi `Sedang Dikemas → Sedang Dikirim → Selesai`. **Revisi pemilik (27 Nov sore):** `Sedang Dikemas` tidak boleh langsung `Selesai` — wajib lewat `Sedang Dikirim`; order inject admin bebas status apa pun (tidak lewat state machine). Label & warna di `config/order_statuses.php` (satu sumber); badge ringkas daftar order ("Dikirim"); WA kontekstual "Barang Sudah Dikirim"; PRD 50 tier counting mengikut state ini. Regresi +2; `OrderStatusMapTest` 16 → 17 status.
- Deviasi tercatat **D9** di `doc/DEVIASI-PRD.md`; errata PRD diperbarui (K1 + D9).
- Full suite: 1156 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Sinkronisasi PRD v4.18 dengan DEVIASI-PRD (rekomendasi audit #2)

- **Errata box merah** disisipkan di awal `doc/PRD Mercatoria v4.18.html`: daftar A1–A4, D1–D8, koin share (audit #14), dan status K1 (masih menunggu keputusan) — peringatan "jangan menyelaraskan kode ke PRD pada butir-butir ini".
- **Koreksi inline 14 titik** dengan penanda deviasi: retensi bell 90 → 30 hari (6 titik, D7), upload gambar 1/2 MB → 6/10 MB (3 titik, D6), Fee QRIS + pembulatan rupiah penuh (4 titik, D5), catatan satuan RMB pada rumus harga (D1). Meta header menautkan errata.
- Butir yang belum diputuskan (K1: `Selesai` wajib lewat `Sedang Dikemas`?) sengaja tidak diubah di PRD.
- Regresi: suite tetap 1153 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Tugas UI untuk agent UI (handoff non-UI selesai)

**Sisanya yang berbau UI — silakan dikerjakan agent UI.** Ringkasannya:

1. **Style lint Pint (3 file):** `Admin/ProductController.php`, `ProductFormRequest.php`, `VariantFormRequest.php` — jalankan `vendor/bin/pint <file>` setelah selesai edit; jangan sampai terbawa jadi debt baru.
2. **PHPStan 9 error** di `Admin/ProductController.php` (baris 473, 480, 488, 490, 505, 735, 737×2, 896) — terbekukan di `phpstan-baseline.neon`; **setelah beres, regenerasi baseline** (`phpstan analyse --generate-baseline` — target: file itu bebas error sehingga baseline boleh dihapus). Gerbang: `composer analyse`.
3. **Kesepakatan format Blade (backlog teknis #2):** jangan pernah menulis teks/dokumen langsung setelah `</x-slot>` dalam satu baris — guard `UiComponentsTest` akan merah. Pola aman: newline setelah tag penutup slot; komponen card tetap pakai atribut `header`/`footer`.
4. **Backlog UI B2b–B2g, B3–B6** tetap seperti tercatat di `doc/AUDIT-PRD-vs-KODE.md` § "Backlog UI" (checkout/pay/orders/product/catalog ke x-button/x-card; style inline pindah app.css; dsb.).
5. **WIP yang kini ada di working tree** (CartController, CheckoutController, ProductVariant::attributeLabel, komponen alert/button/card/input, `DESIGN.md`, `UiComponentsTest`) — lanjutkan dan commit terpisah per halaman, sebagaimana pola komit agent UI sebelumnya.

---

## 2026-11-27 — Burn-down PHPStan level 5: 225 → 9 error (sisanya ProductController agent UI)

- **Anotasi generik relasi** ditaburkan ke seluruh model terdampak (Customer, Cart, UserVoucher, Voucher, User, Game, Store, SplitBox trio, ProductVariant, ProductAttributeValue, Product, Coin, CoinTransaction, OrderItem, OrderItemSplitAllocation, Spammer, MerchCategory) — akar utama: relasi tanpa `@return BelongsTo<X, $this>` membuat Larastan meninferensi `Model` generik.
- **`@property` per model digenerate dari skema MySQL dev** (`storage/app/dump-schema.php` → `gen-properties.py`) + koreksi cast (`is_active` bool, `old_value`/`new_value` array di AdminLog, `keywords` array di MerchCategory); alias runtime: `Cart::$final_price`, `Order::$paid_amount` (@property-read).
- **`treatPhpDocTypesAsCertain: false`** di `phpstan.neon` — guard runtime (`?->`, `!== null`) tetap sah padahal PHPDoc menyatakan non-null.
- Temuan nyata dari PHPStan: **`SettingsController::marketing()`/`updateMarketing()` adalah dead code tanpa route**, dan view `admin.marketing.index` **tidak ada** (bila route-nya dihidupkan → 500). Ketiganya dihapus. `saveSetting()` unused ikut dihapus.
- Perbaikan bertahap: relasi SplitBox (OrderItem::splitBoxSlot, OrderItemSplitAllocation::batchSlot), docblock `@return list<array{0: SplitBoxBatchSlot, 1: int}>` untuk `allocateFifo`, `Builder<Product>` untuk CatalogFilterService/SplitBoxService, guard `method_exists(toMail)` di LogSentNotification, `@param User` VerifyEmailNotification, dst.
- **Pint dibersihkan penuh** di semua file `app/` KECUALI 3 file yang sedang dipegang agent UI (`Admin/ProductController`, `ProductFormRequest`, `VariantFormRequest`) — utang gaya pre-existing di 43 file lunas.
- Sisa **9 error PHPStan, semuanya di `Admin/ProductController.php`** (di-pegang agent UI) — dibekukan di baseline; dibakar begitu file itu lepas.
- `composer analyse` kini hijau (Pint + PHPStan) terhadap scope saat ini. Full suite: 1154 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Measurement Protocol GA4 untuk event cron (backlog AUDIT #23)

- Service baru `app/Services/Seo/Ga4MeasurementProtocolService.php`: POST ke `google-analytics.com/mp/collect` (MP v2), `client_id` deterministik `cron.md5(cron|{user_id})`, fire-and-forget (timeout 3 dtk, gagal jaringan = Log::warning, command cron tidak pernah gagal).
- `Ga4EventService::track()` kini menerima `?User $user`: konteks console meneruskan ke MP; konteks web tetap queue `<x-ga4>` (tidak ada dobel-kirim). Panggilan yang meneruskan user: `UserNotificationService::notify` (bell semua tipe — mencakup coin/voucher expiry, cart reminder, hangus, birthday, crush, state warning) dan `role_upgraded_to_customer` (crush naik tier).
- Allowlist `CRON_EVENTS` mencegah event web dikirim server-side: `user_notification_received`, `role_upgraded_to_customer`, `coin_expired`, `voucher_expired`, `cart_reminder_sent`, `order_hangus`, `birthday_reward_received`, `crush_auto_deleted`, `state_warning_h7_sent`.
- Setting baru `ga4_api_secret` (group seo) — seeder + ensureDefaultSettings; aktif hanya bila `ga4_measurement_id` DAN `ga4_api_secret` terisi. Halaman settings merender otomatis di tab SEO.
- Regresi `Ga4MeasurementProtocolTest` (4). Full suite: 1153 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Backlog non-UI: setClosesAt ter-mount, Pint helpers, gerbang PHPStan

- **`SplitBoxManager` kini di-mount** di `admin/products/form.blade.php` (produk split box saja): admin dapat buka kloter, simpan qty/box, ubah/hapus `closes_at`, tutup & refund — sebelumnya komponen ada tapi tidak pernah dirender (sisa backlog teknis #5). Regresi: `SplitBoxBatchTest` +2 (setClosesAt extend/clear + assert mount di halaman edit).
- **Pint `helpers.php`** bersih (`\Throwable` → `Throwable` via fixer FQ types) — utang gaya backlog ditutup.
- **Gerbang PHPStan level 5 operasional**: `phpstan.neon` (eksklusi ProductController dihapus — analisis full `app/`), baseline `phpstan-baseline.neon` (225 error eksisting dibekukan), `composer analyse` = Pint --test + PHPStan 1G. Error BARU sekarang merah; burn-down baseline jadi kerja berjalan, bukan gerbang.
- Full suite: 1148 lulus, 0 gagal, 1 skipped.
- Fix korban squash migrasi: `OrderStatusEmailTest` tidak lagi `require` file migrasi `2026_11_21_171500` yang sudah tergabung ke `EmailTemplateSeeder` — perilaku `{{link}}` kini diverifikasi dari data seeder.

## 2026-11-27 — Hapus alur Note to Customer (PRD 44) — keputusan pemilik

- Seluruh alur Note to Customer dibongkar: route `office.orders.note-to-customer`, `Admin/OrderController::noteToCustomer`, card "Pesan untuk Customer" (detail + inject), tampilan di halaman pesanan customer & packing-list, notifikasi bell `order_note`, event GA4 `admin_send_note_to_customer` (ACTIVITY list), setting `note_to_customer_max_chars` (controller list + ensureDefaultSettings + SettingsSeeder + halaman settings + SettingsRoundTripTest), fillable/cast `Order`.
- Migrasi `2026_11_27_210000_drop_note_to_customer_from_orders_table` (drop `note_to_customer` + `note_to_customer_updated_at`) — **jalan di DB dev, akan jalan di produksi saat deploy.**
- Yang tetap: Catatan Pembeli (customer_note dari checkout), Catatan Admin (privat), Pesan WA kontekstual.
- `NoteToCustomerTest.php` (4 test) dihapus. Regresi deviasi: `doc/DEVIASI-PRD.md` **D8**.
- Full suite: 1146 lulus, 0 gagal, 1 skipped (1151 → 1147 test).

## 2026-11-27 — Keputusan lanjutan diskusi detail pesanan (tidak ada perubahan kode)

- Refund per qty (ala WC) ternyata **sudah persis** seperti mekanisme yang diinginkan pemilik — opsi nominal bebas tetap tidak diadopsi.
- Inject order **sudah punya input harga per item** (`items.*.price`) — kasus harga historis di bawah harga sekarang ter-handle; tidak perlu edit harga pasca-order.
- Riwayat pelanggan **sudah ada** di card Informasi Customer (jumlah order + total belanja, non-pending).
- Catatan per item (`note_to_customer`) **diputuskan tidak dibangun** oleh pemilik — case bonus dianggap tidak ada; "Pesan untuk Customer" level order dianggap cukup.

## 2026-11-27 — Adopsi alur detail pesanan ala WooCommerce (A, B, C — disetujui pemilik)

- **A — Edit Tanggal Order**: `PATCH office.orders.date` → `Admin/OrderController::updateDate` (created_at via timestamps-off, PRD 48.2; masa depan ditolak) + timeline `order_date_changed` ("Ubah Tanggal Order") + AdminLog.
- **B — Tarik Alamat dari Profil** (bukan edit bebas, sesuai arahan pemilik): `POST office.orders.pull-address` menarik alamat & No HP terverifikasi dari profil customer ke order; kalau tidak ada perubahan → status message tanpa timeline dobel; timeline `shipping_pulled` ("Tarik Alamat dari Profil") + AdminLog.
- **C — Detail Koin/Voucher** di ringkasan biaya: baris "Koin Ditukarkan" (jumlah koin) saat diskon koin, "Kode Voucher" saat diskon voucher.
- D (kirim ulang email) diputuskan skip oleh pemilik; refund nominal, edit item inline, edit metode bayar dijelaskan & diskip (snapshot immutable PRD 18, refund item-level PRD 27).
- Regresi baru: `AdminOrderDetailAdoptionTest` (6). Full suite: 1151 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Polish a11y form produk admin (atas persetujuan pemilik)

- `admin/products/form.blade.php`: 13 pasangan label→field kini ter-asosiasi (`for`/`id`) — klik label fokus ke field, screen reader membacakan dengan benar. Nol perubahan tampilan/logika; mekanisme `data-simple-only`/`data-variable-only` Ketersediaan ternyata sudah benar (disengaja, hidden input menggantikan select saat variable) — dibiarkan.
- Regresi: assertion `AdminProductCrudTest` disesuaikan (id baru pada input diskon). Full suite: 1145 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Backlog B3: pindahkan blok <style> inline frontend ke app.css

- Enam view frontend kehilangan blok `<style>` inline; semua aturan CSS dipindah utuh ke `resources/css/app.css` (dipanggil via Vite di semua layout): `product/show` (pp-*), `cart/index` (cart-*), `search/index`, `orders/index` (ol-*), `order/show` (os-*), `catalog/game` (cg-*).
- Alasan: backlog B3 (konsolidasi style) — satu sumber CSS, cacheable, dan menghindari duplikasi antar halaman.
- Verifikasi: 0 blok `<style>` tersisa di keenam view; `npm run build` sukses; full suite 1145 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Riset Laravel #61992 + verifikasi ACL OneDrive + DebugCoinNotifyTest dihapus

- **Laravel #61992**: bug (teks non-whitespace tepat setelah `</x-slot>` membuat `@endslot` bocor dan slot kosong) **direproduksi di v13.39.0** — PR upstream ditutup tanpa di-merge, jadi naik versi framework tidak menolong. Mitigasi: guard test permanen di `UiComponentsTest` yang memindai seluruh `resources/views` (komentar Blade dibuang dulu supaya dokumentasi pola bug tidak memicu alarm). Workaround atribut di `card.blade.php` tetap.
- **ACL OneDrive**: diverifikasi `icacls` — 0 entri DENY di root dan folder kunci, 0 file cloud-only. Baris backlog ditutup sebagai "diverifikasi tidak ada"; repo tetap di path ini (DeepCode hanya support path ini).
- `tests/Feature/DebugCoinNotifyTest.php` dihapus atas izin pemilik (file debug untracked).
- Full suite: 1145 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — email_logs.template_code konsisten (kode template, bukan nama kelas)

- Jalur `sent` (`LogSentNotification`) kini mencatat kode template dari properti `$emailTemplateCode` yang dideklarasikan di 9 kelas Notification (`admin_otp`, `cart_reminder`, `order_created`, `order_status_changed`, `admin_payment_notification`, `payment_rejected`, `user_gift_notification`, `verify_email`, dll.) — konsisten dengan jalur `suppressed_maintenance` yang membaca header `X-Mercatoria-Template`. Notification tanpa template tetap mencatat nama kelas.
- `NotificationSent` tidak membawa Symfony message, jadi header tidak bisa dibaca dari event — properti di kelas Notification adalah jalurnya.
- Regresi: `EmailTest`/`EmailLogTest` assertion diperbarui (`order_created`, `admin_otp`, `cart_reminder`). Full suite: 1145 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Backlog teknis: ensureDefaultSettings + halaman kloter admin

- **Backlog teknis #4**: `ensureDefaultSettings()` (`SettingsController`) kini mencakup seluruh 63 key yang juga di-seed `SettingsSeeder` (52 key tambahan dikelompokkan per group: pricing, coin, user, security, tier, penalty, email, notification, order, display, social). DB yang belum di-seed tidak lagi menaruh key nyasar ke tab Umum via `guessGroup()`.
- **Backlog teknis #5**: route GET `office/split-boxes/{split_box}/batches` (`SplitBoxBatchController::batches`) + view `admin/split-boxes/batches.blade.php` — daftar kloter per produk (status, batas isi, slot, jumlah order via `order_item_split_allocations`) + tombol Tutup & Refund (`data-confirm`). Bell `split_batch_expired` tidak lagi 404. Regresi: `SplitBoxBatchesPageTest` (3).
- Full suite: 1145 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Backlog mojibake tests/ + 1 migration dibersihkan

- 26 kemunculan mojibake di 9 file test (`OrderStatusTest`, `PaymentProofCleanupTest`, `SlotSoldTest`, `SplitBoxBatchTest`, `SplitBoxCartTest`, `SplitBoxLockTest`, `SplitBoxPairTest`, `SplitBoxReleaseTest`, `TierPartialRefundTest`) + 1 komentar migration (`2026_10_28_113536_create_orders_table.php`) dipulihkan secara mekanis: run karakter cp1252-reversible → encode cp1252 → decode UTF-8. Dua level korupsi tertangani (single `â€"` / `â†'` dan double-encoded `C2`-control). Sisa non-ASCII di repo diverifikasi hanya simbol sah (`— → × ↔ ≥ ─`).
- Full suite: 1142 lulus, 0 gagal, 1 skipped.

## 2026-11-27 — Audit #10: opsi pembayaran bisa diubah setelah Buat Pesanan

- **PRD §16.1**: fee QRIS/marketplace "bisa diganti sebelum maupun sesudah Buat Pesanan" — kini benar-benar bisa.
- **Route**: `PATCH /orders/{no_order}/payment-options` → `orders.payment-options.update` (`Frontend/OrderController::updatePaymentOptions`).
- **Validasi**: `UpdatePaymentOptionsRequest` — enum platform (toco/shopee), scheme (fp/dp), payment_method (bca/qris/shopeepay) + guard metode nonaktif.
- **Service**: `CheckoutService::updatePaymentOptions()` — transaksi + `lockForUpdate`; guard: milik user, status `menunggu_pembayaran`, tidak ada payment pending/verified. Subtotal & diskon tidak disentuh (harga barang tetap frozen); `calculateCheckoutTotal` dihitung ulang untuk fee_qris/tagihan_web/estimasi_co/fee_co sesuai platform/scheme/metode baru.
- **Timeline**: event `payment_options_changed` ("Ubah Opsi Pembayaran") via `OrderStatusService::recordEvent` + `ActivityLog::edit_payment_options`.
- **UI form di halaman bayar** diserahkan ke agent UI (`frontend/order/pay.blade.php`).
- Regresi baru: `OrderPaymentOptionsTest` (6 test). Full suite: 1142 lulus, 0 gagal, 1 skipped.

- **Arsitektur**: `app/Services/Seo/Ga4EventService.php` baru — konstanta `TAXONOMY` (nama event §38), `ACTIVITY_MAP` (action log → event GA4), `ADMIN_MODEL_MAP` (model admin → event), `track()` memasukkan event ke queue session flash `ga4_events` (max 30, dibuang di console), `pull()` drain saat render. Komponen `components/ga4.blade.php` men-render config + `gtag('event', …)` + helper global `window.mtGa4(name, params)`; kini di layout app/guest dan admin.
- **Mirror otomatis**: `ActivityLog::record` memanggil `trackFromActivity`; `AdminLog::record` memanggil `trackFromAdminLog` (tanpa `->tap()` — pada Model, `tap()` diproxied ke Builder dan menyebabkan TypeError).
- **Middleware**: `LogUserActivity` diperluas — view_game/merch/developer catalog, view_cart, begin_checkout, view_orders/detail/timeline, view_koin_saya/wallet/undang_teman, view_voucher; guard return null untuk path admin (event admin lewat AdminLog).
- **Wiring eksplisit web**: purchase (verify pembayaran), view_limit_reached, referral_click/share_link_click/first_visit/referral_source_captured/share_reward_granted/skipped_non_id (ShareReferralService), referral_signup (RegisterController), coin_earned/coin_used (CoinWalletService), mvp_tier_upgraded (UserTierService), filter/sort/pagination (CatalogFilterService), view_order_detail/view_order_timeline (OrderController), checkout_with_note (CheckoutController), payment_method_viewed (checkout show), click_cara_belanja_guide (PageController), user_notification_received (UserNotificationService), user_notification_clicked/mark_all_read (ProfileController), admin_send_gift, admin_bulk_status_update, admin_cancel_split_batch, admin_send_note_to_customer, admin_download_packing_list, admin_late_penalty_unlock, admin_hangus_permanent, inject_data_used, admin_search_used, admin_delete_product + forever_delete_used, guest_redirected_to_login (AllowCrawlerOrAuth), bot_crawler_blocked (EnforceIpBlacklist).
- **Wiring client-side**: add_payment_info + click_bayar_unggah_bukti (order pay/show), admin_notification_clicked (bell admin).
- **Batas arsitektur**: event asal cron (coin_expired, voucher_expired, cart_reminder_sent, order_hangus, birthday_reward_received, crush_auto_deleted, state_warning_h7) tidak dirender ke browser karena tanpa sesi — tercatat di activity log; opsi Measurement Protocol ditulis sebagai backlog di AUDIT #23.
- Full suite: 1136 lulus, 0 gagal, 1 skipped (baseline sama).
- **Wire tambahan setelah review skip**: `role_upgraded_to_customer` (OrderStatusService, Crush→Customer saat order pertama terverifikasi), `use_voucher` (CheckoutService), `download_invoice` (OrderController), `spammer_added`/`spammer_unblocked` (SpammerController). Mapping `ACTIVITY_MAP` yang produser log-nya tidak ada di kode (`email_verified`, `share_product`, `bot_crawler_verified`, `view_counter_reset`, `blocked_user_unblocked`, `state_changed` web) ditulis eksplisit sebagai mati di AUDIT #23 — event tak terkirim sampai ada wiring/fitur.

## 2026-11-27 — Backlog UI B2–B6: lift parking, gelombang 1

Owner memberi instruksi eksplisit mengerjakan sisa UI yang belum dipegang, selaras & konsisten. Hasil investigasi per butir:

| Butir | Status | Detail |
|---|---|---|
| B5 copy | ✅ commit `3cd4d78` | Full Payment→Bayar Penuh, Down Payment→DP; format harga JS cart & checkout diseragamkan `Rp 1.000` (ada spasi, mengikuti `format_rp` mayoritas, bukan contoh audit); `<title>` pay = "Bayar Pesanan" (seragam dengan h1) |
| B6 | ✅ commit `3cd4d78` | Ikon Keranjang/Akun navbar (desktop+mobile) kini punya status aktif biru + `aria-current`, pola sama dgn link katalog aktif. **Temuan stale:** `CatalogController@game` ternyata TIDAK mati — dipanggil `PublicSlugController:64`; butir tidak jadi. Lebar pay 640px sudah terpenuhi; font Roboto sitewide sudah; breadcrumb produk sudah ada |
| B4 | ✅ commit `3cd4d78` (sebagian) | Konfirmasi hapus item cart ditambah. Spinner per-aksi sudah ada di pay/cart/checkout (verifikasi), halaman sukses pembayaran sudah tercakup state "Bukti Bayar Terkirim" di order show + flash — keputusan: tidak membuat halaman terpisah demi konsistensi alur |
| B3 CSS | ✅ commit `3cd4d78` (checkout & cart terbawa), sisanya **di working tree menunggu izin commit** | ±999 baris CSS dari 8 blok inline dipindah ke `resources/css/app.css` (komentar per halaman), selector tak berubah; `npm run build` sukses, rules terbawa. Sisa file: app.css + product, order/show, orders, search, catalog/game. `checkout/show.blade.php` DIBIARKAN untuk peer agent yang sedang mengedit bagian alamat di file yang sama |
| B2 komponen | ⏸ dikerjakan bertahap | Komponen x-button/x-card/x-input/x-alert sudah ada (cart sudah pakai); migrasi ke 5 halaman lain = refactor besar yang mengubah tampilan tombol/kartu — butuh keputusan tampilan per halaman, tidak dipaksa di gelombang ini |

Verifikasi: full suite **1135/1136 pass** (1 skip MySQL-only, baseline sama). Sisa B3 sudah di-commit `93eea12`.

## 2026-11-27 — Audit halaman checkout

Lanjutan sweep keluarga customer. Hasil: blok `ck-*` sudah nol drift — title 28px pola `ac-title` (margin -8px), muted/link token, notice error satu keluarga dengan cart, nol overflow 360px dari sweep mobile. Tersisa satu: warna disabled `.ck-go` `#918f96` → `#9a9a9a` (abu keluarga lain). Catatan keputusan: angka summary checkout belum mono (hukum mono DESIGN.md berlaku global) — menerapkannya di satu halaman malah menciptakan inkonsistensi baru; menunggu keputusan owner bila mau mono sitewide untuk semua harga. Verifikasi: build sukses; Checkout Ceiling/Formula/FeeFallback 15/15 pass.

## 2026-11-27 — Audit halaman cart

Owner pindahkan fokus ke halaman cart. Hasil: struktur sudah selaras (judul 28px ink, teks `#555`, tombol ink + hover terpadu, nol overflow 360px dari sweep sebelumnya). Fix kecil via `resources/css/app.css` **CSS-only** (file view/controller dipegang peer):

| Area | Perubahan | Alasan |
|---|---|---|
| Badge "Paket Split Box" | `#3986C6` → `#0277BD` | token biru flag/presale |
| Row ongkir | `#4a4655` → `#26222f` | ink |
| Empty state | CTA "Mulai belanja" jadi tombol ghost | pola `ac-empty-cta` dashboard |

Perubahan ikut ter-commit di `a2a1453` (squash WIP peer). Verifikasi: sisa off-token nol; build sukses; Cart/CartNavbar/CartAbandonment 19/19 pass.

## 2026-11-27 — Re-audit akhir konsistensi produk & katalog vs standar situs

Owner minta pastikan produk & katalog sudah sama seperti beranda/auth/dashboard.

| Pemeriksaan | Hasil |
|---|---|
| Warna pp-* & cg-* di app.css | ✅ nol off-token (semua #26222f/#555/#757575/#0C6FA6/#9E2B25/#ddd/#f7f7f7) |
| Font | ✅ Roboto (var --pp-font & cg-wrap) |
| Latar & container | ✅ #f7f7f7; container min(1300px, calc(100vw - 48px)) sama dengan ac-box |
| Primitif judul | ✅ katalog pakai au-title/au-eyebrow langsung dari sistem auth |
| Skala judul produk | 🔴 → ✅ `.pp-title` 22px → 28px/34px medium (harga tetap 28px bold) — satu skala dengan au-title/ac-title |

Verifikasi: build sukses; PagesTest + ImageShieldTest 15/15 pass.

## 2026-11-27 — Slider harga ganda + verdict grid/flag katalog

Owner minta tiga hal: (1) slider min/max + Terapkan beneran, (2) verdict grid+flag, (3) Penawaran Terbaik di katalog saja.

1. **Slider harga dual-range** (commit `feat(katalog)`): dua thumb di satu track + label harga tayang + Terapkan — pola katalog lama. Bounds dari harga tayang (final_price_bersih, termasuk ongkir & diskon) produk konteks, dihitung sekali + cache 10 menit. Nilai di batas = hidden kosong (URL bersih). Self-test interaksi lolos (label/hidden/fill); bounds 35.000–7.415.000 (referensi WP 11.500–6.415.000); konteks kosong → slider disembunyikan. CatalogFiltersTest 5/5.
2. **Verdict grid+flag: SAMA secara struktur & fungsi** — flag PRESALE/LIMITED di atas kiri gambar (terukur live: top-left, uppercase putih, sudut miring, biru token `#0C6FA6` vs referensi `#3986c6`), grid 6 kolom (4 tablet, 2 HP), lazy-load semua. Perbedaan sadar: badge `+N` untuk tag lebih dari 2 (referensi tidak ada), harga kartu satu nilai final (referensi tampil rentang min–maks untuk produk variabel) — tawaran tampil rentang sebagai pilihan.
3. **Penawaran Terbaik**: terkonfirmasi dirender di sidebar katalog dan NOL di beranda (grep dua view home) — sesuai keputusan owner.

## 2026-11-27 — Paritas katalog dengan referensi WordPress lama (katalog.txt)

Owner mengirim file katalog.txt (HTML katalog WordPress lama) untuk dibandingkan alur & UI-nya — tidak harus 100% mirip, fungsi harus sama.

| Aspek | Referensi WP | Katalog Laravel | Status |
|---|---|---|---|
| Sidebar Kategori Game | list + jumlah produk | list | ✅ kini **pakai count** (`withCount('products')`) |
| Filter harga | slider min/max + Terapkan | input min/max + Terapkan | ✅ setara secara fungsi |
| Pengurutan | 6 opsi (termasuk rating) | 5 opsi + tag + ketersediaan | ✅ lebih kaya; rating = fitur belum ada di sistem |
| Result count, breadcrumb, grid, pagination | ada | ada | ✅ |
| Penawaran Terbaik sidebar | ada (kosong) | ada (dari bestOffers) | ✅ — keputusan owner hanya melarang render di **beranda** |

Fix konsistensi: warna `cg-*` diseragamkan (teks `#555`, muted `#757575`, hover/is-on `#26222f`, focus input tetap `#000`); breadcrumb label hantu "Game"/"Developer" dihapus; bonus sel tabel order (`od`/`ol`) & select search `#333` → `#555`. Verifikasi: sisa off-token nol di blok katalog; PagesTest + PriceIdrTest 16/16 pass; CatalogPageTest 14/16 (2 error = file peer). Halaman katalog terjaga `AllowCrawlerOrAuth` — verifikasi visual via sesi owner.

## 2026-11-27 — Re-audit konsistensi halaman produk (blok pp-*)

Owner menemukan halaman produk masih tidak konsisten. Audit blok `pp-*` di `app.css` menemukan 14 kelompok drift token; semua diperbaiki tanpa mengubah selector:

| Drift | Sebelum → Sesudah |
|---|---|
| Var ink (akar) | `--pp-ink: #000` → `#26222f` — harga, tombol, chip aktif ikut token |
| Teks bodi/muted | `#333`→`#555`; `#6B7280`/`#9CA3AF`/`#777`/`#9e9e9e`/`#444`/`#222` → `#757575`/`#555`/`#26222f` |
| Link indigo S&K | `#4F46E5`/`#4338CA` → token link `#0C6FA6`; link meta Game/Developer → `#0C6FA6` |
| Flag | `is-limited` `#FF4949` → `#9E2B25`; `is-presale` `#3986C6` → `#0277BD` |
| Tab/chip aktif | `#333`/`#2b2b2b` → `#26222f` |
| Hover tombol ink | dua hover berbeda (`#3F3A4A` vs `#2a3040`) → satu `#3F3A4A` |

Banner warning amber (`#fffbeb`/`#78350f`) dipertahankan — warna warning semantik, bukan drift. Hover `#000` di halaman katalog (`cg-*`) dicatat sebagai kandidat selanjutnya. Verifikasi: sisa warna off-token nol; `npm run build` sukses; 23 test terkait pass.

## 2026-11-27 — Re-audit keselarasan beranda/auth/dashboard

Owner minta cek ulang keselarasan & konsistensi ketiga wilayah yang sudah pernah diaudit.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Judul halaman statis | `page/show.blade.php` | `.cm-title` `#000` → `#26222f` | Warisan keputusan "judul satu dunia" yang terlewat |
| Heading produk relevan | `resources/css/app.css` | `.pp-rel-h` `#312e39` → `#26222f` | Sama |

Hasil sweep: palet lama nol di seluruh frontend, latar `#f7f7f7` konsisten, CSS home satu partial tanpa duplikat, 6 eyebrow auth utuh, tidak ada link font dobel. Temuan detector (Roboto overused, kicker) = keputusan pemilik tercatat. Verifikasi live beranda/login/tnc + PagesTest 12/12 pass; dashboard dipastikan statik (satu sumber `_account-style`) + login otomatis ditolak permission — verifikasi visual akhir oleh owner.

## 2026-11-27 — Sisa changelog 26 Nov: CSS home duplikat + lazy-load bot

Dua item tindak lanjut terakhir dari entri beranda 26 Nov dikerjakan:

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| CSS home | `partials/_home-style.blade.php` (baru), `home/index`, `home/bot` | Dua blok `<style>` 99% identik jadi satu partial | Sumber CSS tunggal; bonus fix 2 warna heading bot yang melenceng dari `#26222f` (`#000`, `#312e39`) |
| Lazy-load | `home/bot.blade.php` | Slide ke-2+, logo game, thumb produk kini `loading="lazy" decoding="async"` — slide pertama tetap eager | Paritas dengan index; LCP aman |

Verifikasi: 6 test home/bot/promo pass.

## 2026-11-27 — Nol polos di statistik dashboard

Owner merasa aneh dengan nol bertitik IBM Plex Mono di angka statistik dashboard.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Angka statistik | `_account-style.blade.php`, `layouts/app.blade.php` | `.ac-stat-v` → Roboto Mono (nol polos), font ditambahkan ke link Google Fonts | IBM Plex Mono pakai nol bertitik (anti-tukar-O) yang dirasa aneh owner; Roboto Mono polos dan satu keluarga Roboto |

IBM Plex Mono tetap untuk OTP input dan token `--font-mono`. Verifikasi visual: 0 tanpa titik di semua kartu statistik.

## 2026-11-27 — Wiring share_product dari tugas BE (Gap P1 #14/#23)

Catatan BE di AUDIT: "sisa wiring tombol share di view = domain UI" dan mapping `share_product` mati sampai ada wiring. Tugas diambil; tombol share di detail produk kini produser event.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Tombol share | `frontend/product/show.blade.php` | 5 pintu (salin link, WhatsApp, Facebook, X, Threads) panggil `mtGa4('share_product', { product, channel })` via `onclick` inline | `share_product` di taksonomi §38 sebelumnya tidak punya produser — pola sama dengan `click_bayar_unggah_bukti` |

Hasil cek: blok share sejak baseline sudah lengkap (link `?ref=` untuk user login, CTA masuk untuk guest, handler salin + feedback "Tersalin!"); route `share.store` BE tetap dipakai test — tak diubah. 15 test share terkait pass.

## 2026-11-26 — Review estetik dashboard + polish tanpa mengubah keselarasan

Owner minta penjelasan UI dashboard di mata desainer, lalu OK untuk polish dengan syarat: tanpa AI slop, jangan merusak keselarasan/konsistensi, dan perubahan diterapkan ke semua halaman biar seragam.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Angka statistik | `_account-style.blade.php` | `.ac-stat-v` → IBM Plex Mono 22px | Hukum DESIGN.md sendiri: "pakai mono untuk setiap angka yang bisa dibaca ulang" — berlaku otomatis di semua halaman ac-* |
| Progress tier | `_account-style.blade.php` | fill `#FFC107` → `#26222f` (ink) | Satu-satunya warna di halaman yang tak nyambung ke sistem; ink = pola penekanan yang sudah ada (border ac-note) |
| Empty state | `profile/show.blade.php` + `.ac-empty.is-cta` / `.ac-empty-cta` | "Mulai belanja" jadi tombol ghost | Empty state garing; pola modifier agar 7 empty state lain tak berubah |

Verifikasi: full suite 1126/1127 pass (1 skip). Preview HTML dengan CSS asli terkonfirmasi: angka mono rapi, bar ink tenang, CTA pas. Login preview ditolak permission — user verifikasi sendiri di localhost.

## 2026-11-26 — Tugas mobile/tablet: colorize porsen terakhir + checkout overflow

Owner: mobile/tablet harus bagus dibuka, desktop aman. Sweep 11 halaman di 360px + spot-check 768px.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Colorize terakhir | `cart`, `checkout`, `order/pay`, `order/show`, `orders/index`, `page/show`, `product/show` | `#02a1ea`→`#0C6FA6`, `#e53935`/`#c62828`→`#9E2B25`, muted→`#555`/`#757575`, `#43A047`→`#167A3D` | Seluruh frontend customer kini satu palet — kelompok terakhir tuntas |
| Overflow checkout | `checkout/show.blade.php` | `.ck-cols > * { min-width: 0 }` | Grid item menyeret tabel min-520px → halaman jadi 564px di viewport 360px; kini 360 pas, tabel scroll lokal |

Verifikasi 360px: beranda, search, katalog, cart, orders, profil (5 hal), tnc, produk — nol overflow; tabel koin scroll lokal (by design); checkout terverifikasi 360 & 768 pas. 27 test cart/checkout pass.

## 2026-11-26 — Audit mobile 320px & tablet 768px dashboard + tombol cari navbar

Owner minta audit mobile/tablet untuk dashboard user dkk, dengan screenshot asli dari akun admin berisi pesanan.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Badge status pesanan | — (tidak diubah) | Verifikasi kontras `order-status-badge`: semua pasangan bg/teks ≥ 6.37:1 | 18 status lolos AA di ponsel kecil sekalipun |
| Tombol cari | `_navbar.blade.php` | Tambah ikon kaca pembesar 40×40 di cluster kanan navbar mobile/tablet (<1024px) | Navbar < 1024px tidak punya pintu ke `/search` — user HP tidak bisa mencari produk sama sekali |

Verifikasi: 320px & 768px nol overflow; statistik 2×2 di 320px; tab menu 50px; ikon navbar Cari/Keranjang/Akun @40×40. Test 24/26 pass (2 error = file peer, di luar lingkup).

## 2026-11-26 — Dua merah bersebelahan di navbar + sweep badge/flag komponen

Owner: "kenapa warnanya beda?" di ikon navbar. Diagnosis: badge keranjang sudah `#9E2B25`, badge lonceng notifikasi masih `#E53935` (terlewat saat colorize), hover bell `#4FC3F7`.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Badge notifikasi | `components/notification-bell.blade.php` | `#E53935`→`#9E2B25`; hover `#4FC3F7`→`#0C6FA6` | Dua badge bersebelahan beda merah; kontras teks putih 4.23→7.43 |
| Flag NEW | `components/product-card.blade.php` | `#4FC3F7`→`#0277BD` | Teks putih di flag 2.0:1 → 4.8:1; tetap keluarga sky, beda dari presale `#0C6FA6` |
| Badge user | `components/user-badge.blade.php` | MVP `#43A047`→`#167A3D`; Blocked `#E53935`→`#9E2B25`; MVP Platinum `#4FC3F7`→`#0277BD` | Teks putih 3.3/4.23/2.0 → 5.4/7.43/4.8 (AA) |
| Footer | — (tidak diubah) | Hover `#4FC3F7` di footer gelap dipertahankan | accent-sky adalah token sah untuk permukaan gelap (DESIGN.md) |

Sweep seluruh `components/` & `partials/`: palet lama tuntas. Test kartu produk 8/8 pass.

## 2026-11-26 — Halaman error sadar-status-login (UX)

Owner: halaman error terasa aneh buat user yang sudah login. Diagnosis: kartu error selalu menawarkan link Masuk/Daftar — untuk user login kedua link itu di-redirect balik ke `/dashboard` oleh middleware `guest` (link mati/muter).

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Nav cepat | `errors/{403,404,419,429,500}.blade.php` | Nav dalam kartu kini `@guest`: Beranda/Masuk/Daftar; `@auth`: Beranda/Dashboard | Link yang berguna sesuai status; header navbar sudah auth-aware sejak lama, kartu ikut |

Terverifikasi rendered: guest 404 → Beranda/Masuk/Daftar; user login 404 → Beranda/Dashboard. Test crawler 6/6 pass.

## 2026-11-26 — Kembalikan eyebrow halaman auth (preferensi owner)

Owner lebih suka label "AKUN/PENDAFTARAN/KEAMANAN" di atas judul — membatalkan penghapusan di commit `128ea53`.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Eyebrow | `_auth-style.blade.php` + 6 halaman auth (login, register, forgot, reset, verify-email, 2fa) | Restore class `.au-eyebrow` + markup (`Akun`/`Pendaftaran`/`Keamanan`); margin judul kembali `8px 0 0` | Selera owner: tulisan kategori di atas judul dianggap bagus |

Warna judul tetap `#26222f` (tidak kembali ke `#000`) demi keselarasan dunia akun. Terverifikasi rendered di /login; test auth 62/62 pass.

## 2026-11-26 — Sweep mendalam pola "pesan dobel" + pesan hilang

Klarifikasi arah owner: sweep yang dimaksud adalah pola pesan dobel, bukan font/latar. Hasil: beranda & seluruh halaman auth **bersih** dari pesan dobel (verifikasi live: error login muncul tepat 1x di bawah field). Yang ditemukan justru kebalikannya:

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Pesan hilang | `frontend/product/show.blade.php` | Tambah render `session('error')` di atas kartu produk (merah `#9E2B25`) | Flash kuota view habis dari `ProductController` tak pernah tampil — layout `app` tidak merender `session('error')` |
| Link font dobel | `product/show`, `_auth-style`, `components/product-card` | Hapus link Roboto lokal (layout kini selalu memuat) | Halaman produk memuat Roboto 2x; product-card meng-inject link per kartu (katalog 24 kartu = 24 link) |

Verifikasi: halaman produk kini 1 link font, Roboto ke-load; pesan kuota terverifikasi terender saat flash. Test produk/kartu/beranda: 14/14 pass.

## 2026-11-26 — Audit konsistensi beranda vs auth vs halaman app (font, latar, judul, radius)

Owner menduga perubahan font situs-wide membuat halaman jadi tidak selaras. Audit menemukan drift nyata, sebagian memang bekas perubahan font dan sebagian pra-eksisting.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Font layout app | `layouts/app.blade.php` | Link font kini memuat Roboto (dulu hanya Fraunces+Plex+Schibsted — **Roboto tidak dimuat!**); Schibsted & Fraunces dibuang | Halaman turunannya (cart, checkout, produk, halaman statis) bisa jatuh ke font sistem; Schibsted hanya dipakai admin yang sudah memuat sendiri |
| Latar | `layouts/app.blade.php`, `_navbar.blade.php` | `#F5F7FA` → `#f7f7f7` (body + 2 hover dropdown) | Satu dunia warna latar dengan beranda/auth/akun |
| Judul | `_auth-style.blade.php`, `home/index.blade.php` | `au-title` `#000` → `#26222f`; `hp-h2` `#000` → `#26222f`; `hp-merch-h` `#312e39` → `#26222f` | Tiga nada judul berbeda-beda disatukan ke warna tombol/dunia akun |
| Radius tombol header | `_navbar.blade.php` | Login pill `20px` → `8px` | Dua tombol bersebelahan (Login & Daftar) berbeda radius; dunia tombol lain 8px |
| Bug tag link | `errors/{403,404,419,429,500}.blade.php` | Perbaiki tag `<link>` yang saling telan (bekas sed) → satu link Roboto | HTML kepala halaman rusak; font error pages tak termuat benar |
| Link font beranda | `home/index.blade.php`, `home/bot.blade.php` | Trim 4 keluarga font → hanya Roboto | Fraunces/Plex/Schibsted tidak dipakai di beranda |

Verifikasi rendered: beranda, /tnc, /login semuanya bg `#f7f7f7`, font Roboto ke-load, judul `#26222f`, radius tombol header 8px. Test beranda/bot/promo/login/register: 49/49 pass.

## 2026-11-26 — Sweep pesan dobel beranda & auth + fix placeholder beranda

Tindak lanjut keluhan pesan dobel di halaman OTP: dicek pola yang sama di beranda, semua halaman auth, cart, checkout, dan profil.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Sweep pesan dobel | — | Tidak ada temuan: layout `app`/`guest` satu-satunya pemerender `session('status')`/`session('error')`; auth & cart hanya `@error` per-field; checkout hanya banner ringkasan; wallet satu render | Konfirmasi pola dobel hanya pernah terjadi di OTP/verify-email (sudah difixed) |
| Placeholder beranda | `home/index.blade.php`, `home/bot.blade.php` | Huruf placeholder kartu game tanpa logo `rgba(255,255,255,.7)` → `#6F7885` | Kontras 1.2:1 → 3.0–3.6:1 (lolos ambang teks besar); dulu terlihat seperti kartu rusak |

Verifikasi detector impeccable: 3 temuan → 1 (sisa `overused-font` Roboto = keputusan pemilik, tercatat di DESIGN.md). Test beranda/bot pass; 2 error di `CatalogPageTest` berasal dari kerja peer agent (helper `fakeHosts()`), di luar lingkup file ini.

## 2026-11-26 — Fix pesan dobel di halaman OTP & verifikasi email

Temuan dari screenshot owner: pesan `session('status')` dirender dobel — alert atas dari layout + kotak abu-abu `au-note` di dalam kartu yang terlihat seperti input disabled.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Duplikasi pesan | `two-factor/verify.blade.php`, `auth/verify-email.blade.php` | Hapus render `session('status')` in-card; cukup alert atas dari layout (satu sumber) | Pesan muncul 2x dan kotak abu `au-note` tanpa ikon menyamar jadi field mati |

Terverifikasi via render browser (login admin test → resend OTP): pesan muncul tepat 1x, 0 elemen `au-note` dobel. Test 2FA + verifikasi email + profil + login: 42/42 pass.

## 2026-11-26 — Audit & polish halaman profil/akun (sesi impeccable)

Skor audit profil: 13/20 → 18/20 (laporan: `.impeccable/audit/2026-11-26T11-32-05Z__halaman-profil.md` + re-audit `...T12-0x__halaman-profil.md`). Halaman: /dashboard, edit, complete, koin, wallet, undang, notifications — diaudit dengan sesi login (user demo `demo@mercatoria.test` dibuat di DB lokal untuk pengujian). Palet lama `#02a1ea`/`#e53935` di kelompok profil **tuntas**; sisa tindak lanjut tinggal cart/checkout/order/product.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Colorize | `_account-style.blade.php`, `wallet.blade.php` | Link `#02a1ea`→`#0C6FA6`; danger/negatif `#e53935`→`#9E2B25`; muted `#7a7a7a`/`#888`→`#555`; placeholder/ikon `#999`/`#aaa`→`#757575`; error note voucher `#E53935`→`#9E2B25` | WCAG AA; satu file menyembuhkan 7 halaman |
| Badge & status | `_account-style.blade.php` | Badge aktif/hijau `#43A047`→`#167A3D` (teks putih 5.4:1); badge gagal `#E53935`→`#9E2B25` (7.4:1); badge menunggu `#8A6D3B`→`#725426` (6.4:1); tombol WA ikut digelapkan | Kontras teks putih di atas warna status gagal AA sebelumnya |
| Harden | `edit.blade.php`, `complete.blade.php` | `autocomplete` (name, email, tel, street-address, current/new-password, bday); semua label terhubung `for`/`id` (13 pasang terverifikasi) | WCAG 1.3.3/1.3.5; screen reader & password manager |
| Mobile | `_account-style.blade.php` | Statistik dashboard 2 kolom ≤560px (dulu 1 kolom memanjang); heading section `Tagihan Menunggu (0)` + link `Lihat Semua` tak terpotong; chip & tombol kecil 44px touch target; tabel koin scroll lokal | Terverifikasi di viewport 390px & 360px tanpa overflow |

Status: 51/51 test pass (ProfileEdit, Login, Register). Commits: `4465ca0`, `eb71fa0`.

## 2026-11-26 — Audit & polish halaman auth (sesi impeccable)

Skor audit auth: 13/20 → 16/20 (laporan: `.impeccable/audit/2026-11-26T10-25-26Z__halaman-auth.md` & `...T10-47-40Z__halaman-auth.md`). Halaman: login, register, forgot/reset password, verify-email, 2fa.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Colorize | `_auth-style.blade.php`, register, verify-email | Link `#02a1ea`→`#0C6FA6`; error/asterisk `#e53935`→`#9E2B25`; eyebrow & meta `#888`→`#555`; placeholder `#aaa`→`#757575` | WCAG AA; menutup sisa `#02a1ea` untuk halaman auth dari tindak lanjut polish beranda |
| Harden | login, register, forgot, reset, `_auth-style` | `autocomplete` (email, current-password, new-password, name, tel, street-address); `aria-pressed` toggle kata sandi | WCAG 1.3.5 + password manager |
| Slop | 6 halaman auth + `_auth-style` | Eyebrow/kicker "Akun/Pendaftaran/Keamanan" dihapus (CSS `.au-eyebrow` ikut) | Beranda tidak memakai pola kicker; detector menandainya berulang |
| Konsistensi font | `_auth-style.blade.php`, two-factor | Body auth dipaksa Roboto + `#f7f7f7` (`!important`, menang lawan class layout); OTP pakai IBM Plex Mono | Header/footer auth dulu render Schibsted (class `font-sans` menang) — beda dari beranda |
| Font waste | `layouts/guest.blade.php`, `errors/*.blade.php` | Link font dipangkas ke Roboto saja (guest khusus 4 halaman auth; error render Roboto doang) | 3 request font sia-sia per load hilang |
| Font situs-wide | `app.css` (`--font-sans`), `admin/layouts/admin.blade.php`, `DESIGN.md` | Token sans: Schibsted→Roboto; admin dikunci tetap Schibsted via `body.font-sans` eksplisit | 17 view frontend mewarisi font layout — kini seluruh frontend satu dunia Roboto (keputusan pemilik); admin tetap dunia sendiri (DESIGN-ADMIN.md) |
| Polish | `_auth-style`, two-factor | `:focus-visible` eksplisit untuk tombol/link/toggle/checkbox | Outline default bervariasi antar OS |

Status: detector bersih di 3 halaman guest (sisa warning "Roboto" = identitas brand). Test Login/Register/TwoFactor/PublicSlug/Homepage/ProductCard/PriceIdr lulus. Commits: `b39dfb4`, `128ea53`, `cb3eee6`, `87683be`.

## 2026-11-26 — Konsolidasi register dokumen

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Dokumen tracking | `AUDIT-PRD-vs-KODE.md` | Butir yang sudah tuntas dipindah ke changelog ini: Gap P0 #1–#3 & #6, Gap P1 #7/#8/#16/#17/#24, Checklist Agent 2 (order number), 21 baris DONE di Status Pekerjaan, Backlog teknis #3, Rekomendasi #1/#3/#4, "Belum bisa dipastikan" #6 | Satu sumber kebenaran: yang selesai tinggal di sini, audit menyisakan item terbuka + keputusan berlaku. Nomor butir asli **tidak** dinomori ulang karena komentar kode (`P1 #17`, `P1 #24`) dan riwayat di bawah merujuk nomor itu |
| Dokumen keputusan | `DEVIASI-PRD.md` | Tidak diubah, tidak dihapus | Seluruh isinya keputusan berlaku (A1–A4, D1–D6) dan kandidat menunggu keputusan (K1–K3) — bukan pekerjaan selesai, jadi tidak ada yang bisa dipindah |

## 2026-11-26 — Infrastruktur

- Repo di-init git (`main`), commit baseline pertama. `.gitignore` ditambah: `/.impeccable-src` (clone 116MB), `/storage/app/private` (master upload 3.2GB), `/storage/app/public/order-snapshots` (artefak test), `/.full.out` (temp)

## 2026-11-26 — Polish beranda (sesi impeccable)

Skor audit beranda: 11/20 → 15/20 (laporan di `.impeccable/audit/`). Prinsip: perbaikan tanpa mengubah gaya desain lama.

| Area | File | Perubahan | Alasan |
|---|---|---|---|
| Kontras warna | `_navbar.blade.php`, home `index`+`bot`, `product-card`, `promo-bar` | Nav & harga `#4FC3F7`/`#02a1ea` → `#0C6FA6`; promo code, badge cart, flag LIMITED, PRESALE → `#9E2B25`/`#0C6FA6` | WCAG AA di atas latar terang; token didokumentasikan di `DESIGN.md` |
| Touch target | home `index`+`bot` | Hit-box dots carousel 24×24, panah 44×44 (visual tetap) | Standar touch ≥24px |
| Aksesibilitas | home `index`+`bot` | `<h1 class="sr-only">`; autoplay carousel pause saat `focusin` + hormati `prefers-reduced-motion`; alt hero dekoratif + aria-label slide | Screen reader & kontrol pengguna |
| Performa | home `index` | `loading="lazy" decoding="async"` untuk gambar bawah fold | Kurangi banding awal halaman |
| Header mobile | `_navbar.blade.php` | Div navbar desktop `hidden lg:grid` (dulu flex dobel di 640–1023px); promo bar `min-height:40px; height:auto` | Hapus duplikasi & teks promo terpotong |
| Beranda | `HomeController`, home views | Section "Penawaran Terbaik" TIDAK dirender (`bestOffers` tetap dihitung) | **Keputusan pemilik** — menolak render; gap PRD §40.3 tercatat di `doc/AUDIT-PRD-vs-KODE.md` |
| Menu sandwich | `_navbar.blade.php` | Game & Developer jadi dropdown `<details>` (max-h-64 scroll, chevron) | Daftar game panjang di mobile |
| Footer mobile | `_footer.blade.php` | Accordion `<details>` bisa dilipat di <1024px; touch area summary ~45px; chevron ▼/▴; bar bawah stack | Accordion sebelumnya terkunci terbuka di mobile |
| Navbar mobile | `_navbar.blade.php` | Logo mobile `h-12`→`h-10`, tombol Login/Daftar padding `5px 10px` | Pastikan 1 baris di layar 360px (sebelumnya pas-pasan di 375px) |
| Promo bar mobile | `promo-bar.blade.php` | Media query ≤560px: padding `6px 14px !important`, font 11px/15px | Teks promo 3 baris → 2 baris (padding inline 40px kiri-kanan boros 80px di mobile) |
| Test | `PromoBarSettingsTest.php`, `HomepageGuestBotTest.php` | Sesuaikan warna baru & kontrak view | Ikut perubahan di atas |

Status: 20/20 test feature terkait pass. Sisa tindak lanjut: `#02a1ea` masih ada di halaman non-beranda (cart, checkout, product detail, auth, orders), extract CSS duplikat index vs bot, lazy-load di bot view.

Catatan: eksperimen header ala WordPress (skip link, `id="content"`, penempatan Login/Daftar) sudah **di-revert penuh** sesuai arahan pemilik — tombol Login/Daftar tetap di bar untuk guest.

## 2026-11-26 — Auth/security round 2–3, produk, SEO & settings

Dipindah dari tabel Status Pekerjaan di `doc/AUDIT-PRD-vs-KODE.md` (baris DONE).

| Area | File / bukti | Perubahan | Rujukan audit |
|---|---|---|---|
| Keamanan akun | `Frontend/ProfileController::updatePassword`, `ProfileEditTest` (1) | Ganti password kini mematikan sesi perangkat lain (`Auth::logoutOtherDevices`; middleware `auth.session` sudah dipakai semua route login) dan menolak password sama dengan lama (paritas dengan reset) | — |
| Spam/IP | Command `spammer:purge-ips` + jadwal 05:45 WIB, `SpammerIpPurgeTest` (2) | Baris `spammer_ips` kedaluwarsa dihapus harian; pembersihan manual per baris tetap disengaja (fingerprint md5 UA dipakai bersama banyak pengunjung) | sisa P1 #17 |
| Spam/IP | Migrasi `2026_11_26_145326` + `LoginRequest`/`RegisterRequest::blockedSpammerId`, `SpammerIpLinkTest` (5) | Percobaan dari identitas ter-block kini tertaut ke baris spammers (`spammer_ips.spammer_id`, nullable FK nullOnDelete, diisi saat login/daftar); baris spammer di `/office/spammers` menampilkan chip "IP terkait — masih ter-ban" + tombol Bebaskan per IP (scope `SpammerIp::scopeActive`, eager load `SpammerController::index`). Penautan hanya mencatat identitas PENCETUS, tidak mengubah filosofi ban-IP-tanpa-pemilik | P1 #17 |
| Admin spammer | `SpammerController` | Daftar global IP terban `limit(50)` → `paginate(30)` + link paginasi; penanda Blocked Permanen + tombol unblock di-disable untuk permanen | P1 #17 |
| Settings | `SettingsController` rules + 2 test di `SettingsRoundTripTest` | 9 key numeric/bool tanpa rule kini tervalidasi: numeric wajib `integer min:1` (`login_lockout_minutes`, `payment_deadline_hours`, `note_to_customer_max_chars`, `bell_*` 4), bool wajib `in:0,1` (`bot_whitelist_*` 3, `share_restrict_id_only`, `forever_delete_enabled`) — menutup jalur "admin kosongkan field = lockout login mati" | Backlog teknis #3 ditutup |
| Produk | `components/product-card.blade.php` + `ProductCardThumbTest` (3) | Kartu grid katalog/pencarian (±30 kartu/halaman) memakai thumb 300×300 dengan fallback aman displayPath (tanpa thumb → file asli → compressed) + `loading="lazy"`; dulu master full-res ber-watermark. Detail zoom tetap full-res (`ProductZoomImageTest` tetap hijau) | — |
| Produk | `ProductFormRequest` + `ProductImageUploadTest` (2) | Gambar deskripsi naik ke 10 MB (`max:10240`); gambar produk/varian tetap 6 MB — keputusan pemilik, tercatat sebagai deviasi resmi **D6** di `doc/DEVIASI-PRD.md`; PRD perlu dikoreksi | P1 #8 ditutup |
| SEO | `SeoMetaService::forProduct`/`forCatalog` + `layouts/app.blade.php` + `SeoTest` (2) | Detail produk punya meta og/twitter spesifik + JSON-LD Product (Offer harga IDR, availability InStock/OutOfStock) + `BreadcrumbList` Beranda→Game→Produk; 4 halaman katalog (game/kategori/developer/semua) punya meta sendiri; `og:type` dinamis, home tetap via `seo-head` (tidak dobel). Dipakai di `Frontend\ProductController::show` dan `CatalogController::catalogView` | P1 #24 ditutup |
| Verifikasi | — | **P0 #6 ditutup (diverifikasi ulang):** `resources/js/image-protection.js` masuk input Vite, hasil build ada di `public/build/assets/` (terdaftar manifest), dipasang di `frontend/product/show.blade.php` via `@vite`, dan `ImageShieldTest` (3 test) kini memeriksa manifest + aset yang benar-benar diserve — bukan isi file sumber | P0 #6 |
| Email | `config/auth.php` | `verification.expire = 1440` — tautan verifikasi email berlaku 24 jam sesuai PRD §7.4 (dulu default Laravel 60 menit) | P1 #16 SELESAI |
| Mojibake | `OrderStatusService.php` (26 baris), `CheckoutService.php` (3) | 4 baris user-facing dipulihkan dari mojibake em dash (`48f9689` — restore dari HEAD lalu re-apply minimal): deskripsi transaksi koin + pesan `InvalidOrderTransitionException`. `OrderTimeoutTest.php:34` dibersihkan (`96918f7`); sisa 26 kemunculan di 10 file non-produksi jadi backlog | Catatan production #8 |
| Suite | — | Full suite **1097 lulus, 0 gagal, 1 skipped** (row-lock test MySQL-only). Sisa domain produk yang menggantung: (a) font Roboto di home/cart/product-card vs trio DESIGN.md — konflik desain butuh keputusan pemilik; (b) keywords kategori 8 jenis belum lengkap — tuning data. **Tunggu: `php artisan migrate` untuk migrasi `2026_11_26_145326` belum dijalankan di DB lokal** | — |
| Verifikasi ulang 26 Nov | — | Verifikasi mandiri (bukan dari catatan): **120 test** auth/spammer/bot/state/settings lulus (92 auth+spammer + 28 state/bot/settings); `EnforceCustomerState` terpasang di kedua grup route pelanggan (`routes/web.php:369,419`); `ProfileController::updatePassword` = `current_password` + tolak password sama + `logoutOtherDevices`; `config/auth.php` expire 24 jam; `spammer:purge-ips` terjadwal 05:45 Asia/Jakarta. `php artisan migrate` oleh agent ditolak guard environment; `db:table spammer_ips` (read-only) memastikan `spammer_id` belum ada — tanpa migrate, `SpammerIp::recordAttempt()` di jalur login/daftar identitas ter-block berisiko SQL error. **Ditutup:** migrasi dijalankan user (batch 12); `db:table` memastikan kolom `spammer_id` + index `(spammer_id, expires_at)` + FK set-null terpasang, nol migrasi pending | — |
| Split Box | `026e735` — `SplitBoxService::allocateFifo` | `orderBy('id')` sebelum `lockForUpdate()` — urutan akuisisi lock kini deterministik; kandidat deadlock saat dua upload bersamaan ditutup (pola sama dengan 3 query lain sejak 21 Nov). Pengurutan FIFO per `batch_no` tetap setelah fetch. Regresi: 44 test Split Box lulus | P1 #4 / Backlog teknis #1 ditutup |
| Keamanan katalog (P0 #5) | `ed2116c` — `AllowCrawlerOrAuth`, `DetectBotCrawler`, `PublicSlugController`, `EnforceIpBlacklist` | Verifikasi crawler ditegakkan sampai tuntas: ban IP sudah lama menerima hanya `is_verified_bot`; kini guest barrier juga — kebijakan satu pintu `DetectBotCrawler::mayReadCatalog()` dipakai middleware `AllowCrawlerOrAuth` **dan** `PublicSlugController` (halaman game `/{slug}`, bolongan kembar UA-doang yang ikut tertutup). Crawler pencarian (Googlebot dll.) wajib reverse+forward DNS (`CrawlerVerifier`: positif cache 1 jam, negatif 5 menit, toggle `bot_verify_dns`); AI/sosial tetap boleh baca lewat UA tanpa pengecualian ban; klaim `Googlebot` tanpa bukti DNS = manusia → dinding login | P0 #5 ditutup; regresi `CrawlerVerificationTest` (+2), `CatalogPageTest` diperbarui (3 test). Full suite **1107 lulus, 0 gagal, 1 skipped** |

### Lanjutan 26 Nov (batch "gas semua") — P0 #4 sisa + P1 #2/#13/#15/#21/#22/#25

| Area | File | Perubahan | Rujukan audit |
|---|---|---|---|
| Kuota view (P0 #4 sisa) | `ProductController::show` + 3 test di `CustomerStateEnforcementTest` | PRD 7.9 kini ditegakkan: Crush/Ex/ONS/Grace dengan kuota habis (10) ditolak membuka **produk baru** → redirect dashboard dengan pesan; produk yang sudah pernah dilihat tetap boleh dibuka ulang (PRD 7.19: view tidak dobel hitung); MVP tanpa batas | P0 #4 ditutup penuh — **sisa P0: nol** |
| Auto-open kloter (P1 #2) | Migrasi `2026_11_26_181500` + `SplitBox`, `SplitBoxBatch`, `SplitBoxService::maybeAutoOpenBatch` + `SplitBoxAutoOpenTest` (2) | PRD 49.10: saat slot terkunci, deadlock (stok normal < kebutuhan pair hot tersisa) atau semua slot habis → Kloter N+1 dibuka otomatis (`is_auto_opened`, counter `auto_open_batch`, dibatasi `max_auto_batches` default 3) + notifikasi Admin `splitbox_auto_open`; lewat batas → notifikasi `splitbox_auto_open_limit` 1x/hari. Kolom baru perlu `php artisan migrate` | P1 #2 ditutup |
| Koin (P1 #13) | `ExpireCoins`, `CoinWalletService::credit`, `RefundService::returnDiscounts` + `CoinExpiryTest` (+3) | Koin `refund_returned` & `admin_gift` kini ikut `coin:expire` (dulu dikecualikan); refund mempertahankan masa berlaku asli — lot aktif paling cepat kedaluwarsa milik user, fallback 365 hari | P1 #13 ditutup |
| Koin (P1 #15) | `NotifyExpiringCoins` + `CoinExpiryTest` (+2) | Pengingat kedaluwarsa kini tiga jendela per-hari **H-30, H-7, H-1** (§9.3) — bukan peringatan harian; dedup per jendela; koin refund & gift ikut diingatkan | P1 #15 ditutup |
| Email order (P1 #21) | `OrderCreatedNotification` (baru), `CheckoutService`, hapus `OrderCreatedMail` + `EmailTest`/`MailRegressionTest` disesuaikan | Email konfirmasi order kini lewat template `order_created` (bisa diedit admin), tercatat `email_logs`, dan kill-switch `pause_customer_emails` menahan lewat listener `MessageSending` → `suppressed_maintenance` (PRD 24.5) — bukan gate manual | P1 #21 ditutup |
| Retensi bell (P1 #22 / K3) | `SettingsSeeder`, `PurgeOldNotifications` | Default `bell_retention_days` 90 → **30** mengikuti PRD §41.1 — keputusan pemilik 26 Nov, tercatat **D7** di `DEVIASI-PRD.md` (K3 lama) | P1 #22 + K3 ditutup |
| Locale (P1 #25) | `config/app.php`, `.env`, `.env.example` | `APP_LOCALE` default `en` → **`id`** (fallback tetap `en`) | P1 #25 ditutup |

## 2026-11-22 — Settings 18 field

Dipindah dari tabel Status Pekerjaan di `doc/AUDIT-PRD-vs-KODE.md`.

| Area | File / bukti | Perubahan |
|---|---|---|
| Settings admin | commit `feat(admin): lengkapi 18 setting field + ratchet 0` | 18 key di `VALID_KEYS` yang tidak punya field dipulihkan: Security +9 (termasuk `turnstile_required`), Email +5 (`bell_*` 4 + `note_to_customer_max_chars`), Harga +2 (`payment_deadline_hours`, `price_rounding`), Koin +2 (dengan menghapus `continue` di `index.blade.php:28`). Ratchet `SettingsFormCoverageTest` 18 → 0; regresi baru `SettingsRoundTripTest` (simpan per section + group tidak berpindah + tepat satu input per key). Full suite 1085 lulus, 1 skipped |

## 2026-11-21 — Batch auth, order, UI & settings

Dipindah dari tabel Status Pekerjaan + Checklist Agent 2 di `doc/AUDIT-PRD-vs-KODE.md`.

| Area | Commit / bukti | Perubahan | Rujukan audit |
|---|---|---|---|
| Auth | `c40189a` | Batch auth 12/12 dari checklist audit; 70 test auth/registrasi/reset/2FA hijau | — |
| Order | `993a5f4` | Kunci submit ganda bukti bayar denda + spinner | Sisa risiko true-concurrent di catatan production #5 |
| Order | `9ece890` (`a6a8596`, `a6b6535`) | Nomor order global `MER-{4+ digit}` monoton via tabel `order_sequences`: generator global + counter + `OrderSequenceSeeder` idempoten (regex dua format, `insertOrIgnore`, guard tidak menurunkan counter). 6 assertion format diperbarui (`PlaceOrderTest.php:20`, `InvoiceTest.php:20`, `InvoiceNumberTest.php:9` + `:46`, `Uat/CatalogOrderUatTest.php:97`, `Uat/DocComplianceRegressionTest.php:200-202`). `OrderFactory.php:18` ke format `MER-9xxx`. `InvoiceNumberTest.php:26-27` sengaja tidak diubah — uji koeksistensi format lama `MER-XXXX-NNNN` yang tetap valid | Checklist Agent 2 (SELESAI) |
| UI | `594882b` | Cart migrasi ke `x-button` (3 titik tombol); CSS `.cart-go` dihapus (mati), `.cart-x` dipertahankan (dipakai admin); JS tidak disentuh | — |
| Order | `d2efca6`, `9878219` | Order expiry + bell setting: bell baca `payment_deadline_hours` dari setting (bukan angka mati), dikunci test drift 48 jam | — |
| Email | `f2d6285`, `40a9abb`, `4f2428f` | Email notification expire + reject: dua send-site eksplisit (`orders:expire-unpaid` → `OrderStatusChangedNotification`, reject bukti → `PaymentRejectedNotification`); `{{link}}` masuk lewat migration data `2026_11_21_171500`; `payment_rejected` di-skip kalau order sudah `pembayaran_gagal` | Catatan production #10 |
| Seeder | `f23b67d` | `GameSeeder` escape apostrof — `db:seed --class=GameSeeder` hijau, row tersimpan `Mr Love: Queen's Choice` | — |
| Settings | `673ece0` | Restore info "Kurs terakhir diubah" + casing "IP Terban" (regresi dari `928eb77`: controller masih mengirim `$rateLastChange`) | — |
| Settings | `1203f04`, `f80e8bb` | Toggle `notif_admin_bukti_bayar` + coverage; sekalian menutup bug input ganda: key ini dan `pause_customer_emails` dirender dua kali (kontrol khusus + loop generik) | — |
| UI | `a3c9fc2`, `f120a19` | 4 komponen dasar (button/card/input/alert); card punya fallback atribut `header`/`footer` karena workaround Laravel #61992 | — |
| Doc | `e7555c0` | `OPS-DEPLOY.md`: risiko ACL OneDrive (delete-pending + commit race) dan koreksi 30 image fail = environment | — |
| Harga | `bb1b26a` | `fee_shopee_fp` 109 → 2000 disamakan di 4 sumber: `SettingsSeeder`, default `SettingsController`, fallback `ShippingCalculatorService.php:186`, fallback JS `checkout/show.blade.php:381`. Tiga test dikunci ulang (`CheckoutFeeFallbackTest`, `CheckoutFormulaTest`, `SettingsSeederTest`). `fee_co_marketplace` tidak masuk `tagihan_web`, jadi tagihan customer tidak bergeser | Gap lama "default JS 2000 vs server 109" |
| UI | `order-timeline-row.blade.php` (13 Nov 2026) | Komponen riwayat status order sudah ada & dipakai `frontend/order/show.blade.php` — temuan audit lama basi | — |
| Verifikasi data | — | Kueri `product_variants` join `products` `is_active = 1`: **0 baris** varian 0 gram pada produk aktif; 18 varian ber-`weight_gram` NULL semuanya milik produk draft (id 7–8) — menjawab "Belum bisa dipastikan" #6 | — |
| Verifikasi cron | `php artisan schedule:list` | **18 command** terjadwal terdaftar (catatan awal menyebut 4 — keliru); bukti eksekusi 2026-11-21 16:56:59 dari laporan user | — |

## 2026-11-20 — Audit baseline & penutupan P0 uang/barang

Dipindah dari Gap P0 + Rekomendasi #1 di `doc/AUDIT-PRD-vs-KODE.md`.

| Area | File / bukti | Perubahan | Rujukan audit |
|---|---|---|---|
| Audit | `AUDIT-PRD-vs-KODE.md` | Audit pertama PRD v4.18 vs kode: 257 butir diperiksa, 172 terpenuhi (67%); baseline `php artisan test` 1008 tes lulus, 4.329 assertion | — |
| Keputusan | `DEVIASI-PRD.md` | Register keputusan pemilik dipindah ke DEVIASI-PRD agar tidak terpecah dua: A1–A4 arsitektur, D1 diskon RMB, D2 retensi log 3 hari | — |
| P0 #1 | `OrderStatus.php`, `OrderPaymentController.php` | `PembayaranGagal` kini punya satu-satunya jalan keluar: `DanaDikembalikan` — uang yang masuk pada order `slot_sold` bisa diverifikasi lalu direfund | `SlotSoldMoneyPathTest` (4 tes, termasuk bukti koin tidak kembali dua kali) |
| P0 #2 | `OrderPaymentController.php` | Verifikasi dan penolakan bukti ditolak selama order masih punya refund berstatus `requested` — kloter Split Box yang sudah ditutup tidak bisa lagi dikirim barangnya | — |
| P0 #3 | `frontend/order/show.blade.php` | Tenggat `pickup_deadline_at` kini tampil sebagai kartu "Batas Waktu Pelunasan & Pengambilan" beserta sisa hari dan konsekuensi hangus | `PickupDeadlineTest` (2 tes) |

### Lanjutan 26 Nov (batch kedua) — P1 #1/#3/#5/#6/#14/#18 ditutup

| Area | File | Perubahan | Rujukan audit |
|---|---|---|---|
| Refund (P1 #1) | — (verifikasi) | Item-level refund ternyata sudah benar di kode saat re-verifikasi: full refund → `changeStatus(dana_dikembalikan)` dengan reversal tier via side effect status; partial → `UserTierService::uncount` per nominal. Termasuk order terminal `Selesai` | P1 #1 ditandai DITUTUP di AUDIT |
| Snapshot split box (P1 #3) | `CheckoutService`, `OrderItemSnapshot` | `split_role` (`hot`/`normal` dari modifier attributeValues varian, `null` untuk non-split-box) dibekukan di snapshot saat checkout; kolom sudah ada sejak `2026_10_28_155534`, gap-nya tidak pernah ditulis | P1 #3 ditutup; test baru di `SplitBoxFifoSchemaTest` |
| Picker stok (P1 #5) | `SplitBoxPicker::getAvailable` | `max()` satu kloter → `sum()` antar semua kloter terbuka (PRD 49.10) | P1 #5 ditutup |
| Alokasi lintas kloter (P1 #6) | migrasi `2026_11_26_201000` (jembatan `order_item_split_allocations` + backfill), `SplitBoxService`, `OrderItem`, model baru `OrderItemSplitAllocation` | `allocateFifo()` mengisi qty satu item lintas beberapa kloter FIFO; slot/batch pertama tetap di kolom `order_items.split_box_batch_slot_id` (kompatibel tampilan). `releaseSlotsForOrder` & `closeBatchAndRefund` baca jembatan | P1 #6 ditutup; `SplitBoxFifoSchemaTest` ditulis ulang, 49 test Split Box + Refund lulus |
| Share referral (P1 #14) | service baru `Share/ShareReferralService`, `ProductController::show`, `ShareController`, migrasi `2026_11_26_202000` (index unik produk+IP) | PRD 9.5 ditegakkan: koin (`coin_share`, 5) dikredit ke PEMILIK kode `?ref=` saat pengunjung membuka link — 1x per IP unik per link, hanya IP Indonesia bila `share_restrict_id_only`; IP luar tercatat tanpa koin. `ShareController@store` tidak lagi kredit koin ke sharer (jadi pintu redirect ambil link; wiring tombol = domain UI) | P1 #14 ditutup; `ShareReferralTest` (6) + `GeoIpShareTest`/`ShareCoinTest` ditulis ulang |
| Kategori merch (P1 #18) | `MerchCategorySeeder` | Keyword 8 kategori diperluas (shikishi/stand/pendant/plushie/keychain/badge/apparel) agar produk merch umum tidak jatuh ke Other; matching `str_contains` lowercase | P1 #18 ditutup |

Full suite **1124 lulus, 0 gagal, 1 skipped**. Migrasi baru perlu `php artisan migrate`.

### Lanjutan 27 Nov — re-scan tabel utama AUDIT: 4 gap backend non-UI ditutup

| Area | File | Perubahan | Rujukan audit |
|---|---|---|---|
| Berat varian (§13.4) | `Admin/ProductController` | `storeVariant`/`updateVariant` kini menjalankan `enforcePublishRules()` (defense-in-depth — jalur CRUD sudah dijaga validasi `weight_gram` required min:1); produk terbit yang varian-nya tanpa berat/harga turun jadi draft | Tabel utama SEBAGIAN §13.4 ditutup |
| Batas gambar (§13.6) | `ProductFormRequest`, `VariantFormRequest` | Foto utama/varian 6 MB → **1 MB**, deskripsi 10 MB → **2 MB** sesuai PRD | Tabel utama MENYIMPANG §13.6 ditutup |
| Sort harga (§13.7) | `CatalogFilterService::sortByDisplayedPrice()` | Termurah/Termahal kini urut `final_price_bersih` (harga tayang, termasuk ongkir & diskon aktif, varian termurah) — bukan `price_rmb` induk yang 0 untuk produk variable | Tabel utama SEBAGIAN §13.7 ditutup |
| Search kategori (§13.13) | `ProductSearchService` | Pencarian kini ikut membaca nama kategori merch | Tabel utama SEBAGIAN §13.13 backend ditutup (sisa quick-filter harga = domain UI) |

Full suite **1127 lulus, 0 gagal, 1 skipped**.

### Lanjutan 27 Nov (batch UI admin & katalog) — P1 #11/#12/#26/#28/#86/#88/#90/#91/#93/#94

| Area | File | Perubahan | Rujukan audit |
|---|---|---|---|
| Modal konfirmasi (PRD 30) | komponen baru `components/admin/confirm-modal.blade.php` + admin layout; 16 `confirm()` dan 5 `alert()` di 10 view admin diganti `data-confirm`/`adminAlert` | Modal Alpine global (danger/accent per konteks); form bulk dinamis lewat handler sendiri | P1 #28 ditutup |
| WA kontekstual (PRD 18.2) | `Admin/OrderController::waActionFor` + `admin/orders/show` | Tombol WA muncul per status: `sampai_wh_indonesia` → notifikasi barang sampai; `menunggu_pelunasan_pengambilan` → reminder pelunasan. Tanpa no_hp = tombol sembunyi | P1 #11 ditutup |
| Invoice (PRD 18.7) | `frontend/order/invoice.blade.php` | 2 badge mini (Role/State + Tier) di samping nama pembeli + baris Estimasi/Fee Checkout Marketplace | P1 #12 ditutup |
| Bell admin (#26) | `admin/layouts/admin` | Item notifikasi dengan `target_url` kini tautan yang bisa diklik | P1 #26 ditutup |
| Hapus produk (PRD 13.5) | `Admin/ProductController::index` (+withCount), `admin/products/index` | Konfirmasi hapus menyertakan jumlah order yang memakai produk | P1 #86 ditutup |
| Preview deskripsi (PRD 13.6) | `admin/products/form` | Tombol "Lihat Full" → modal full-height dengan scroll; label ukuran 1 MB/2 MB + client-side max ikut PRD | P1 #94 ditutup |
| Urutan Relevansi (PRD 13.7) | `CatalogFilterService::SORTS` + dropdown search | Opsi "Relevansi" eksplisit (urutan standar pencarian) | P1 #91 ditutup |
| Filter Kosong (PRD 13.7) | `CatalogFilterService::apply` + CatalogController/ProductSearchService + dropdown | "Kosong" kini berfungsi: produk aktif stok kosong (single kosong / variable tanpa varian tersedia); visibility dipindah ke service; `whereRaw 1=0` dihapus | P1 #90 ditutup |
| Produk terkait (PRD 13.12) | `ProductController::show` + `product/show` | 6 item random dari game sama, fallback developer sama lintas game; track scroll horizontal | P1 #93 ditutup |
| Kategori merch (PRD 14) | `MerchCategorySeeder` | Nama mengikuti PRD (Standee, Plush; slug lama dipertahankan agar URL/menu tidak rusak) + keyword PRD (shikisi, akrilik, boneka, nui, nuigurumi, gantungan, kaos, jaket, impression wear) | P1 #88 ditutup |

Catatan teknis penting: di pipeline Blade milik Livewire ini, **inline `@php(...)` dan blok `@php...@endphp` TIDAK BOLEH dicampur dalam satu file** — regex pasangan `@php...@endphp` akan menelan konten di antaranya dan merusak kompilasi (sudah terbukti di admin layout & invoice). Gunakan satu bentuk per file.

Full suite **1136 lulus, 0 gagal, 1 skipped**. Regresi: `AdminUiFixTest` (7, baru), `ProductWeightAndSortGuardTest` (+2).

## 2026-12-05 — Pre-order v4: banyak blok banner dalam 1 halaman (umpan pemilik)
- Konsep baru (konfirmasi pemilik): TETAP satu halaman /preorder-baru, tapi isinya
  sekarang BANYAK blok banner. Tiap submit = satu paket lengkap: banner + periode
  mulai–selesai + ketentuan bonus (nominal ¥ & maks item) + tahap minimum pembelian
  (foto bonus + catatan per foto). Banner antar-blok bebas beda atau sama.
- JSON konten naik ke v4 {v:4, blocks:[{banner,start,end,bonus,tiers}]}. Konten v3/v2
  lama otomatis dipetakan jadi satu blok (display maupun saat disimpan ulang).
- Menu admin /office/preorder = DAFTAR blok: thumbnail banner, periode, bonusan,
  dan STATUS yang dihitung dari tanggal berakhirnya — Dijadwalkan (belum mulai),
  Aktif, Selesai (lewat end). Diurut dari end terdekat. Editor dibuka lewat tombol.
- Kartu Publikasi di editor kini menampilkan status saat ini (Terbit/Draf).
- Halaman publik hanya menampilkan blok dalam masa preorder (blok tanpa tanggal =
  selalu aktif); semua blok selesai + halaman terbit = 404.
- Cron preorder:expire kini per-blok: blok lewat end dihapus, fotonya ikut terhapus
  KECUALI masih dipakai blok lain; file preorder/ yang tak dirujuk konten mana pun
  ikut disapu (anti orphan). Semua blok habis = konten dikosongkan (404).
- Editor resources/js/cms-editor.js ditulis ulang untuk daftar blok + build aset.

## 2026-12-05 — Pre-order: tiap banner entri sendiri (simpan/sunting/hapus sendiri), publik tetap 1 halaman
- Konfirmasi pemilik: tiap banner kini = SATU baris database PreorderPage (slug unik
  preorder-XXXX). Simpan dari form "Tambah" = entri baru; sunting = satu banner;
  tombol Hapus per baris (foto ikut dibersihkan kecuali masih dipakai banner lain).
- Publik /preorder-baru tetap SATU halaman: controller mengumpulkan semua entri
  terbit yang dalam masa preorder, diurut dari end terdekat. Tidak ada banner
  aktif = halaman Menyusul (bukan error).
- Cron preorder:expire: entri lewat end dihapus utuh + fotonya; file preorder/
  tak dirujuk entri mana pun ikut disapu.
- Navbar "Pre-order Baru" kini ke /preorder-baru (semula beranda#merch-baru).
- Editor cms-editor.js kembali satu blok per halaman + build aset.
