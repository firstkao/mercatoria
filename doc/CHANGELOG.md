# Changelog Mercatoria

Log perubahan harian. Catat setiap perubahan kode yang signifikan: tanggal, area, file, apa yang berubah, dan alasannya. Keputusan yang *membangkang PRD* tetap dicatat di `doc/DEVIASI-PRD.md` — di sini cukup satu baris penunjuk.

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
