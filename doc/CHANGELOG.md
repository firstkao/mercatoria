# Changelog Mercatoria

Log perubahan harian. Catat setiap perubahan kode yang signifikan: tanggal, area, file, apa yang berubah, dan alasannya. Keputusan yang *membangkang PRD* tetap dicatat di `doc/DEVIASI-PRD.md` — di sini cukup satu baris penunjuk.

## 2026-12-08 (lanjutan) — Audit ronde 21 (bersih)

- Sweep bersih: `Admin/VoucherController` penuh (store/issue/revoke — cabut ditolak untuk voucher terpakai di order, email tak terdaftar dilaporkan tanpa voucher setengah-terbit, kalender valid_from/valid_until; duplikat issue = aksi admin eksplisit), `UserVoucher.isUsable` (status aktif + template aktif + jendela kalender), `Voucher` casts, `CartAbandonmentController` (remind = follow-up tercatat, expire hapus keranjang), `ReportController/DashboardController/StoreController`, profil `purifier.preorder`, `resources/js` + `public/js/admin` (fetch hanya ke endpoint admin tervalidasi server).
- Tanpa perubahan kode.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

## 2026-12-08 (lanjutan) — Audit ronde 20 (bersih)

- Sweep bersih: `config/order_statuses.php`, `config/mercatoria.php`, `config/purifier.php` (profil `preorder` — GrapesJS style di luar inline, `<style>` disanitasi `sanitize_css`; catatan risiko diterima: skema `data:` untuk URI diperlukan img base64 — hanya admin yang menulis konten). Upload admin (`PageAssetController`, `PreorderAssetController`, `GameController`, `HeroSlideController`, `DocumentDesignController`) — nama file acak + ekstensi dari server, mime check berbasis ISI file — SVG menyamar ber-ekstensi `.jpg` pasti ditolak (validasi mengikuti isi, bukan nama), dan saat tayang `mime_content_type` juga mengikuti isi sehingga content-type tak bisa dipalsukan nama file. Role elevation di `UserController::store` hanya `super_admin`; AdminLog di semua mutasi.
- `LogController` — filter parameterized, retensi dikelola `log:purge` (kini + CartReminder, ronde 19).
- Tanpa perubahan kode.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

## 2026-12-08 (lanjutan) — Audit ronde 19

- **`cart_reminders` tumbuh tanpa pembersihan** — 1 baris/user per siklus reminder (default 30 menit) selama barang masih di keranjang, dan tabel tidak pernah dikosongkan (hanya baris < interval reminder yang dibaca). Fix: `log:purge` kini ikut menghapus baris lebih tua dari 1 hari.
- Sweep bersih routing penuh: semua route admin berada dalam group `['auth','auth.session','admin']` (termasuk bukti bayar privat `/office/payment-proofs/*`), array-chain middleware borongan; `ProtectedImageController` — anti `..` + whitelist subfolder + whitelist ekstensi `/storage/*`, bukti bayar khusus admin `Cache-Control: private`, decoy hotlink anti-referer.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Console/Commands/PurgeRetainedLogs.php`.

## 2026-12-08 (lanjutan) — Audit ronde 18

- **Email template: nilai user disuntik mentah ke body HTML** — `EmailTemplateService::replace()` memasukkan `{{nama_user}}`/`{{no_hp}}`/`{{email}}` tanpa escape ke body template dari DB; profil berisi markup ikut mentah ke email. Fix: escape `htmlspecialchars` untuk 3 variabel teks-bebas user pada **body saja** (subject = header teks polos, tidak boleh tampil `&amp;`); variabel sistem (no_order/total/link) mentah by design. Berlaku juga untuk `renderSample` (preview admin).
- Sweep bersih (area belum tersentuh): `OrderStatusChanged` (`ShouldDispatchAfterCommit` + SerializesModels ✓), `SuppressCustomerEmailWhenPaused` (kill-switch 24.5, admin email dikecualikan, signature anti-dobel-catat), `CrawlerVerifier` + `DnsHostResolver` (reverse+forward DNS, AI/social sengaja tak diberi pengecualian ban), `TurnstileService` (recovery path env-first), `SoldCountService` (sync idempotent: exclude Pembayaran Gagal/Dana Dikembalikan, penalti tidak dihitung, refund mengurangi), `OrderTimelineService` (cabang kloter), `ImageOptimizerService`.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Services/Mail/EmailTemplateService.php`.

## 2026-12-08 (lanjutan) — Audit ronde 17

- **Blade XSS sweep penuh (raw `{!! !!}`)** untuk semua raw output di views: semuanya konteks aman (CMS `faq_to_details`/`$legacyHtml` sudah misi `clean_html` saat save; shipping-label lewat `e()`; `$warnIcon` konstanta controller). Hard-hening: `admin/orders/inject.blade.php` — embed JSON ke konteks `<script>` kini semua memakai flag `JSON_HEX_*` (sebelumnya `products`, `coinBalances`, `userVouchers` polos; nama produk/voucher bisa memuat `</script>`).
- Sweep bersih: casts uang (`Order` decimal:2 untuk total/tagihan, `Customer.total_belanja` decimal:2, `Coin.balance` integer), `.env.example` (TURNSTILE lengkap + catatan recovery), notifikasi mail (from dari setting `email_notification`, override template dengan fallback default), `tests/Pest.php` fixture money-path (dokumentasi 62 RMB = 255rb).
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `resources/views/admin/orders/inject.blade.php`.

## 2026-12-08 (lanjutan) — Audit ronde 16 (bersih)

- Sweep penuh: `LatePenaltyService` (denda ceil per hari − delta detik mikro, freeze nominal, markPaid → Pelunasan + restore tier, expireOverdue/markOverMaxDaysPermanent), `InvoiceDataService` (refund per item dari refund_items + fallback refunded_qty, rute pengiriman dari snapshot), `AppServiceProvider` (rate limiter login/register, composer navbar/footer dengan per-request memo, nav cache hydrate-saf), `cartSummary`, `Frontend/OrderController` (invoice/receipt, canAccess owner/admin), struktur middleware global (bootstrap/app.php: bot → IP-ban → track → protect → activity, dengan priority) dan penempatan `EnforceCustomerState` (cart/checkout + katalog via AllowCrawlerOrAuth).
- Jadwal cron dicek SATU-SATU terhadap daftar 26 command: semua terjadwal kecuali yang memang manual (ImportIndonesiaRegions, AuditRegionNames, SyncSoldCount, storage:cleanup-orphans mingguan).
- Tanpa perubahan kode.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

## 2026-12-08 (lanjutan) — Audit ronde 15

- **BUG tutup kloter × refund parsial**: `closeBatchAndRefund` memanggil `requestFull(tagihan penuh)`; order yang pernah direfund parsial punya sisa refundable < tagihan → cap menolak → `ValidationException` merollback SELURUH penutupan kloter. Fix: tangkap per-order, hitung `needAdmin` + bell, kloter tetap tertutup. Test baru.
- Sweep bersih: `helpers.php` (`get_real_ip` anti-spoof dua lapis — REMOTE_ADDR publik dipercaya, header XFF hanya di belakang proxy; `clean_html` HTMLPurifier + sanitize_css anti `@import`/`expression`/`javascript:`), `SplitBoxManager` admin (semua aksi `authorizeAdmin` + scope produk), `RefundController` (pre-check cap + guard in-lock kini berlapis), `EnforceIpBlacklist`/`DetectBotCrawler`/`NormalizeAmpQuery`/`ProtectImages`, `UploadPaymentRequest`, `LoginRequest`.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Services/SplitBox/SplitBoxService.php`, `tests/Feature/RefundTest.php`, `app/Services/Seo/Ga4EventService.php`.

## 2026-12-08 (lanjutan) — Audit ronde 14

- Event GA4 `share_reward_skipped_unverified` (baru ronde “belum verif”) terlupa di TAXONOMY — daftar itu dokumentasi + guard typo; daftarkan supaya tak dituduh typo di audit berikutnya (jalur web tidak difilter, jadi ini konsistensi dokumentasi).
- Sweep bersih: middleware auth/security (`EnforceIpBlacklist` — banned IP cuma boleh beranda/login/logout, termasuk jalur daftar Sócio ikut terblokir; DetectBotCrawler + reverse-DNS; NormalizeAmpQuery untuk link verifikasi ter-copy dari log email; ProtectImages header), `UploadPaymentRequest` (1 MB JPG/PNG), `PaymentProofService` (upload dengan lock order, nama file dari no_order bukan input user; file yang lolos race jadi orphan ditangani sweep), `LoginRequest` (lockout per email+IP, spammer block + catat IP), GA4 MeasurementProtocol whitelist cron.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Services/Seo/Ga4EventService.php`.

## 2026-12-08 (lanjutan) — Audit ronde 13 (bersih)

- Sweep inti: `OrderStatusService::changeStatus` (transaksi + row lock + gate status dari DB, timer pickup/payment_deadline/hangus_at, timeline satu-pintu) + `applySideEffects` (forfeit/ganti status, pelepasan slot TIDAK saat Hangus, count tier idempotent, uncount refund full/partial — dipastikan tidak dobel-hitung karena hanya satu jalur yang jalan), `recordSettlementOnCompletion` (idempoten, hanya DP), pipa koin referral (semua guard `isResellerOrder` utuh).
- `Admin/ProductController` store/update/enforcePublishRules/duplicate/split-clone: transaksi tunggal, draft auto bila tak layak terbit, variable dipaksa harga di varian, slug unik ✓.
- FIFO koin (`coin:expire`): by design, deduct = min(lot, saldo), dedup `lot:{id}` — tidak diubah (keputusan pemilik).
- TagController (slug unik + tag terpakai tidak bisa dihapus), HomeController, MerchCategoryService (stoplist game + kata pengisi), notifikasi bell services ✓.
- Fix kosmetik: docblock `priceBounds` (karakter nyasar).
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Http/Controllers/Frontend/CatalogController.php`.

## 2026-12-08 (lanjutan) — Audit ronde 12

- **FIX kecil**: `payments:purge-proofs` menghapus file bukti untuk order terminal tapi meninggalkan `file_path` menunjuk file yang sudah tidak ada → “Lihat Bukti” di detail order = tautan mati 404. Kini kolom ikut dinolkan setelah unlink; view memakai `filled(file_path)` jadi tampil “—”. Test diperluas.
- Sweep bersih: `ProtectedImageController` (anti path traversal: basename, blok `..` pasca-normalisasi backslash, whitelist folder, regex ekstensi), `CleanupOrphanStorage` (default pindah ke orphan-backup/, bukan hapus; refs dipetakan dari 7 tabel + scan src di HTML CMS), `ExpirePreorderPage` (hapus entri lewat tanggal + foto yang tak dipakai entri lain), `PurgeOldNotifications`/`PurgeExpiredSpammerIps`, `UpdateUserState` (Sócio tetap di-skip), `syncVariants` admin (SKU unik, split box seragam dicek post-transaction), `bulkStatus` admin (per-order transaksional, skip tanpa rollback massal), `EmailTemplateService` (preview memakai data sampel statis — tidak ada injeksi dari data user ke halaman admin).
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Console/Commands/PurgePaymentProofs.php`, `tests/Feature/PaymentProofCleanupTest.php`.

## 2026-12-08 (lanjutan) — Audit ronde 11: guard pending refund di dalam lock + tutup kloter anti-gagal-total

- **BUG (check-then-act)**: `RefundService::request()` membuat baris `requested` tanpa guard di dalam lock — dua admin yang mengklik requestFull/Partial serentak (atau jalur tutup kloter yang memanggil `requestFull` langsung) bisa membuat **dua refund pending untuk satu order**, yang nantinya bikin `complete()` kedua melempar transisi tidak sah (500) walau uang masih dicekong cap. Fix: guard `blockedReason` kini SAH di dalam `request()` (pending exists / sudah Dana Dikembalikan / belum ada pembayaran terverifikasi) — paritas dengan `refundItems()`.
- **`SplitBoxService::closeBatchAndRefund`** kini melompati order yang sudah punya refund pending (dihitung `needAdmin` + bell) dan order yang sudah Dana Dikembalikan (senyap) — tutup kloter tidak lagi bisa gagal total karena satu order dobel-request; kloter tetap tertutup, refund customer berjalan di jalurnya.
- Test baru: guard pending di dalam lock + closeBatch melompati order ber-refund-pending (kloter tetap cancelled, tanpa refund dobel).
- Sweep bersih: ProtectedImageController (path traversal: basename, blok `..` pasca normalisasi backslash, whitelist folder, regex ekstensi; payment-proofs tetap admin-only), CheckSplitBoxBatches (dedup bell harian), penutup kloter (batch lock + status re-cek), request()/cap di dalam lock.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Services/Payment/RefundService.php`, `app/Services/SplitBox/SplitBoxService.php`, `tests/Feature/RefundTest.php`.

## 2026-12-08 (lanjutan) — Audit ronde 10 (ronde bersih)

Sweep lifecycle uang & timer + pipa koin/referral:

- `ExpireUnpaidOrders` (Pembayaran Gagal + email), `ExpireUnclaimedOrders` (Hangus + bell), `ExpirePenalties` (kembali Hangus → Hangus Permanen; transisi `Hangus→HangusPermanen` legal di state machine), `RecheckUnblockGrace` (grace gagal → Blocked + identitas terkunci). **Fix kecil**: re-block dari grace sekarang juga mengisi `banned_at` (paritas jalur blokir lain).
- `RefundService` penuh: lock baris order + cap uang di dalam transaksi, DP kredit sisa dulu, share diskon proporsional FP, hangus koin/voucher partial via `DiscountForfeitureService` (idempoten, slot_sold = return) — tanpa temuan.
- `OrderStatusService` pipa koin: referee/referrer/completion diguard `isResellerOrder` (jurnal + status non-none) ✓ tetap terkunci.
- Admin search/notification/order-status (ubah tanggal + status), InjectOrder clamp, claim voucher publik (tanpa kuota = by design), 2FA OTP (hash_equals + 5 percobaan) ✓.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Console/Commands/RecheckUnblockGrace.php`.

## 2026-12-08 (lanjutan) — Audit ronde 9: pencarian nama game persis

- **BUG pencarian**: keyword yang PERSIS sama dengan nama game (mis. `Arknights: Endfield`) membuat `game_id` di-AND-kan dengan deep-LIKE — produk game itu yang namanya tidak mengandung kata kunci ikut hilang (hasil nol untuk pencarian paling natural). Fix: deep-LIKE **OR** `game_id` (audit r9), produk game lain tetap tidak bocor.
- Test baru: exact game-name search mengembalikan semua produk game tsb.
- Sweep bersih: `ShippingCalculatorService` (sumber tunggal harga: ongkir 3 komponen, CEILING sekali, kerah diskon reseller < profit, fee QRIS, max koin 5%) — semua komponen konsisten; voucher claim/resolve/markUsed (lock + where status=active); katalog (visible + filter), Page CMS (`clean_html`), PageAsset upload (mimes+6MB), HeroSlide/Game upload, CartAbandonment, cart reminder, NotifyExpiringCoins (dedup per H-30/7/1), SyncSoldCount, sort admin (whitelist kolom+arah), timezone WIB global (checkin streak & cron konsisten).
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Services/Product/ProductSearchService.php`, `tests/Feature/ProductSearchTest.php`.

## 2026-12-08 (lanjutan) — Audit ronde 8

Sweep katalog/search/filter, voucher issue/revoke, paymen admin verify/reject, dashboard & report, dan routing publik:

- **Forever Delete hanya untuk identitasBlocked** — `UserController@foreverDelete` tadi cocokkan email ke tabel spammers TANPA status; sejak strike purge (ronde 6) ada baris *watchlist* yang tidak memblokir apa pun, jadi bukan dasar penghapusan permanen. Kini wajib `status = blocked`.
- **Anchor no-HP strike purge dinormalisasi** (`normalize_phone`) sebelum/disimpan ke spammers — baris user DB lama berformat 08xx tetap cocok dengan gerbang register yang membandingkan nomor ternormalisasi; fixture test ikut 62xxx.
- Klarifikasi status (tanpa perubahan kode): `/reseller` marketing dRender untuk guest memang disengaja (pintu pendaftaran), gerbang wajib-akun tetap untuk katalog/game/CMS/preorder.
- Kena cek & bersih: SoldCountService (excluded statuses + penalty exclude + refund qty), CatalogFilterService sort harga (CASE portable), ProductSearchService (escape LIKE, matched game scope), VoucherController issue/revoke, OrderPaymentController verify/reject (pendingRefund guard, PesananGagal, tolak ganda skip), EnforceCustomerState (socio selalu state MVP ≠ blocked), Dashboard/Report aggregates, sitemap/robots, anti-hotlink proof path.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Http/Controllers/Admin/UserController.php`, `app/Console/Commands/PurgeInactiveResellers.php`, `tests/Feature/ResellerPurgeStrikeTest.php`.

## 2026-12-08 (lanjutan) — “Belum verif = tidak bisa ngapa-ngapain”: benefit koin di-tahan sampai verifikasi

Klarifikasi pemilik: pending Sócio = akun yang belum verifikasi email; aktif otomatis begitu email terverifikasi (tanpa ACC). Pemilik wanti-wanti: sebelum verifikasi, isinya hanya dashboard/profil. Gerbang checkout untuk SEMUA akun belum-verif sudah ada (`EnsureCheckoutReady`); lubang yang masih bocor kini ditutup:

- **Keranjang socio pending** ditolak (`CartController@store`) — pesan “Verifikasi email dulu — Sócio baru aktif setelah email terverifikasi”. Buyer belum-verif tetap boleh mengisi keranjang; yang menahan mereka di checkout tetap gerbang email.
- **Absen harian** untuk akun belum-verif ditolak (`CheckInController`) — koin harian baru mengalir setelah verifikasi.
- **Koin share** tidak diberikan ke pemilik ref yang belum terverifikasi (`ShareReferralService`) — klik tetap tercatat untuk analitik; setelah verifikasi, klik berikutnya mengalir normal.
- Test baru `UnverifiedBenefitTest` (absen ditolak; owner unverified tanpa koin → setelah verify dapat) + keranjang socio pending di `ResellerTest`.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Http/Controllers/Frontend/CartController.php`, `app/Http/Controllers/Frontend/CheckInController.php`, `app/Services/Share/ShareReferralService.php`, `tests/Feature/UnverifiedBenefitTest.php`, `tests/Feature/ResellerTest.php`.

## 2026-12-08 (lanjutan) — Audit ronde 7: lubang split box & gate benefit Sócio “aktif-saja”

Sweep katalog/cart/checkout menemukan pola konsisten: hampir semua gate “Sócio tidak boleh X” tadi dicek dengan `reseller_status = 'aktif'` saja, padahal keputusan v4.21 benefit buyer mati untuk SEMUA status non-none. Konsekuensi konkret yang bocor: **Sócio pending masih melihat picker Split Box** di halaman produk dan **bisa ikut split box via Livewire langsung** (jadi kotak program, padahal PRD: tanpa split box), plus checkout pending masih bisa mencoba DP/koin/voucher lewat request.

- Model baru `Customer::isSocio()` — pending/aktif/ditangguhkan semuanya; harga khusus TETAP aktif-only (`isResellerAktif`, kalkulator diskon) — tidak diubah.
- **Split box**: `SplitBoxPicker::addToCart` kini menolak semua Socio (pagar server); UI picker disembunyikan untuk semua non-none (`product/show.blade.php`, flag kini `isSocio`).
- **Checkout**: koin/voucher/ditolak + DP ditolak + slider split box dilewati untuk semua non-none — `CheckoutService` (2 titik), `CheckoutController` (isReseller/needsDob), `EnsureCheckoutReady` (gerbang tgl lahir), `CheckoutRequest` (validasi koin/voucher/dp).
- Jurnal tier TIDAK diubah: order dari socio pending masih dijurnal jalur MVP (merek belum aktif); hanya benefit/regulasi yang dinegaskan.
- Test baru: pending picker hidung ditolak + checkout dp/koin ditolak; test share-aktif existing tetap.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Models/Customer.php`, `app/Services/Cart/CheckoutService.php`, `app/Http/Controllers/Frontend/CheckoutController.php`, `app/Http/Controllers/Frontend/ProductController.php`, `app/Http/Middleware/EnsureCheckoutReady.php`, `app/Http/Requests/Frontend/CheckoutRequest.php`, `app/Livewire/SplitBoxPicker.php`, `resources/views/frontend/product/show.blade.php`, `tests/Feature/ResellerTest.php`.

## 2026-12-08 (lanjutan) — Audit ronde 6

- **BUG (inter-mekanisme purge-strike)**: kolom `unblock_count` tadi dipakai ulang sebagai hitungan purge — padahal itu angka “buka-blokir admin” (PRD 10.4, `isPermanent` ≥ 2). Unblok admin pada baris watchlist bisa memicu block permanen sebelum 3x purge sungguhan. **Fix**: kolom baru `spammers.purge_strikes` (migration `2026_12_08_110000_add_purge_strikes_to_spammers`), purge command memakainya (`Spammer::MAX_PURGE_STRIKES = 3`), dan **unblock admin me-reset `purge_strikes` ke 0** — keputusan admin dihormati, strike berikutnya mulai dari 1.
- **Gift admin pada Sócio ditolak**: `CustomerRankController@gift` menolak penerima berstatus non-`none` — koin gift hanya jadi saldo yang halamannya digate `denyResellerFeature` (tidak bisa dilihat/dipakai).
- `Admin/ResellerController@index`: fallback `reseller_purge_days` masih 30 → 14.
- routes/console.php: komentar purge diperbarui (30 → 14 + strike 3x).
- Test baru `ResellerPurgeStrikeTest`: 4 kasus (watchlist → blocked di strike ke-3, rotasi email via no HP, reset unblock admin, baris blocked lama TIDAK ditimpa), plus purge test lama diremu sesuai jendela 14 (H-7 = hari ke-7).
- Sweep modul yang jarang tersentuh (Spammer/CustomerRank/CheckIn/Search/Turnstile/CrawlerVerifier/UpdateCustomerTier/UserTierService/SplitBox): tanpa temuan baru selain yang diperbaiki di atas.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `database/migrations/2026_12_08_110000_add_purge_strikes_to_spammers.php`, `app/Models/Spammer.php`, `app/Console/Commands/PurgeInactiveResellers.php`, `app/Http/Controllers/Admin/SpammerController.php`, `app/Http/Controllers/Admin/CustomerRankController.php`, `app/Http/Controllers/Admin/ResellerController.php`, `routes/console.php`, `tests/Feature/ResellerPurgeStrikeTest.php`, `tests/Feature/ResellerTest.php`.

## 2026-12-08 (lanjutan) — Tangga tier Sócio final: Classic identitas 0%, Silver 500 rb

Keputusan pemilik 8 Des 2026 (jawaban atas pertanyaan refund di first purchase):

- **Sócio Classic = identitas otomatis semua Sócio sejak daftar, diskon 0%** — tanpa syarat belanja; tujuannya hanya memaksa order pertama.
- **Silver otomatis begitu window mencapai 500 rb** — order pertama yang masuk "Sedang Diproses" sudah naik tier (trigger count reseller yang sudah ada); ambang Silver 1 jt → **500 rb**. Gold 2 jt / Platinum 5 jt tetap.
- **Refund yang menyusutkan window di bawah 500 rb → kembali Classic (0%)**, sampai window balik — naik/turun otomatis ala window; **tanpa error** dan **tanpa penghapusan** (purge hanya akun yang belum pernah punya order).
- `applyResellerTier` kini minimal Classic (window 0 pun ber-tier); tipe kembalian tetap `( ) string|null` untuk pending/ditangguhkan.
- Setting lama disesuaikan oleh migration `2026_12_08_104500_update_reseller_tier_defaults_setting` (classic_threshold→0, classic_diskon→0, silver_threshold→500000); seeder + ensureDefaultSettings ikut default baru.
- Tabel tangga `_reseller` landings + PRD §52.2 (tabel & revisi bullet) diperbarui.
- Test di-remap: window 3 jt = Gold; refund full = kembali Classic (bukan null); kasus 499999/500001 = Classic 0% → Silver 2%.
- **Test belum dieksekusi**: `composer test` + `composer analyse` wajib.

**Deploy:** `app/Services/User/ResellerService.php`, `app/Http/Controllers/Frontend/ResellerController.php`, `database/seeders/SettingsSeeder.php`, `app/Http/Controllers/Admin/SettingsController.php`, `database/migrations/2026_12_08_104500_update_reseller_tier_defaults_setting.php`, `resources/views/frontend/reseller/show.blade.php`, `tests/Feature/ResellerTest.php`, `doc/PRD Mercatoria v4.18.html`.

## 2026-12-08 (lanjutan) — Anti-manfaat-web: purge reseller 3x = spammer permanen + default purge 14 hari

Keputusan pemilik 8 Des 2026:

- **Setiap purge reseller dihitung** (PurgeInactiveResellers): identitas (email OR no HP — ganti email tidak lolos) mendapat strike; **3x purge → Spammer permanen** (`reason = no_purchase_3x`, `status = blocked`) — tidak bisa register/login lagi dengan identitas itu. Baris watchlist dibuat di strike pertama; hitungan pakai `unblock_count` (durasi kecobabohan), semuanya di DB (bukan cache) supaya tiga kejadian yang berjarak berminggu-minggu tetap terhitung; bell admin saat permanen.
- **Default purge 30 → 14 hari** (pemilik: 30 kelamaan) — SettingsSeeder, ensureDefaultSettings, fallback command, PRD §52, dan teks di `/reseller`.
- **Sócio tanpa kuota view** (explicit): `UserStateService::isViewLimited()` mengembalikan `false` untuk semua status sócio non-`none` — fitur kuota-view buyer tidak pernah berlaku untuk mereka (recordView short-circuit ikut).
- **Tier Sócio vs tier pelanggan = sistem terpisah** ditegaskan di PRD §52.2: kolom, setting, jurnal order, dan reward masing-masing tidak saling menyentuh.
- **Test belum dieksekusi** (PHP tak tersedia): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Console/Commands/PurgeInactiveResellers.php`, `app/Services/User/UserStateService.php`, `database/seeders/SettingsSeeder.php`, `app/Http/Controllers/Admin/SettingsController.php`, `resources/views/frontend/reseller/show.blade.php`, `doc/PRD Mercatoria v4.18.html`.

## 2026-12-08 (lanjutan) — Sócio bukan Crush: akun reseller jadi customer + tier Classic sejak daftar

Klarifikasi pemilik: reseller beda alur — bukan mesin state buyer; status mereka (verif atau belum) adalah **Classic**.

- **`storeDaftar`**: role langsung `customer` (bukan `crush`) dan `current_state = 'MVP'`, tier tetap `classic` — menghilangkan kuota view 10x, countdown auto-delete, dan simbol Crush untuk akun Sócio.
- **`VerifyEmailController`**: Sócio pending yang masih ber-rol crush (sisa sebelum aturan ini) dinaikkan ke `customer` saat verifikasi; tanpa row Crush baru.
- **`user:update-state`**: Sócio (semua status non-`none`) dikeluarkan dari mesin MVP→Ex→ONS→Blocked — tanpa guard ini Sócio bisa “diblokir katalog” hanya karena tidak berganti pembeli.
- **Test**: ekspektasi role daftar Sócio diperbarui (`customer`); test verifikasi tak lagi memaksakan role crush.
- **Test belum dieksekusi** (PHP tak tersedia): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Http/Controllers/Frontend/ResellerController.php`, `app/Http/Controllers/Auth/VerifyEmailController.php`, `app/Console/Commands/UpdateUserState.php`, `tests/Feature/ResellerTest.php`.

## 2026-12-08 (lanjutan) — Audit run-5: purge Crush bisa menghapus Sócio aktif diam-diam

Sapuan: auth request (lockout/reset), katalog/home/search + filter, PaymentMethod/Page/Notification/Log admin, ImageOptimizer, EmailTemplateService, ProtectImages, RegisterRequest/ResellerRegisterRequest.

- **FIX — `user:purge-crush` bisa menghapus Sócio aktif**: akun Sócio tetap `role = crush`; purge Crush (30 hari sejak verifikasi email, jam berbeda dari purge reseller) tidak tahu soal Sócio — skenario: Sócio ditangguhkan lama, diaktifkan ulang admin (`reseller_acc_at` di-reset, jatah purge reseller 30 hari mulai lagi), malam itu juga purge crush menghapus akunnya tanpa H-7 Sócio. Kini query notif + delete mengecualikan user dengan customer `reseller_status` non-`none` (di luar transaksi dan dalam re-check terkunci).
- Bersih: RegisterRequest (buyer protection + pesan identitas seragam + anti-switch), ResellerRegisterRequest (inherit tanpa tgl_lahir/referral), LoginRequest (lockout 2 lapis + clear on success), katalog & home & search (parameterized ORDER BY, visible scope), filter service (binding aman), PaymentMethod admin (guard dipakai order), Page CMS (clean_html), Log export admin, ProtectImages, GA4 MP (fire-forget).
- **Test belum dieksekusi** (PHP tak tersedia): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Console/Commands/PurgeCrushAccounts.php`.

## 2026-12-08 (lanjutan) — Sócio wajib akun terpisah: jalur konversi “satu klik” dibongkar (D13)

Keputusan pemilik 8 Des 2026 (revisi): buyer yang sudah punya akun **tidak boleh mengonversi akunnya** jadi Sócio — program Sócio wajib akun terpisah dengan email yang berbeda dari akun buyer. Ini memangkas dari akar kelas bug “eks-buyer jadi Sócio” (koin ultah/anniversary/share/referral yang nyangkut).

- **`ResellerController::apply()`** tidak lagi membuat `pending` dari akun yang sudah login — hanya memberi pesan: logout dulu, daftar lewat form `/reseller` dengan email berbeda. Route tetap hidup untuk menjawab tautan lama.
- **`/reseller`**: CTA “DAFTAR JADI SÓCIO” (form POST) untuk buyer yang login diganti pesan + tombol *Logout & Daftar Sócio*; tulisan “Masuk & ajukan satu klik” untuk tamu diganti info akun terpisah.
- **Koin referral & koin order-selesai disekat untuk semua status Sócio** (pipa ke-4, temuan audit run-4): koin referral 3.000 tidak diberikan ke referrer Sócio; guard `isResellerOrder` diperketat dari hanya `aktif` menjadi semua status non-`none` (pending/aktif/ditangguhkan) — menutup Sócio pending yang membayar order-nya sebagai buyer biasa.
- **Penjelasan**: `?ref=` dibaca global di semua URL (cookie atribusi 30 hari + param di register), jadi meski tombol share disembunyikan, Sócio masih bisa mengetik link manual — guard server tetap diperlukan.
- **PRD §52 Amandemen & §52.1 disesuaikan + deviasi D13** dicatat.
- **Test**: dua test konversi diganti menjadi test penolakan konversi + informasi Sócio aktif; 2 test koin baru di `CoinEarnTest`.
- **Test belum dieksekusi** (PHP tak tersedia): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Http/Controllers/Frontend/ResellerController.php`, `app/Services/Order/OrderStatusService.php`, `resources/views/frontend/reseller/show.blade.php`, `tests/Feature/ResellerTest.php`, `tests/Feature/CoinEarnTest.php`, `doc/PRD Mercatoria v4.18.html`, `doc/DEVIASI-PRD.md`.

## 2026-12-08 (lanjutan) — Audit run-4: 2 pipa koin terakhir Sócio ditutup

Sapuan ke Admin ProductController (pricing/varian/bulk), OrderPaymentController & SplitBoxBatchController, profil koin/voucher, auth (2FA/logout), TrackVisitor, CoinWalletService, NotifyExpiringCoins.

- **REFERRER — koin referral 3.000**: referrer yang sudah jadi Sócio (pending/aktif/ditangguhkan) tetap dapat bonus saat referee selesaikan order pertama — pipa ke-4 yang lupa dari kebijakan “Sócio murni harga, semua benefit buyer mati”. ditutup: `creditReferrerFirstOrder` guard status non-`none` di referrer.
- **REFEREE & KOIN ORDER SELESAI (1%)**: guard lama (`isResellerOrder`) hanya menangkap status `aktif` atau order berjurnal reseller — Sócio **pending** yang membayar order-nya sebagai buyer biasa masih mendapat koin 1.000 (referee) & koin 1% saat order selesai. Guard diperketat ke semua status non-`none` (v4.21).
- **Test**: 2 regression dalam `CoinEarnTest` (referrer Sócio 0 koin; koin order-selesai mati untuk Sócio pending).
- Area lain bersih: ProductController jinjing penuh (sync variants/attributes/SKU unik, bulk, enforcePublishRules, splitBox uniform guard, duplikat/preview), guard refund-pending di verifikasi pembayaran, closeRefund dobel kloter, profil Sócio (koin/wallet/undang ditolak seragam), klaim voucher publik idempoten, 2FA + session regen, TrackVisitor, CoinWalletService (lock + saldo cek), NotifyExpiringCoins.
- **Test belum dieksekusi** (PHP tak tersedia): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Services/Order/OrderStatusService.php`, `tests/Feature/CoinEarnTest.php`.

## 2026-12-08 (lanjutan) — Audit run-3: aktivasi Sócio di verifikasi-email manual admin + cron kedaluwarsa voucher

Sapuan lanjutan: profil/koin, cart/checkout sisa, voucher admin, user admin, laporan, dashboard, search/filter, state middleware, ga4 server-side, SplitBoxManager.

- **FIX — Verifikasi email manual oleh admin tidak mengaktifkan Sócio pending**: `UserController::forceVerifyEmail` hanya menandai email; jalur verifikasi sendiri (`VerifyEmailController`) memanggil `activateOnVerifiedEmail`, jalur admin tidak — Sócio pending yang dibantu admin diam terus sampai dia membuka `/reseller` sendiri. Kini admin path memanggil aktivasi + mengirim bell yang sama.
- **FIX — Tidak ada jalur EXPIRED voucher**: tidak ada satu pun cron/transisi yang menandai `user_vouchers` ACTIVE → EXPIRED saat `expires_at` lewat. Checkout aman lewat `isUsable()`, tapi statistik admin “voucher kedaluwarsa” selalu 0 dan voucher kadaluarsa masih muncul di daftar user. Cron baru `vouchers:expire` harian 08:15 WIB + test `VoucherExpiryTest`.
- Area lain bersih: CheckoutController (summary/voucher validator), CartController (bundle delete/owner guard), frontend OrderController (owner guard + invoice log), VoucherController admin (issue per email + revoke guard), UserController (bulk delete guard role/order), DashboardController & ReportController (semantik uang masuk/piutang/hangus), EnforceCustomerState, SearchController
dll.
- **Test belum dieksekusi** (PHP tak tersedia): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Http/Controllers/Admin/UserController.php`, `app/Console/Commands/ExpireVouchers.php` (baru), `routes/console.php`, `tests/Feature/VoucherExpiryTest.php` (baru).

## 2026-12-08 (lanjutan) — 3 temuan low ditutup + share khusus Sócio digilir total

Arah pemilik (“gas fix semuanya”) + penetapan alumni: detail produk untuk login reseller tidak boleh menampilkan kolom share & tulisan koin sama sekali.

- **Detail produk untuk Sócio**: kolom share (judul, tulisan “Bagikan & dapatkan +5 koin”, tombol Salin/WhatsApp/Facebook/X/Threads) **tidak dirender sama sekali**; share URL juga dibersihkan dari `?ref`. Halaman referral (`/profile/undang`) sudah lebih dulu menolak Sócio lewat `denyResellerFeature`.
- **Inject order lama**: koin di-clamp ke sisa subtotal setelah diskon manual + voucher — dulu di-cap subtotal penuh, sehingga kombinasi diskon bisa mendebit koin lebih besar dari keuntungan yang benar-benar didapat user.
- **Update opsi pembayaran**: metode yang usai dinonaktifkan admin kini ditolak (paritas dengan guard saat buat order).
- **Gerbang login jadi satu pintu** untuk semua halaman publik: katalog, game, halaman CMS (FAQ,dll), dan `preorder-baru` — manusia tanpa login dilarang keras lihat-lihat dan dipantulkan ke login; bot terverifikasi (DNS) tetap boleh untuk SEO (PRD 7.2/8.8).
- **Test belum dieksekusi** (PHP tak tersedia): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Services/Cart/CheckoutService.php`, `app/Http/Controllers/Admin/InjectOrderController.php`, `app/Http/Controllers/Frontend/PublicSlugController.php`.

## 2026-12-08 (lanjutan) — Audit run-2: 1 bug kritis share + blok Sócio pakai share link

Audit menyeluruh pasca-rangkaian Sócio (cron, refund, inject, checkout, auth, kurasi, bot, admin).

- **BUG KRITIS ditemukan & diperbaiki** — `ShareReferralService::track()`: variabel `$ownerIsReseller` TIDAK dimasukkan ke daftar `use (...)` closure transaksi → PHP membacanya sebagai variabel tak-terdefinisi (falsy) dan guard koin-share untuk Sócio **tak pernah jalan**; Sócio masih menerima koin share. Diperbaiki: `$ownerIsReseller` ikut di-use. (Test guard-nya sudah ada, tetapi suite belum dieksekusi di sesi ini — bug ini persis dibuktikan oleh test itu.)
- **Sócio tidak bisa MEMAKAI share link** (arah baru pemilik; sebelumnya cuma koin pemilik-kode yang dimatikan): blok “Bagikan Produk Ini” disembunyikan di detail produk + share URL tanpa `?ref`, dan POST `/share` untuk status non-`none` ditolak dengan pesan jelas (payar UI + payar server). Test baru di `ResellerTest`.
- **Komentar `PurgeRetainedLogs` dikoreksi**: default `log_retention_days` = 3 hari itu deviasi **D2** (keputusan pemilik), bukan PRD 39.7 “30 hari” — komentar dulu salah mengklaim PRD; kode tidak diubah.
- **Temuan low yang dilaporkan, tidak diubah**: (a) inject order bisa mendebit koin sedikit lebih besar dari geometri diskon yang tersisa (koin di-cap subtotal, tidak dikurangi diskon manual/voucher dulu — admin-only, dampak kecil); (b) `updatePaymentOptions` tidak menolak metode yang usai dinonaktifkan admin (baru ditolak saat buat order); (c) halaman CMS & preorder-baru masih terbaca tanpa login (promo/informasi) — perlu konfirmasi pemilik bila mau diseragamkan di balik dinding login.
- Area yang diperiksa dan bersih: semua cron pasif (purge reseller/crush/spammer, expire order/penalty/preorder, cart reminder, sold_count sync, cooldown share cap, absen & koin), CheckoutService/CheckoutRequest (koin 5% cap, voucher single-use, Sócio dipaksa FP), RefundService/RefundController (cap anti dobel-payout), InjectOrder, OrderStatusController, UserStateService (kuota view Crush), AllowCrawlerOrAuth + CrawlerVerifier + gate game-page.
- **Test belum dieksekusi** (PHP tak tersedia): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Services/Share/ShareReferralService.php`, `app/Http/Controllers/Frontend/ShareController.php`, `resources/views/frontend/product/show.blade.php`, `app/Console/Commands/PurgeRetainedLogs.php`, `tests/Feature/ResellerTest.php`.

## 2026-12-08 (lanjutan) — Sócio: badge admin “punya reseller” + migrasi pembersih setting lama

Konfirmasi pemilik 8 Des: dashboard/katalog/detail/cart/checkout/pay reseller **tetap satu pipa dengan buyer** (sudah begitu — harga otomatis per tier lewat kalkulator), form daftar Sócio tetap halaman sendiri, admin cukup ditandai bahwa pesanan milik reseller.

- **Komponen `x-reseller-pill`** (warna tier konsisten admin/reseller): `Sócio Classic/Silver/Gold/Platinum` untuk aktif, `Sócio · pending`, `Sócio · ditangguhkan`; status `none` tidak merender apa pun.
- **Pill ditempel di**: baris daftar pesanan admin, header Pelanggan di detail order, dan kolom order di Progress Item — admin langsung tahu “oh ini punya reseller”.
- **Eager load anti N+1**: `OrderController::index` + `show` dengan `user.customer`, `ProgressItemController::index` dengan `user.customer`.
- **Migra `2026_12_08_102100_prune_legacy_reseller_tier_settings`**: hapus otomatis 6 baris setting `reseller_t1..t3` sisa v4.20 di DB yang sudah jalan (biar `/office/settings` tetap tersavable tanpa sampah; aman untuk DB fresh — barisnya tidak pernah ada).
- **Test belum dieksekusi** (PHP tak tersedia di sesi ini): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `resources/views/components/reseller-pill.blade.php` (file baru), `app/Http/Controllers/Admin/OrderController.php`, `app/Http/Controllers/Admin/ProgressItemController.php`, `resources/views/admin/orders/index.blade.php`, `resources/views/admin/orders/show.blade.php`, `resources/views/admin/progress-item/index.blade.php`, `database/migrations/2026_12_08_102100_prune_legacy_reseller_tier_settings.php`.

## 2026-12-08 (lanjutan) — Sócio v4.21: tangga tier baru Classic → Silver → Gold → Platinum

Keputusan pemilik (8 Des 2026): Sócio masuk di **Classic** (min belanja 500 rb), lalu Silver → Gold → Platinum; mitra hanya dapat **11% per produk**, jadi diskon tier dibuat konservatif — semua angka tetap bisa diubah di `/office/settings`.

- **Tangga baru** (`ResellerService::TIER_LADDER`): Classic ≥ 500 rb → **1%**, Silver ≥ 1 jt → **2%**, Gold ≥ 2 jt → **3%**, Platinum ≥ 5 jt → **5%** (inklusif `≥`; belum 500 rb = tanpa tier/diskon). Ambang Silver ke atas mengikuti ambang tier MVP (1/2/5 jt).
- **Kolom `customers.reseller_tier` berubah nilai**: `r1/r2/r3` → `classic/silver/gold/platinum`. Nilai tier lama di DB sudah berjalan dijembatani: `diskonPersen()` mengembalikan 0 untuk nilai tak dikenal dan cron harian `customer:update-tier` menulis ulang dgn tangga baru — tanpa migra (alur repo: migration squashed / migrate fresh).
- **Setting diperbarui** (SettingsSeeder + `SettingsController::ensureDefaultSettings` + VALID_KEYS + validasi `lt:profit_percent` per tier): `reseller_{classic,silver,gold,platinum}_{threshold,diskon}` menggantikan `reseller_t{1,2,3}_{threshold,diskon}` — DB lama cukup hapus 6 baris `reseller_t*` di `/office/settings` atau migrasi fresh.
- **Tampilan**: tangga harga di `/reseller` (4 baris), dashboard Sócio (badge `Sócio <Tier>`), pill admin `/office/reseller` (4 warna tier).
- **Migra `2026_12_08_005340_set_reseller_purge_days_thirty` dihapus** — nilai purge 30 sudah melekat di SettingsSeeder + ensureDefaultSettings (= “create setting”), cocok untuk kebiasaan `migrate fresh` di server lokal.
- **PRD §52.2 & §52.4 diperbarui**: tabel tangga 4 tier + daftar setting baru.
- **Test `ResellerTest` disesuaikan** ke tangga baru (ambang tepat Classic, sisa belanja Silver→Gold, kerah margin di Platinum, dashboard ‘Sócio Silver’).
- **Test belum dieksekusi** (PHP tak tersedia di sesi ini): `composer test` + `composer analyse` wajib sebelum deploy.

**Deploy:** `app/Services/User/ResellerService.php`, `app/Http/Controllers/Admin/SettingsController.php`, `database/seeders/SettingsSeeder.php`, `resources/views/frontend/reseller/show.blade.php`, `resources/views/frontend/profile/show.blade.php`, `resources/views/admin/reseller/index.blade.php`, `resources/views/components/user-badge.blade.php`, `tests/Feature/ResellerTest.php`, `doc/PRD Mercatoria v4.18.html`; hapus `database/migrations/2026_12_08_005340_set_reseller_purge_days_thirty.php` dari deploy lama (di repo sudah dihapus).

## 2026-12-08 (lanjutan) — Sócio: 3 test regresi + hapus dead code `hargaReseller`

Lanjutan sesi & otorisasi pemilik (“kamu boleh pegang alur reseller”):

- **Test regresi 3 guard benefit** ditambahkan ke `ResellerTest.php` (+3): koin share TIDAK terbit untuk pemilik kode Sócio (klik tetap tercatat di `share_clicks`), bonus ulang tahun (koin + voucher tier) di-skip untuk Sócio eks-buyer bertier Gold, dan voucher `reward:anniversary` tidak keluar untuk Sócio bertier Platinum MVP.
- **Dead code dihapus:** `ResellerService::hargaReseller()` — nol pemakaian; harga reseller memang selalu lewat satu sumber kalkulator (`ShippingCalculatorService::calculateItemShipping`), jadi helper ini jebakan jalur ganda.
- **Belum dieksekusi** (PHP tak tersedia di sesi ini): `composer test` + `composer analyse` wajib sebelum deploy.
- **Tangga tier berikutnya menunggu angka pemilik:** peta baru Classic (min belanja 500 rb) → Silver → Gold → Platinum dengan ambang & diskon yang dikonfirmasi pemilik; implementasi (kolom `reseller_tier`, settings t1–t3, dashboard, tests) menyusul setelah angka dikunci.

## 2026-12-08 (lanjutan) — Sócio v4.21 lanjutan: 3 kebocoran benefit ditutup + PRD §52 disinkron

Lanjutan pekerjaan agent Sócio (kena limit). Keputusan pemilik 8 Des (jawaban audit): Sócio ≠ customer — murni harga khusus per tier (jualan bagus → tier naik → diskon naik); semua benefit buyer mati untuk `reseller_status != none`; label harga khusus TIDAK dibuat (harga auto berubah saat Sócio login); email satu identitas lintas peran (sudah di-enforce). Jawaban pemilik menolak butir #2 plan (label) — tidak dibangun.

**Celah 1 — koin share ke Sócio:** `ShareReferralService::track()` kini skip koin untuk pemilik kode dengan `reseller_status != none` (pending/aktif/ditangguhkan); klik tetap tercatat di `share_clicks` untuk analitik, GA4 `share_reward_skipped_reseller` baru di taksonomi.

**Celah 2 — kado ulang tahun ke Sócio:** `SendBirthdayRewards` (koin 5.000 + voucher tier Silver/Gold/Platinum) kini skip user dengan `reseller_status != none` — kasus khas eks-buyer jadi Sócio yang membawa `tgl_lahir` + tier MVP; kasus ini sah karena satu email = satu identitas, jadi akun Sócio bisa punya riwayat buyer bila dia apply dari akun lama. Sócio tidak mengisi tanggal lahir dan memang tidak menerima apa pun darinya (keputusan pemilik).

**Celah 3 — voucher ulang tahun Mercatoria ke Sócio:** `GrantAnniversaryRewards` menambah guard `reseller_status = none` di query (eks-buyer Sócio menyimpan `current_state=MVP` + tier milik masa buyer-nya).

**Dokumen:** PRD §52 disinkron ke v4.21 (`doc/PRD Mercatoria v4.18.html`) — blok Amandemen v4.21 di atas §52; §52.1 tanpa ACC (aktivasi otomatis via verifikasi email, menu admin hanya suspend/aktifkan); §52.2 tabel ambang jadi `≥` (inklusif) + label "Harga Reseller" dicoret, diganti harga otomatis per tier; §52.3 check-in/share/ultah yang lama berbanding terbalik untuk Sócio; §52.4 purge 30 hari sejak DAFTAR untuk pending+aktif (90 hari sejak ACC dihapus). Deviasi §52.3 (check-in diblokir) dicatat resmi sebagai **D12** di `doc/DEVIASI-PRD.md`.

**GA4:** `reseller_apply` (dipanggil `Frontend\ResellerController`) + `share_reward_skipped_reseller` terdaftar di `Ga4EventService::TAXONOMY` (lupak dari audit #23).

**Kosmetik:** typo komentar `ResellerService` (bermayam→naik-turun, kalai→kalau, tajuk pipa).

**Test:** 3 test regresi sudah DITULIS tapi ditolak permission-guard saat append ke `ResellerTest.php` (session lama masih memegang aturan “jangan sentuh alur reseller”) — **butuh konfirmasi eksplisit pemilik**, lalu jalankan `composer test` + `composer analyse`.

**Deploy v2 (tambahan):** `app/Services/Share/ShareReferralService.php`, `app/Console/Commands/SendBirthdayRewards.php`, `app/Console/Commands/GrantAnniversaryRewards.php`, `app/Services/Seo/Ga4EventService.php`, `app/Services/User/ResellerService.php` → tanpa migrasi; deploy biasa.

## 2026-12-08 (lanjutan) — Audit alur umum (non-reseller): tutup kloter, verifikasi denda, keranjang, pembersihan kode

**Celah — Tutup & Refund kloter gagal total saat ada order `Ditahan` yang buktinya belum diverifikasi:** `SplitBoxService::closeBatchAndRefund()` memanggil `requestFull()` untuk SEMUA order terdampak; untuk order tanpa pembayaran terverifikasi cap `RefundService::assertRefundCapWithinTransaction()` melempar ValidationException yang merollback SELURUH transaksi tutup kloter (kloter tak jadi ditutup, pesan "Nominal refund melebihi sisa pembayaran terverifikasi" membingungkan), dan admin tidak bisa keluar dari buntu: verify bukti diblokir `pendingRefundMessage` karena ada refund `requested`, sementara refund `requested` tak pernah bisa `complete()` karena cap yang sama. Kini order tanpa pembayaran terverifikasi ditangani ala slot_sold (PRD 49.6): `cancel_reason = slot_sold`, status PembayaranGagal via `changeStatus` (koin/voucher otomatis dikembalikan, slot dilepas), dengan guard `canTransitionTo`: transisi ke PembayaranGagal hanya sah dari jalur pembayaran (MenungguPembayaran/Ditahan); order di status denda/hangus TIDAK dipaksa (akan InvalidOrderTransitionException lagi) melainkan dicatat di bell admin untuk proses manual, supaya tutup kloter sudah pasti tidak gagal lagi. Bell buyer tetap dari side-effect `split_slot_sold`. Return method kini = jumlah order terdampak (refund + pembatalan + butuh admin) — flash controller/Livewire menyesuaikan.

**Celah — verifikasi bukti denda bisa 500 bila cron menyusul:** race vs `orders:expire-penalties` — order kembali ke Hangus saat admin klik verifikasi; `markPaid()` (Hangus → Pelunasan) melempar transisi tidak sah tanpa penanganan di cabang penalty `OrderPaymentController::verify()`. Kini verifikasi bukti denda di status selain Menunggu Denda tetap menyimpan payment terverifikasi (uang masuk nyata) dan admin diarahkan lewat flash ke Buka Kunci via Denda — bukan 500. Sekalian: pesan sukses verify yang selalu menyebut “lanjut ke Pembayaran Diterima” kini membaca status order (verifikasi denda lanjut ke Menunggu Pelunasan).

**Keranjang:** `CartService::add()` tidak lagi menimpa qty baris yang bagian bundel Split Box (ada `bundle_group_id`/`split_box_slot_id`) — add produk biasa untuk varian yang sama kini membuat baris terpisah (carts tanpa unique constraint; checkout tetap revalidasi pair). Dulu merge by user+produk+varian diam-diam mengubah kuantitas pilihan picker.

**Keputusan pemilik dikonfirmasi (bukan bug):** fee QRIS MEMANG menyatu ke pembayaran DP (fee kanal bayar web, threshold 500rb); pelunasan lewat marketplace dengan fee yang eksplisit. Hitungan sisa pelunasan/settlement memakai `total − pembayaran` apa adanya — jangan "diperbaiki" tanpa keputusan baru.

**Klarifikasi perilaku:** `coin:expire` menutup lot walau deduksi parsial (`min(nominal lot, balance)`) — konsisten dengan asumsi dompet satu-saldo + pengeluaran FIFO; komentar ditambahkan supaya tidak "diperbaiki" tanpa ledger per-lot.

**Pembersihan:** `RefundService::autoFull()` dihapus (dead code — jalur kloter memakai `requestFull()` sejak P1 #2 ditutup); konstanta mati `CoinTransaction::TYPE_HANGUS_PAYMENT_FAILED` dihapus; komentar `CheckSplitBoxBatches` dinormalisasi (jadwal nyata harian 08:30 WIB, bukan 30 menit); guard `PaymentMethod` di `placeOrder()` diberi komentar bahwa gate sesungguhnya di `CheckoutRequest` (tabel kosong di env test tidak boleh memblokir checkout).

**Test:** `SplitBoxBatchTest.php` +1 — order bukti belum terverifikasi saat tutup kloter dibatalkan ala slot_sold (koin kembali penuh, tanpa refund, kloter cancelled). **Belum dijalankan:** PHP tidak tersedia di sesi kerja ini — jalankan `composer test` dan `composer analyse` sebelum deploy.

**Deploy v2 (tambahan):** `app/Services/SplitBox/SplitBoxService.php`, `app/Http/Controllers/Admin/SplitBoxBatchController.php`, `app/Livewire/SplitBoxManager.php`, `app/Http/Controllers/Admin/OrderPaymentController.php`, `app/Services/Cart/CartService.php`, `app/Services/Cart/CheckoutService.php`, `app/Console/Commands/ExpireCoins.php`, `app/Console/Commands/CheckSplitBoxBatches.php`, `app/Services/Payment/RefundService.php`, `app/Models/CoinTransaction.php`, `tests/Feature/SplitBoxBatchTest.php`, `tests/Feature/RefundTest.php` → `view:clear` + `route:clear`.

**Tersisa / bisa diambil agent lain (jalur reseller/Sócio SENGAJA dihindari — sedang dikerjakan terpisah):**

1. **WAJIB dulu:** jalankan `composer test` + `composer analyse` — sesi audit ini (PHP tidak tersedia di shell) tidak mengeksekusi test baru; kirim output bila merah.
2. P1 **#9** — countdown/timer CO belum muncul di daftar order; "Tagihan Menunggu" belum ada di `/orders`. Detail di `doc/AUDIT-PRD-vs-KODE.md` (Gap P1).
3. P1 **#19** — filter ketersediaan "Kosong" selalu kosong; urutan "Relevansi" belum ada.
4. P1 **#27** — tombol bulk mark read/unread/delete di pusat notifikasi belum punya handler/route.
5. **Listener generik `OrderStatusChanged`** (backlog audit #11) wajib skip transisi `ditahan → menunggu_pembayaran` (sudah dikirim email `payment_rejected`) — risiko double email bila dibuat polos.
6. **Residual tutup kloter:** order denda/hangus yang terdampak ditutup kloter kini dibiarkan ke keputusan admin lewat bell `split_batch_cancelled` — kalau mau otomatis penuh, butuh keputusan pemilik: transisi apa yang sah untuk order di jalur denda yang barangnya tak akan datang.
7. **Produksi:** `SESSION_SECURE_COOKIE=true` di VPS HTTPS (punya `.env`, bukan `.env.example`) + verifikasi konkurensi Split Box manual di VPS per `doc/OPS-DEPLOY.md`.
8. **By-design, jangan "diperbaiki":** fee QRIS menyampai ke pembayaran DP (fee kanal bayar web; pelunasan via marketplace); `coin:expire` deduksi `min(lot, balance)` dengan asumsi FIFO satu-saldo (tanpa ledger per-lot); guard `PaymentMethod` di `placeOrder()` sengaja longgar karena gate sebenarnya di `CheckoutRequest`.

**Audit Sócio/reseller 8 Des (agent pembuat kena limit — hasil audit sebelum lanjut; kebocoran benefit & dokumentasi):**

1. **Tiga kebocoran benefit buyer ke Sócio di jalur non-web** — ketiganya TAK dicover test (`ResellerTest` 25 test tidak menyentuh share/birthday/anniversary):
   a. `ShareReferralService::track()` — link share Sócio yang dibuka pengunjung tetap menghasilkan ±5 koin share untuk pemilik link (PRD §52.3: "tanpa koin share/referral dari pipa reseller"; v4.21: tanpa koin).
   b. `SendBirthdayRewards` — koin 5.000 + voucher tier Silver/Gold/Platinum dikredit ke Sócio yang punya `tgl_lahir` (kasus khas: eks-buyer jadi Sócio) — padahal v4.21 menyembunyikan absen/ultah/koin dari Sócio.
   c. `GrantAnniversaryRewards` — voucher ANIV Gold/Platinum MVP ke Sócio (eks-buyer mempertahankan `current_state=MVP` + tier); keputusan pemilik: Sócio tanpa koin/voucher.
   Perlakuan yang konsisten dengan v4.21: ketiga jalur skip total untuk user dengan `reseller_status != 'none'` (tak peduli tier MVP yang tersisa — Sócio bukan penerima reward) + test regresi ketiganya.
2. **Label "Harga Reseller" tidak ada di manapun** (grep nol) — §52.2 mensyaratkan harga + label "Harga Reseller" di kartu & detail produk & checkout. Harga sudah benar (dipotong lewat satu sumber kalkulator); label belum.
3. **PRD §52 belum disinkron ke keputusan v4.21** — §52.1 masih "ACC manual admin — tidak ada ACC otomatis", §52.4 masih "90 hari sejak ACC" (kode: tanpa ACC, 30 hari sejak daftar), §52.3 masih "koin check-in harian tetap berjalan" (kode v4.21: diblokir). Bahaya persis peringatan di `doc/AUDIT-PRD-vs-KODE.md`: agent berikutnya membaca PRD dan "memperbaiki" kode yang benar. Edit PRD HTML §52 + catat deviasi §52.3 di `doc/DEVIASI-PRD.md` bila pemilik tidak mau blok PRD diedit.
4. **GA4**: `reseller_apply` dipanggil di `Frontend\ResellerController` tapi TIDAK terdaftar di `Ga4EventService::TAXONOMY` — track() tidak menolak kode asing sehingga event tetap barang, tapi taksonomi (audit #23) lupak: tambahkan daftarnya.
5. **Artefak**: `public/_review-frame.html` (iframe dashboard 390/768 buat review manual) tersisa di repo & akan ikut deploy — hapus.
6. Kosmetik: typo komentar `ResellerService` ("bermayam", "kalai", "ledge").

Yang terverifikasi KERAS (arsip audit Sócio): aktivasi via verifikasi email, form tanpa tgl_lahir/referral, purge 30 hari (pending+aktif, guard order + lock), benefit disembunyikan di dashboard/route, diskon tier inklusif & < profit_percent (validasi settings ✓ rumus `lt:profit_percent` aman karena form settings memposting semua kunci), bonus_note tersambung (migrasi + request + CheckoutService), checkout Sócio FP-paksa, jurnal tier reseller terpisah dari tier MVP, 25 test ResellerTest + suite 1359 lulus (catatan: sudah dijalankan sebelum limit, BUKAN di sesi ini).

## 2026-12-08 (lanjutan) — Audit Sócio & tier MVP: 4 celah ditutup

**Celah 1 — bonus referral bocor ke Sócio:** `OrderStatusService::creditRefereeFirstPayment()` dan `creditReferrerFirstOrder()` hanya mengecek `referred_by`, jadi akun Sócio lama (yang dulu daftar lewat form buyer dan punya kode undangan) tetap mengumpulkan koin referee/referrer — padahal koin bukan benefit Sócio. Guard `creditOrderCompletion()` (koin 1% saat Selesai) diangkat jadi helper `isResellerOrder()` dan kini dipakai KETIGA jalur reward: order yang dinilai pakai jurnal reseller (`reseller_counted_at`) ATAU user masih Sócio aktif = tanpa koin sama sekali.

**Celah 2 — benefit Sócio tidak terkunci saat email dianggap belum valid:** email adalah identitas akun, jadi ganti email mestinya re-aktivasi Sócio. `ResellerService::diskonPersen()` sekarang mewajibkan `hasVerifiedEmail()` — begitu email diganti (email_verified_at di-null-kan oleh `ProfileController::update`), harga khusus mati sampai email baru diverifikasi, lalu `VerifyEmailController` mengaktifkan Sócio lagi otomatis. Tidak perlu cabut status; aman dari eskalasi harga tanpa identitas valid.

**Celah 3 — checkout Sócio masih menampilkan warning tanggal lahir:** banner di `checkout/show.blade.php` masih menghitung `$needsDob` dari `tgl_lahir` (Sócio tidak pernah mengisi tanggal lahir) sehingga muncul ajakan 'Lengkapi profil' yang tidak pernah bisa memenuhi gate-nya sendiri. `$needsDob` dipindah ke `CheckoutController::show()` dengan sadar-reseller. Sekalian: section Diskon (koin + voucher) tidak lagi dirender untuk Sócio — dulu hanya `hidden` di HTML, sehingga label 'Gunakan Koin'/'Gunakan Voucher' masih terbaca.

**Celah 4 — dokumentasi/penamaan jurnal tier:** komentar di `routes/console.php` masih menyebut 'purge reseller aktif tanpa order 90 hari sejak ACC' (kenyataannya pending+aktif, 30 hari sejak daftar); dikoreksi.

**Diverifikasi bersih (tanpa perubahan kode):** `UserTierService` ↔ `ResellerService` benar-benar terpisah (`countOrder`/`uncount`/`restoreForPaidPenalty` memilih jurnal dari kolom asal order), cron `customer:update-tier` 02:30 WIB ikut mengevaluasi tier Sócio, `EnsureCheckoutReady` + `CheckoutRequest` + `CheckoutService` konsisten menolak DP/koin/voucher untuk Sócio, ambang tier inklusif dan diskon 0 di bawah ambang, purge 30 hari tidak bisa menghapus user yang pernah order (cek ulang di dalam transaksi + lock), `PurgeCrushAccounts` (30 hari sejak verifikasi) tidak konflik karena sama-sama dijaga `whereDoesntHave('orders')`, nav/dashboard/admin tidak menyisakan jalur koin/voucher/referral untuk Sócio.

**Test:** `ResellerTest.php` 17 → 21 test: order Sócio selesai penuh (9 status) tidak menghasilkan satupun koin referral/order-completion, checkout Sócio tanpa warning tanggal lahir + tanpa label koin/DP/ekstra-50% tapi gate verifikasi email tetap berlaku, ganti email mengunci diskon sampai verifikasi, email terdaftar tidak bisa dipakai daftar/ganti profil lintas peran. Suite penuh **1359 lulus, 1 skip, 0 gagal** (177 detik), PHPStan `[OK] No errors`, Pint bersih.

**Deploy v2 (tambahan):** `app/Services/Order/OrderStatusService.php`, `app/Services/User/ResellerService.php`, `app/Http/Controllers/Frontend/CheckoutController.php`, `resources/views/frontend/checkout/show.blade.php`, `routes/console.php` → `view:clear` + `route:clear`.
## 2026-12-08 — Sócio v4.21: tanpa ACC manual, aktivasi via verifikasi email, purge 30 hari, benefit buyer disembunyikan

**Keputusan pemilik (8 Des 2026):** (1) reseller TIDAK lewat antrian terima/tolak admin — "ada baiknya gak gitu"; (2) tanpa order dalam 1 bulan sejak daftar = akun DIHAPUS ("11 12 sama spammer"); (3) **verifikasi email wajib** dan jadi gerbang aktivasi; (4) form Sócio tanpa referral & tanpa tanggal lahir, sisanya sama dengan register buyer; (5) login digabung (satu pintu); (6) dashboard sama tapi tanpa koin/voucher/referral; (7) order Sócio wajib LUNAS penuh (tanpa DP) + validasi min belanja tier; (8) diskon tier aktif otomatis begitu min belanja tercapai.

**Aktivasi otomatis:** route admin `office.reseller.acc`/`tolak`, method `acc()`/`tolak()`, dan seksi "Pengajuan Masuk" dihapus — `Admin\ResellerController` kini hanya menangguhkan/mengaktifkan kembali. `ResellerService::activateOnVerifiedEmail()` baru dipanggil dari `VerifyEmailController::verify()` (bell "Akun Sócio kamu aktif!") dan dari `ResellerController` (jaring pengaman baris `pending` yang email-nya sudah terverifikasi). `reseller_acc_at` dipakai sebagai jam lifecycle: diisi saat DAFTAR/ajukan dan DIPERTAHANKAN saat aktivasi (bukan di-reset), jadi hitungan purge tetap dari tanggal daftar.

**Form & verifikasi:** `ResellerRegisterRequest` baru (extends `RegisterRequest`) — buang aturan `tgl_lahir`/`referral_code` dari rules, messages, dan `userData()`; seluruh guard spam/buyer-protection/identitas tetap warisan. `register.blade.php`: blok tanggal lahir dibungkus `@unless ($socio)`, copy "antrian ACC admin" diganti alur verifikasi email, tombol jadi "Daftar & Aktifkan Sócio". `RegisterRequest::prepareForValidation()` menormalkan email ke huruf kecil — satu email = satu identitas lintas peran (buyer/Sócio) supaya sistem tidak punya dua akun beda role dengan email sama.

**Purge 30 hari:** `reseller:purge-inactive` kini menarget status `pending` DAN `aktif` tanpa order sama sekali, patokan `reseller_acc_at` (fallback `created_at` untuk baris lama), default `reseller_purge_days` 90 → 30 (seeder + `ensureDefaultSettings`) + migration `2026_12_08_005340_set_reseller_purge_days_thirty` untuk DB yang sudah terisi; notif H-7 ikut menyesuaikan; hard delete + lock `forUpdate` tetap ala `PurgeCrushAccounts`; pernah order = tidak pernah kena.

**Benefit buyer disembunyikan:** `ProfileController` — stat Koin Aktif & Undang Teman, kartu Absen Harian, modal absen, dan banner ultah tidak tampil untuk akun Sócio (pending/aktif/ditangguhkan); route `profile.coins`/`wallet`/`referral`, `claimVoucher`, dan `checkin.store` di-redirect dengan pesan; tab `_account-nav` koin/voucher/undang teman difilter. `EnsureCheckoutReady` mengecualikan Sócio aktif dari syarat `tgl_lahir` (mereka memang tidak mengisi tanggal lahir).

**Tier & cron:** ambang tier di `applyResellerTier()` jadi inklusif (`>=`) — "begitu menyentuh min belanja tier, diskon otomatis kena"; `UpdateCustomerTier` (harian) ikut mengevaluasi `applyResellerTier()` untuk reseller aktif supaya diskon turun tepat saat order lama keluar window, bukan menunggu order berikutnya.

**Test:** `ResellerTest.php` ditulis ulang 17 test — ajukan user terverifikasi langsung aktif (route ACC/Tolak tidak ada lagi), form Sócio tanpa `tgl_lahir`/`referral_code`, daftar Sócio membuat row pending + kirim `VerifyEmailNotification`, verifikasi email mengaktifkan tanpa menggeser jam purge, admin hanya suspend/aktifkan, tier naik TEPAT di ambang, diskon 0 selama di bawah ambang, Sócio boleh checkout tanpa tanggal lahir, dashboard menyembunyikan koin/undang teman/absen + 3 route benefit redirect, email terdaftar tidak bisa dipakai lintas peran, purge 30 hari (pending + aktif) + H-7 + yang sudah order aman + purge 0 nonaktif, schedule. PHPStan 0, Pint bersih.

**Deploy v2:** copy `app/Http/Requests/Auth/ResellerRegisterRequest.php` (baru), `app/Http/Controllers/Auth/VerifyEmailController.php`, `app/Http/Controllers/Frontend/ResellerController.php`, `app/Http/Controllers/Admin/ResellerController.php`, `app/Http/Controllers/Frontend/ProfileController.php`, `app/Http/Controllers/Frontend/CheckInController.php`, `app/Http/Middleware/EnsureCheckoutReady.php`, `app/Http/Requests/Auth/RegisterRequest.php`, `app/Services/User/ResellerService.php`, `app/Console/Commands/PurgeInactiveResellers.php`, `app/Console/Commands/UpdateCustomerTier.php`, `database/seeders/SettingsSeeder.php`, `routes/web.php`, view `auth/register.blade.php`, `admin/reseller/index.blade.php`, `frontend/reseller/show.blade.php`, `frontend/profile/show.blade.php`, `frontend/partials/_account-nav.blade.php`, migration `2026_12_08_005340_*` → `php artisan migrate` + `route:clear` + `view:clear`.

## 2026-12-07 — Program reseller Sócio v4.20: koding lengkap + form daftar sendiri + nav (PRD §52)

Eksekusi penuh PRD §52. **Keputusan lanjutan pemilik**: (A1) Sócio bayar LUNAS PENUH di muka — tanpa DP; (C) field `bonus_note` = textarea bebas di checkout, Sócio tulis bonusan official PO yang diinginkan (photocard/badge/dll) — sistem TIDAK validasi pilihan, admin baca saat CO; form daftar Sócio punya alur sendiri (bukan register buyer walau engine-nya sama); link Sócio di navbar samping "Pre-order Baru".

**Data & Lapisan Harga:** kolom pengajuan reseller di create-migration `customers` (`reseller_status/tier/acc_at` — tanpa file migration terpisah, konvensi); `orders.bonus_note` (nullable) + `reseller_counted_at/amount` di create-migration `orders`; `ResellerService.php` baru — jurnal terpisah dari tier MVP (`countOrder` atomic `whereNull` guard, `uncount` menghitung sisa lalu eval ulang tier, `windowSum`, `applyResellerTier` r1/r2/r3/null, `diskonPersen`, `currentDiskonPersen` dari auth). **Satu sumber harga**: potongan Sócio dipatok di `ShippingCalculatorService::calculateItemShipping` pasca-diskon RMB — semua surface (kartu katalog, keranjang, checkout, invoice) otomatis konsisten; guard diskon ≥ `profit_percent` → 0.

**Checkout & pipa order:** `CheckoutService::placeOrder` — sócio dipaksa `scheme='fp'`, koin/voucher di-nol-kan server-side, skip alokasi & validasi slot split box, simpan `bonus_note`; `CheckoutRequest` menolak koin/voucher/DP untuk sócio aktif; blade checkout sembunyikan radio DP + section Diskon, section baru "Catatan Bonusan PO"; product page sembunyikan picker split box (`isResellerAktif`); `OrderStatusService` — order sócio dicatat ke kolom `reseller_counted_*` (tier MVP tidak tersentuh) dan TIDAK menghasilkan koin saat Selesai; `UserTierService::countOrder/uncount/restoreForPaidPenalty` redirect ke jurnal reseller sesuai kolom asal.

**Halaman & admin:** `/reseller` publik status-aware (CTA: tamu → form daftar, terdaftar → ajukan satu klik, aktif/pending/ditangguhkan → kartu status); **form daftar `/reseller/daftar`** = `auth/register.blade.php` diparameterisasi `$socio` — judul/catatan/tombol sendiri, TANPA kolom referral, `RegisterRequest` dipakai ulang (honeypot/turnstile/throttle + buyer protection + grant spam tetap jalan); `ResellerController::storeDaftar` — akun Crush + row Customer LANGSUNG `pending` + bell admin + email verifikasi, beda dari buyer yang Customer-nya lahir saat order pertama. Admin `/office/reseller`: seksi Pengajuan Masuk/Reseller Aktif/Ditangguhkan (tier + total belanja window + tanggal ACC), aksi ACC/Tolak/Tangguhkan/Aktifkan + AdminLog + notif user; menu sidebar "Reseller" (bi-shop) di PENGUNGA; `admin/orders/show.blade.php` kolom "Catatan Bonusan PO"; `/office/settings` grup `reseller` (6 kunci + purge, validasi `lt:profit_percent`).

**Rute & konflik P0:** `/reseller` punya rute dedikasi sebelum catch-all — `'reseller'` dikeluarkan dari `Page::STATIC_SLUGS` (sebelumnya dua rute GET URI sama, yang belakangan menang → semua halaman tamu 500 via `route('page.reseller')`; temuan peer review). Footer "Jelajahi" tambah link manual "Sócio Mercatoria" — test homepage ikut diselaraskan; test CMS rich-text pemakaian slug `reseller` diganti `informasi-karir`.

**Cron:** `reseller:purge-inactive` daily 04:30 WIB — purge permanen reseller aktif tanpa order ≥ `reseller_purge_days` (90) sejak ACC, ala `PurgeCrushAccounts` (transaction + lockForUpdate), notif H-7; purge 0 = nonaktif; pending tidak sentuh; yang pernah order aman.

**Test:** `ResellerTest.php` 12 test — apply/ACC/tolak, harga (guest normal/r1 dipotong/over margin dipadamkan), checkout (dp→fp, koin ditolak, bonus_note, split box skip), jurnal terpisah dari tier MVP + refund mengangkat + tier turun, koin tidak muncul, purge 3 skenario, schedule. Suite penuh **1351 test** → 0 gagal, PHPStan 0. Verifikasi visual: halaman Sócio (mobile + desktop), nav desktop "Sócio" biru aktif di samping Pre-order Baru, form daftar Sócio (tanpa Kode Undangan, tombol "DAFTAR & AJUKAN JADI SÓCIO"), admin ACC penuh (pending → aktif, badge "Tanpa tier").

**v2 (:8000) file copy (kumulatif tambahan atas daftar v4.19):** `app/Services/User/ResellerService.php`, `app/Console/Commands/PurgeInactiveResellers.php`, `app/Http/Controllers/Frontend/ResellerController.php`, `app/Http/Controllers/Admin/ResellerController.php`, `app/Http/Requests/Frontend/CheckoutRequest.php`, `app/Services/Cart/CheckoutService.php`, `app/Services/Order/ShippingCalculatorService.php`, `app/Services/Order/OrderStatusService.php`, `app/Services/User/UserTierService.php`, `resources/views/frontend/reseller/*`, `resources/views/admin/reseller/*`, `resources/views/auth/register.blade.php`, `resources/views/frontend/checkout/show.blade.php`, `resources/views/frontend/product/show.blade.php`, `resources/views/frontend/partials/_navbar.blade.php` + `_footer.blade.php`, `resources/views/admin/orders/show.blade.php`, `resources/views/admin/layouts/admin.blade.php`, migration `create_customers` + `create_orders` (sudah dimodifikasi), `routes/web.php`, `routes/console.php`, `app/Models/Page.php` + `Order.php` + `Customer.php` + `Bootstrap/app.php` jika menyertakan middleware terbaru — lalu `db:seed --class=SettingsSeeder` + `view:clear` + `route:clear`.

## 2026-12-07 — 4 tier Classic → Silver → Gold → Platinum + konsolidasi migration (lanjutan v4.19)

**Keputusan pemilik (7 Des 2026, sore): tangga tier jadi 4** — Classic (> Rp 0, badge saja **tanpa reward**, ikon `tag-fill` abu netral) → Silver (> Rp 1 jt, **reward pertama**: voucher ultah Rp15.000, min belanja 100 rb) → Gold (> 2 jt, tetap) → Platinum (> 5 jt, tetap). Semua angka tetap via setting (bisa diubah tanpa kode).

**Kode:** `UserTierService` — `applyTier()` 4 tangga (`tier_silver_threshold` 1.000.000; `customerFor()` default `classic`), `projectedDrop()` 3 tier (Silver/Gold/Platinum), `progress()` kini balik kunci `silver` + `next_tier` pertama = `classic`; `user:birthday-bonus` grant Silver (`BDAY-S-{tahun}-{userId}`); `ProfileController` reward ultah Silver masuk; SettingsSeeder/SettingsController (VALID_KEYS, ensureDefaultSettings, validasi) + `tier_silver_threshold`, `reward_birthday_silver`, `reward_min_belanja_silver`; `user-badge.blade.php` + `MVP Classic`; `admin/customers/rank.blade.php` warna + filter 4 tier; rail dashboard 4 node (silver = posisi antara ambang silver/platinum); `CustomerFactory` + create-migration default `classic`. **Migration rename `silver`→`classic` TIDAK dibuat terpisah** — default diubah langsung di create-migration `2026_10_28_103504_create_customers_table` (repo lokal selalu migrate fresh; konvensi kolom baru/rename masuk create-migration asli).

**Konsolidasi migration humanize:** `2026_12_01_190816_humanize_admin_logs` digabung ke create-migration `2026_10_28_130021_create_admin_logs_table` (method `humanizeLegacyLogs()` di `up()`, guard no-op di DB fresh; v2 sudah menjalankan migration itu di MySQL-nya jadi tidak ada data fix yang hilang), file terpisah dihapus.

**Test:** helper `tierUser()` default `classic`; test yang sempat ke-skip diaktifkan ulang — `TierServiceTest` naik 4 tangga + turun ke classic, `TierProgressTest` window (classic/silver/gold/platinum + sisa), `UpdateTierCronTest` turun ke classic + nudge Silver, `BirthdayBonusTest` Silver dapat voucher & Classic tidak, `UserDashboardTest` badge Silver (1,5 jt — 1 jt tidak > 1 jt), `AdminPenaltyTest` badge Classic. Suite tier 41/41, settings/cron/dashboard terkait hijau, PHPStan 0.

**Dokumen:** PRD §9.8/§50/§50.1 + ringkasan amandemen di header & tabel terkait di-update ke 4 tier (tabel reward §50.1: Classic = badge saja, Silver = voucher ultah); DEVIASI-PRD **D11 Amandemen 3**.

**Audit test menyeluruh pasca-4-tier (suite penuh 1339 test → 0 gagal):** selain test tier, tiga test basi ikut diselaraskan — (1) `SettingsSeederTest`: `fee_shopee_dp` '25' → '30.3' (fee pass-through Shopee batch lalu) + daftar default kunci `tier_*`/`reward_*` baru; (2) `OrderPenaltyCardTest`: kartu "Pelunasan & Denda" di FP memang sengaja dihapus di polish timeline cabang (`74c3e2b`) tapi testnya tidak ikut di-update — test ditulis ulang ke perilaku baru (kartu `Tagihan Belum Dibayar`, tanpa bocoran aksi admin, tanpa kartu lama); (3) `DocComplianceRegressionTest`: `TagSeeder` kini 3 tag (LAST STOCK, batch 6 Des) — Tutorial 7.3 masih menyebut 2 tag (drift dokumen, tidak diedit). Ikon `tag-fill` jadi komponen baru `resources/views/components/icons/tag-fill.blade.php` (dipakai badge MVP Classic; sebelumnya render 500 karena komponen tak ada).

**v2 (:8000) file copy (kumulatif):** sama dengan daftar batch v4.19 + `app/Services/User/UserTierService.php` (versi 4-tier), `resources/views/components/user-badge.blade.php`, `resources/views/admin/customers/rank.blade.php`, `database/factories/CustomerFactory.php`, migration `2026_10_28_103504` + `2026_10_28_130021` (create, sudah dimodifikasi), **tanpa** `2026_12_01_190816` & **tanpa** `2026_12_07_120000` (keduanya tidak ada lagi) — lalu `db:seed --class=SettingsSeeder` + `view:clear`.

## 2026-12-07 — Diskusi & keputusan program Reseller (PRD v4.20, §52 BARU)

Diskusi desain dengan pemilik sesudah 4 tier selesai. Keputusan final (tersimpan resmi sebagai PRD §52 — section baru, bukan deviasi karena PRD belum punya program reseller sama sekali):

- **Bentuk**: reseller = lapisan flag di atas `customers` (`reseller_status`: none → pending → aktif → ditangguhkan), BUKAN role baru; alur order satu pipa dengan buyer; register/ajukan lewat halaman publik `/reseller`; ACC manual admin di `/office/reseller`.
- **Tier reseller 3 tingkat** (angka default, semua via setting): Reseller I >3jt/-3%, II >10jt/-5%, III >25jt/-8% — basis window 12 bulan ala D11 (bisa turun), data pembanding kolom `tier_counted_*` SENDIRI (order reseller tidak masuk tier MVP). **Tanpa MOQ** — syarat cuma min belanja.
- **Batas atas = margin**: diskon tier wajib < `profit_percent` (11) — validasi settings menolak nilai ≥ margin. Harga reseller hanya tampil saat reseller aktif login; potongan dihitung dari nilai barang IDR dan terkunci ke snapshot.
- **Benefit dimatikan di order reseller**: koin & voucher gak bisa dipakai, order reseller gak menghasilkan koin, gak ikut split box. (Absen harian tetap jalan sebagai fitur akun umum.)
- **Purge permanen**: reseller aktif yang BELUM pernah punya order dalam 90 hari sejak ACC → hard delete ala `PurgeCrushAccounts` (akun + customer + data pendaftaran; koin hangus), tanpa undo, notif peringatan 7 hari. Konsisten precedent Crush (§224) — larangan hard-delete buyer (bullet #9) gak tersentuh karena targetnya bebek order. Sudah pernah order = tidak pernah di-purge (cuma decay tier via window).
- **Belum koding** — koding menyusul setelah entry ini (satu PRD dulu, sesuai alur kerja).

## 2026-12-07 — Implementasi tier window bergulir 12 bulan + reward voucher (PRD v4.19 / D11)

Eksekusi keputusan amandemen v4.19 (diskusi pagi ini): **tanpa migrasi baru** — `orders.tier_counted_at`/`tier_counted_amount` dan `users.tgl_lahir` sudah ada di schema.

**Basis tier = window bergulir** (`UserTierService`): `windowSum()` = Σ `tier_counted_amount` dengan `tier_counted_at` > now − `tier_window_months` (12); `applyTier(User)` kini tanpa argumen nominal — menghitung sendiri dari window, tier **dapat turun**; `projectedDrop()` mensimulasikan titik kedaluwarsa tiap order (`tier_counted_at` + window bulan) untuk mencari tanggal turun tier + defisitnya. `total_belanja` lifetime tetap dipakai Rank Pelanggan. File: `app/Services/User/UserTierService.php`, caller (`countOrder/uncount/restoreForPaidPenalty`).

**Cron & reward:** (1) `customer:update-tier` — evaluasi window harian + **nudge 30 hari** (notif bell `tier_nudge`, dedup per tanggal proyeksi via ref ISO di pesan, hanya state MVP/Ex); (2) `user:birthday-bonus` jadi tier-aware — koin 5.000 tetap semua user (PRD 9.2), **voucher hanya Gold/Platinum state MVP** (BDAY-G/P-userID-tahun, min belanja per tier, expiry `reward_expiry_days`), Platinum + voucher terima kasih tahunan (TERIMA-…); **Silver tidak lagi dapat voucher ultah** (konsekuensi tabel reward v4.19 yang di-ACC pemilik — koin tetap); (3) command baru `reward:anniversary` — voucher ulang tahun Mercatoria 14 Oktober untuk Gold/Platinum MVP (ANIV-G/P…), jadwal `yearlyOn(10,14,07:10)` WIB.

**Settings di /office/settings (tab MVP & Sanksi):** 10 kunci baru grup `tier` — `tier_window_months`, `reward_birthday_gold/platinum`, `reward_thanks_platinum`, `reward_anniversary_gold/platinum`, `reward_min_belanja_gold/platinum`, `reward_expiry_days`; nominal 0 = nonaktif; kunci lama `voucher_birthday_nominal/min_belanja` dipensiunkan (VALID_KEYS, seeder, ensureDefaultSettings, validasi).

**Dashboard:** rail tier kini basis window — note "dihitung dari belanja 12 bulan terakhir" + baris peringatan "Tier Gold-mu diperkirakan berakhir {tanggal} — pertahankan dengan belanja Rp X lagi" (amber); badge tier hanya muncul bila ada belanja dalam window; banner ultah tier-aware (Silver: koin saja). File: `ProfileController.php`, `frontend/profile/show.blade.php` (jebakan Blade: `lag@endif` tanpa spasi TIDAK diparse sebagai directive — `\B@` butuh bukan word-boundary; wajib `lag @endif`).

**Test:** `TierRewardsTest` baru (6), rewrite `TierServiceTest`/`TierProgressTest`/`UpdateTierCronTest`/`BirthdayBonusTest`/`SettingsRoundTripTest` ke model window, helper `tierUser()`/`tierCountedOrder()` di `Pest.php`; UserDashboardTest & AdminPenaltyTest kini pakai order terhitung. Suite tier 37/37, refund/side-effect/rank/voucher/UI 33/33, UserDashboard 9/9, PHPStan 0.

**Verifikasi live:** settings tab MVP & Sanksi menampilkan 10 kunci baru; `customer:update-tier`, `user:birthday-bonus`, `reward:anniversary` jalan bersih di lokal (0 voucher — belum ada yang berulang tahun/14 Okt).

**v2 (:8000) file copy:** `app/Services/User/UserTierService.php`, `app/Console/Commands/UpdateCustomerTier.php`, `app/Console/Commands/SendBirthdayRewards.php`, `app/Console/Commands/GrantAnniversaryRewards.php` (BARU), `app/Http/Controllers/Frontend/ProfileController.php`, `app/Http/Controllers/Admin/SettingsController.php`, `database/seeders/SettingsSeeder.php`, `resources/views/frontend/profile/show.blade.php`, `routes/console.php`, `tests/Feature/*` (Tier*, Birthday*, Settings*, UserDashboard*), `tests/Pest.php` — plus jalankan `php artisan db:seed --class=SettingsSeeder` (firstOrCreate, isi 10 kunci baru; kunci lama biarkan) dan `view:clear`.

**Diskusi desain (pagi) & implementasi (siang) hari yang sama.**

Diskusi desain dengan pemilik: tier tidak lagi akumulasi lifetime, melainkan **window bergulir 12 bulan** ala Shopee (yang disesuaikan ritme GOM — window 6 bulan Shopee berbahaya untuk bisnis dengan siklus PO 3–8 bulan karena bisa menjatuhkan tier customer yang order-nya masih in-flight). Keputusan yang dikunci (tercatat resmi sebagai **D11** di `doc/DEVIASI-PRD.md`, PRD HTML §9.8 & §50 diedit langsung dengan blok AMANDEMEN v4.19):

- **Basis tier** = Σ `orders.tier_counted_amount` dengan `tier_counted_at` dalam 12 bulan terakhir — kedua kolom sudah ada di schema (schema v1.10), **tanpa migrasi baru**.
- **Tier dapat turun** lewat dua pintu: reversal Refund/Partial/Hangus (sudah ada) dan window bergeser (order tua keluar dari hitungan).
- **Evaluasi cron harian** baru (VPS-only, konsisten keputusan cron) — decay terjadi tanpa order baru.
- **Nudge 30 hari** sebelum turun tier (email/notif berisi tanggal efektif + sisa belanja untuk pertahankan); penurunan berikutnya dicatat diam-diam + baris info di dashboard.
- **Reward tier hanya aktif saat state MVP** (keputusan pemilik); badge tier tetap tampil di semua state (badge bukan tameng, §10.4 tetap berlaku).
- Threshold 2 jt/5 jt tetap; `total_belanja` lifetime tetap dipakai Rank Pelanggan; setting baru `tier_window_months` (default 12).
- **Isi reward per tier (Gold/Platinum dapat apa) dibahas terpisah — belum diputuskan.**

Terpisah: diskusi desain sistem **Reseller** dibuka (reseller = lapisan flag di atas Customer, BUKAN role baru; alur order menyatu dengan pipa buyer; tier reseller terpisah dari MVP tier) — beberapa keputusan masih menunggu pemilik (lokasi form reseller yang sudah dibuat, model harga diskon vs harga khusus, MOQ, koin/voucher di order reseller, split box). Belum ada kode untuk keduanya.

**Lanjutan hari yang sama — isi reward tier diputuskan pemilik:** reward = "kado, bukan gaji" (event-based). Gold: voucher ultah Rp25.000 (min 200 rb); Platinum: voucher ultah Rp50.000 (min 300 rb) + voucher "terima kasih" tahunan Rp75.000 (min 300 rb); plus **voucher ulang tahun Mercatoria 14 Oktober** khusus Gold & Platinum — semua wajib berkadaluwarsa (60–90 hari, via setting). Prasyarat: kolom tanggal lahir opsional di Edit Profil + cron harian. Ditolak: harga khusus per tier untuk buyer (wilayah reseller), koin sebagai hadiah, akses presale (PO-nya publik, gak ada launch window), reward kontinu. Merch = kejutan manual admin. Spec lengkap masuk PRD §50.1 (AMANDEMEN v4.19); catatan di DEVIASI-PRD D11.

## 2026-12-07 — Badge akun & rail tier di dashboard (umpan pemilik, impeccable)

Tiga umpan pemilik sekaligus: (1) badge role akun staf tampil “Super_admin” mentah — `ProfileController` kini memetakan role ke label rapi (Super Admin/Admin/Crush/Customer) memakai konstanta `User::ROLE_*`; (2) badge dipercantik: `x-user-badge` kini merender ikon per jenis (Crush hati, MVP bintang, Ex jam, ONS bulan, Blocked gembok, Grace jam pasir; tier Silver perisai, Gold trofi, Platinum kilau; Super Admin perisai di ink gelap, Admin ikon user) dalam pill penuh dengan ring tipis di dalam — empat ikon baru diambil dari Bootstrap Icons (heart-fill, star-fill, moon, hourglass-split); jebakan yang ditemui: file ikon awal ditulis via Python `str.format` yang melahap kurung kurawal ganda sehingga `{{ }}` menjadi `{ }` dan ikon keluar sebagai teks mentah — ditulis ulang manual; (3) Progress Tier dari sekadar teks + bar tipis menjadi **rail tier absolut**: node di posisi ambang nyata (Silver 0%, Gold = ambang gold/platinum, Platinum 100%), fill = total belanja terhadap platinum, node tercapai terisi ink, tier saat ini diberi halo + label bold, badge tier ikut di header, dan catatan menyebut tier tujuan spesifik (“Sisa Rp X ke tier Platinum”, atau “Kamu sudah di tier tertinggi”). Aria-label untuk screen reader.

Terverifikasi live: admin → badge “Super Admin” ink gelap berperisai; customer test belanja Rp2.500.000 → Gold tercapai, fill 50%, label Gold bold, sisa ke Platinum tampil. UserDashboardTest 9/9; PHPStan 0; detector hard/error 0.

## 2026-12-07 — Footer “Jelajahi” membaca daftar halaman dari CMS (umpan pemilik)

Umpan pemilik: list footer harusnya ikut daftar halaman biar auto-update. Implementasi: daftar slug halaman statis dipindah ke konstanta tunggal `Page::STATIC_SLUGS` (sebelumnya dobel: loop routes/web.php + hardcode footer) — loop routing kini memakai konstanta itu; footer mengambil judul dari row CMS (`Page::where('status','publish')`), label faq tetap ditampilkan sebagai “Tanya Jawab Umum”, halaman tanpa row CMS (blacklist, reseller — masih “Menyusul”) tetap tampil dengan label tetap, dan halaman non-publish disembunyikan dari footer. Alur nambah halaman baru: tambah slug ke `Page::STATIC_SLUGS` + bikin row CMS → route & footer keisi sendiri. Terverifikasi live: set TnC ke draft → link hilang dari footer (dan /tnc 404); publish lagi → link balik. Homepage tests 6/6.

## 2026-12-07 — Logo Tentang Kami rata tengah + link TnC masuk footer (umpan pemilik)

Dua temuan pemilik: (1) logo di Tentang Kami tampil rata kiri padahal kontennya ber-`text-align:center` — akar: preflight Tailwind menjadikan `<img>` `display:block`, sehingga text-align (properti teks) tidak memengaruhinya; perbaikan: paragraf logo memakai `class="cm-center"` (konsisten dengan h3 + tahan sanitasi CMS yang membuang style inline) dan CSS baru `.cm-prose .cm-center img { display:inline-block }` di page/show.blade.php; terverifikasi live pusat img = pusat konten. (2) Footer “Jelajahi” tidak memuat TnC padahal checkbox pendaftaran menautkannya — tambah link “Syarat & Ketentuan” → `page.tnc` setelah Kebijakan Privasi; terverifikasi live di footer.

Catatan lokal: baris `tentang-kami` direset + reseed karena seeder tidak menimpa konten yang sudah ada.

## 2026-12-07 — Pemisahan FAQ ↔ TnC final: aturan pindah ke TnC, FAQ murni tanya-jawab (umpan pemilik)

Tindak lanjut diskusi pemilik (“yang non-FAQ masuk TnC”): bukan lagi ringkasan — **empat Q&A aturan pindah utuh dari FAQ ke TnC**: pembatalan/refund, syarat pengembalian barang, garansi, dan titip barang/hangus. FAQ kini 12 Q&A murni operasional (harga all-in, label produk, jadwal proses, estimasi kirim, pembayaran/DP, request order, diskon besar, reseller) + satu baris penunjuk ke /tnc. TnC kini 8 bagian dengan teks lengkap yang dipindah (bukan ringkas). Layanan/penawaran (diskon besar, personal order, reseller) sengaja tetap di FAQ — itu info layanan, bukan ketentuan.

Catatan v2: seeder tidak menimpa halaman hasil edit CMS, jadi baris `faq` di DB v2 perlu disamakan manual (hapus baris `faq` lalu `php artisan db:seed --class=PageSeeder`) asalkan belum pernah disunting via CMS; baris `tnc` terisi otomatis lewat placeholder-auto-fill.

## 2026-12-07 — Halaman TnC diisi ringkasan formal, FAQ tetap pusat detail (umpan pemilik)

Umpan pemilik bingung: halaman tnc ada tapi kosong (placeholder) sementara semua materi T&C memang ditaruh di FAQ — di situs lama (WP) pun tidak ada halaman TnC. Rekomendasi yang dipakai: **FAQ tetap pusat tanya-jawab naratif; TnC jadi ringkasan formal yang mengikat**, karena checkbox pendaftaran (“Saya menyetujui Syarat & Ketentuan”) dan blok di halaman produk menautkan /tnc — halamannya wajib berisi.

Konten TnC disusun dari materi FAQ yang sudah ada, 7 bagian ringkas: Status Layanan (GOM, pre-order), Pesanan & Pembayaran (bukti 1×24 jam, DP 50%), Jadwal Proses & Estimasi, Pembatalan & Pengembalian Dana (refund 100% bila kuota/stok gagal), Hangus & Penyimpanan (checkout 7 hari), Garansi, Lain-lain (personal order, taut ke Kebijakan Privasi). Tiap bagian menautkan ke FAQ untuk detail. Masuk PageSeeder (placeholder-auto-fill). Terverifikasi live /tnc. Catatan: halaman `blacklist` & `reseller` di loop halaman statis juga masih placeholder — menunggu konten pemilik.

## 2026-12-07 — Konten Kebijakan Privasi masuk PageSeeder (umpan pemilik)

Umpan pemilik minta konten halaman Kebijakan Privasi diisi seperti Tentang Kami. HTML yang ditempel masih konten Tentang Kami (post-1009), jadi konten aslinya diambil langsung dari situs lama `mercatoria.id/kebijakan-privasi` (widget text-editor, 3.249 char) → dibersihkan dari markup Elementor (`class="body" dir="auto"` → `<p>`, `<h6>` → `<h3>` senada gaya `.cm-prose`, entitas kutip `&#8220;` → kutip Unicode) lalu dimasukkan ke `PageSeeder`.

Perilaku seeder: `firstOrCreate` tetap tidak menimpa halaman yang sudah disunting lewat CMS — tapi kini halaman yang masih berisi konten placeholder default (`<p>{Judul} Mercatoria.</p>`) ikut diisi konten aslinya, jadi instalasi existing (v2/VPS) cukup `php artisan db:seed --class=PageSeeder` tanpa migrasi. Terverifikasi live: /kebijakan-privasi menampilkan konten lengkap (3 paragraf intro + 3 sub-judul); kegagalan test DocComplianceRegressionTest (LAST STOCK) terverifikasi pre-existing, tidak terkait.

## 2026-12-07 — Generate varian tidak me-reload halaman lagi (umpan pemilik, gaya WooCommerce)

Umpan pemilik: klik “Buat Variasi Otomatis” selalu me-reload halaman penuh — di WooCommerce yang berubah cuma bagian varian. Akar: `goVarian()` memanggil `window.location.reload()` dan menitip pesan lewat `sessionStorage` (pola lama sebelum partial varian AJAX ada). Fix: `goVarian()` kini fetch partial `products.variants-table` → `refreshVariantsList(html)` (sama dengan alur Simpan Varians), buka tab Varian via `openTab`, tampilkan ringkasan rekonsiliasi di kotak `var-msg`, dan perbarui `data-variant-count`; reload penuh cuma jadi fallback bila fetch partial gagal. Controller `generateVariations` menambah field `variant_count` di response JSON. Handler on-load `pf-gen-msg` dibuang (kode mati). Terverifikasi live: klik generate → `performance.getEntriesByType('navigation')` tetap 1 (tidak ada reload), baris varian 0→6 langsung, tab pindah otomatis, pesan tampil di tab Varian. ProductVariableFlowTest 18/18 (assert `variant_count` ditambah); PHPStan 0; detector advisory saja.

## 2026-12-07 — Banner verifikasi di dashboard + jawaban batas akun belum verifikasi (umpan pemilik)

Umpan pemilik tanya: akun belum verifikasi bisa ngapain aja, dan di dashboard cuma ada info tanpa tombol. Jawaban batas (sesuai implementasi PRD 48.4): **katalog tetap terbuka** — browse game/produk, search, keranjang, absen, wallet, profil semuanya jalan; gerbang verifikasi cuma di **checkout** (Buat Pesanan & konfirmasi pembayaran, middleware `checkout.ready`) yang melempar ke halaman verifikasi. Tombol kirim ulang sebenarnya sudah ada di halaman `/email/verify` dan di notice checkout — tapi dashboard memang kosong.

Fix: banner verifikasi baru di dashboard (`profile/show.blade.php`, gaya `ac-note`): teks email yang belum diverifikasi + tombol **Kirim Ulang Link Verifikasi** (POST `verification.resend`, throttle 5/menit). Muncul hanya untuk `!hasVerifiedEmail()`. Revisi hari yang sama atas umpan pemilik: tombol “Buka Halaman Verifikasi” dihapus — cukup satu tombol kirim ulang (tombol kirim ulang memang sudah ada di halaman `/email/verify` dan notice checkout). Terverifikasi live: login user belum verifikasi → banner tampil satu tombol → kirim ulang → landed di /email/verify dengan flash “Link verifikasi baru telah dikirim ke email Anda.”; UserDashboardTest 9/9.

## 2026-12-07 — Pesan hasil create produk masuk kotak tab Atribut, bukan notif global (umpan pemilik)

Umpan pemilik: permintaan lama bahwa notif simpan atribut/varian harus tampil di tab masing-masing, bukan notif global. Audit `form.blade.php`: semua aksi in-place sudah scoped (`'attr'`/`'var'`) — yang lolos cuma pesan mode **create** ("Produk draft dibuat & atribut tersimpan…") yang tampil global setelah redirect karena dulu dinilai "panel tab belum tentu terbuka". Faktanya redirect selalu ke `edit#atribut` → panel pasti terbuka. Fix: pesan kini di-render ke kotak `attr-msg` di dalam panel Atribut (fallback global hanya bila hash/tipe tidak cocok) + scroll halus ke pesan setelah panel terbuka (scrollIntoView dulu gagal karena dipanggil saat panel masih hidden). Terverifikasi live 3x create produk variable: pesan di tab Atribut, pf-msg global kosong, halaman scroll ke pesan. Detector advisory saja; test UI + produk 33/33.

Catatan: pesan validasi form produk masih Inggris ("The developer id field is required.") — `ProductFormRequest` belum punya pesan Indonesia; menunggu keputusan pemilik.

## 2026-12-07 — Link verifikasi “kedaluwarsa” padahal baru: normalisasi query `&amp;` + email dev ke `mail.log`

Umpan pemilik: klik link verifikasi selalu “Link verifikasi sudah kedaluwarsa atau tidak valid” walau < 24 jam. Diagnosis: setting expire benar (`email_verification_hours` = 24 jam; config `auth.verification.expire` 60×24). Akar masalah di cara link dibuka: (1) `MAIL_MAILER=log` → email hanya ditulis di `storage/logs/laravel.log`; link di bagian HTML email memakai `&amp;` (escape HTML yang benar untuk email asli) — link yang di-copy dari situ membawa query `amp;signature=...` → signature selalu gagal; (2) host mismatch: signed URL terkunci ke host persis (`127.0.0.1:8000` ≠ `localhost:8000`).

Fix: (a) middleware baru `NormalizeAmpQuery` (alias `amp.query`) di route `verification.verify` sebelum `signed` — query dengan key `amp;*` di-bersihkan lalu redirect 302, signature validasi berjalan di request bersih; (b) channel log `mail` baru di `config/logging.php` + `MAIL_LOG_CHANNEL=mail` → email dev terkumpul di `storage/logs/mail.log` (terpisah dari log aplikasi); (c) `.env` repo utama: `APP_URL=http://127.0.0.1:8011` (dulu 8010, port tidak ada servernya — link dari CLI/tinker mismatch). Terbukti live: link `&amp;` kini memverifikasi user. Test `VerifyLinkAmpQueryTest` baru (1/1); email + UI 12/12; PHPStan 0.

Untuk v2: copy `NormalizeAmpQuery.php`, `config/logging.php`, `routes/web.php`, `bootstrap/app.php`, test; tambahkan `MAIL_LOG_CHANNEL=mail` di `.env` v2; samakan host akses v2 (buka selalu `localhost:8000` ATAU `127.0.0.1:8000`) dan sesuaikan `APP_URL`.

## 2026-12-07 — Audit flash auth/akun: terjemahan reset password + error akun jadi kartu (umpan pemilik)

Audit lanjutan pasca fix `.flash-note`: (1) pesan reset password jatuh ke Inggris ("We have emailed your password reset link.") karena `lang/id/passwords.php` tidak ada (id.json cuma 5 key paginasi) → file terjemahan broker password dibuat (sent/reset/throttled/token/user), terverifikasi live: "Kami telah mengirim tautan reset kata sandi ke email Anda." (2) `_ac-flash` masih merender error halaman akun sebagai pita `.ac-note` → kini kartu merah senada dengan kartu error di product/show dan kartu status `.flash-note`; `.ac-note` band tetap untuk catatan informatif di konten. Jalur auth lain dicek live: login error, flash lupa-password, 2FA (au-err + flash-note), verify-email — semua kartu. Test UiComponentsTest +1 (8/8), detector 0.

## 2026-12-07 — Flash status jadi kartu notice (umpan pemilik: /email/verify keliatan rusak)

`.flash-note` (layouts/app) tadinya pita full-width: bg `#f7f6f7` nyaris sama dengan bg halaman + hanya `border-top: 3px` gelap — di halaman konten sempit (/email/verify pasca klik kirim-ulang) terbaca sebagai garis gelap nyasar, bukan notifikasi. Kini kartu notice: border 1px `#ddd` penuh, radius 8px, bg putih, padding 12/16 — persis bahasa notice session di `layouts/guest`. Versi pertama pakai aksen border-left 3px; ditolak detector (anti-pattern side-tab) → dibuang. Global: semua redirect `with('status')` via layouts.app kebagian. Verifikasi live 8011 (kirim ulang verifikasi → flash tampil sebagai kartu), detector error 0 (4 warning Roboto pre-existing).

## 2026-12-06 — Validasi inline fase 3: form admin (umpan pemilik) + fix bug refactor

`data-validate data-err-class="fv-err"` dipasang di 8 form admin: users (create+edit — password divalidasi hanya saat diisi), games store, developers store, merch-categories store, hero-slides (store+update), vouchers (create+sunting). Error class per-form via `data-err-class`; CSS `.fv-err` + border `is-invalid` di `app.css`. Bug penting dari refactor `_fvErr`: baris `aria-describedby` masih memakai variabel `errId` yang sudah dihapus → `ReferenceError` di tengah handler submit → preventDefault tidak jalan → form tetap terkirim (terverifikasi live di /office/users/create, POST lolos). Diperbaiki + verifikasi ulang register (10 error, keblokir) & users create (7 error, keblokir). **LOMPOK**: form produk & Pre-order Builder (punya pipeline JS sendiri — validator generik bisa tabrakan) dan settings. Test UiComponentsTest +1 (7/7), detector hard 0, build OK.

## 2026-12-06 — Validasi inline fase 2: edit profil + ganti password (umpan pemilik)

`frontend/profile/edit.blade.php`: kedua form (Simpan Profil & Ganti Kata Sandi) kini `data-validate` — no HP format 08/628, nama 2–100, alamat 15–500, wilayah wajib, sandi baru min 10 + huruf + angka + match (label "Min 8" dikoreksi). Verifikasi live 8011 (login admin → /profile/edit): error per-field tampil, submit tidak-valid keblokir tanpa refresh, login happy-path lolos sampai OTP. Catatan: admin demo 8011 punya kota legacy "Jakarta Pusat" gak match tabel wilayah → kecamatan/kode_pos beneran kosong (value="") — validator nunjukinnya duluan; server juga akan menolak. Test UiComponentsTest +1 (6/6), detector hard 0.

## 2026-12-06 — Validasi inline form auth (fase 1, umpan pemilik)

Modul `resources/js/form-validate.js` (import di `app.js`, tanpa vite input baru — **v2 wajib `npm run build`**): form `data-validate` mendapat `novalidate` + validasi per-field — blur memvalidasi, input menyembunyikan/memperbarui error yang sudah tampil (gak nyerang saat baru mengetik), submit dengan data tidak valid DIBLOKIR tanpa refresh (fokus ke field pertama yang salah + pesan Indonesia gaya `.au-err`). Aturan JS mencerminkan server: password min 10 + huruf + angka, no_hp regex 08/628, email, min/max, date ≤ hari ini, match konfirmasi, checkbox wajib. Diterapkan di register/login/lupa-password/reset-password + `required` di checkbox agree + label password "Min 8" → "Min 10 karakter, huruf & angka" (label lama salah — server minta 10). Fase 2 (profil) & fase 3 (admin) menyusul. Verifikasi live /register di 8011 (error tampil, submit tak refresh, error hilang setelah diperbaiki) + test UiComponentsTest +1, detector hard 0.

## 2026-12-06 — Email & dokumen: kontak CS jadi cs@mercatoria.id + identitas kapital (umpan pemilik)

Footer email: "Butuh bantuan? … · mercatoria.id" → tanpa akhiran domain, kontak memakai setting `doc_email_cs` yang **default-nya diubah jadi `cs@mercatoria.id`** (berlaku untuk semua sumber: email branded, email verifikasi, order-created, invoice, receipt, packing list, preview halaman Dokumen). Tanda tangan "Salam, Tim Mercatoria" → "Salam, MERCATORIA" dan footer "© 2022 Mercatoria" → "© 2022 MERCATORIA" (branded + vendor notifications). ⚠️ Baris setting `doc_email_cs` yang SUDAH ADA di DB (v2) tidak tertimpa default — ubah manual di /office/settings → Dokumen. `email_notification` (alamat pengirim FROM) sengaja tetap info@ — belum diminta. Suite email 40/40, PHPStan 0, render email diverifikasi visual.

## 2026-12-06 — Role admin muncul di Tambah User + halaman CMS/preorder masuk log aktivitas (umpan pemilik)

**Role dropdown saat CREATE user** selalu hardcode Customer walau yang membuka super_admin (`resources/views/admin/users/form.blade.php` + validasi `UserController@store` `in:customer`). Kini super_admin melihat pilihan lengkap (Customer/Admin/Super Admin/Crush, default Customer); admin lain tetap Customer-saja. `UserFactory::superAdmin()` state baru.

**Log aktivitas**: `LogUserActivity` kini mencatat halaman CMS (`page.*`) dan halaman via catch-all yang slug-nya milik `Page`/`PreorderPage` sebagai `view_page` ("Membuka halaman …") / `view_page` — sebelumnya /faq, /preorder-baru, dll salah dicatat "Membuka katalog game" (atau tak tercatat). Label baru di `log-label`, `admin/logs/activity`, dan whitelist GA4 (`view_page`). Test ActivityLogTest +3 (33/33 keseluruhan batch), PHPStan 0.

## 2026-12-06 — Fix: navbar "Game" menyala di /preorder-baru (umpan pemilik)

Akar: route catch-all `/{slug}` bernama `catalog.game` (nama itu dibutuhkan `route('catalog.game')` untuk link game, tak bisa diganti) — halaman `preorder-baru` match situ, jadi `routeIs('catalog.game')` membuat item navbar **Game** menyala biru dan `LogUserActivity` salah mencatat "Membuka katalog game". Fix: route bernama `page.preorder-baru` (`->defaults('slug', ...)` mengikuti pola halaman statis) SEBELUM catch-all. Test UiComponentsTest +1 (halaman non-game tak match catalog.game; slug game tetap match). Verifikasi live di 8011.

## 2026-12-06 — Halaman preorder: foto item tak lagi jadi banner (umpan pemilik)

`resources/views/frontend/preorder/show.blade.php`: foto tahap Minimum Pembelian tadinya `width:100%` mengikuti kolom grid — foto tunggal/2 kolom memuar jadi banner. Kini `max-height 460px`, `max-width min(100%, 420px)`, rata tengah di selnya (acuan situs lama: foto item ±300px). Judul "Minimum Pembelian ¥N" dan catatan opsional item ikut rata tengah. Verifikasi live di 8011 dengan halaman demo 3 tahap (4 foto/2/1) — dihapus setelahnya. Detector hard 0, `PreorderPageTest` 13/13.

## 2026-12-06 — Halaman CMS dibikin boxed (kartu putih)

Umpan pemilik: halaman CMS (FAQ, Tentang Kami, TnC, dll) keliatan "telajang" — teks telanjang di canvas abu-abu tanpa wadah. `.cm-wrap` di `resources/views/frontend/page/show.blade.php` kini kartu putih: border #ececf1, radius 16px, padding 32/40, shadow halus; mobile padding dirapatkan & radius 12. Verifikasi live /faq di 8011 (screenshot).

## 2026-12-06 — Tentang Kami: konten ala situs lama

`PageSeeder` isi `tentang-kami`: logo `public/logo.png` rata tengah → judul **MERCATORIA** → 3 paragraf perkenalan (jembatan GOM sejak 2022, pre-order 100–250 hari). Centering pakai class `.cm-center` di view (bukan style inline pada h3) supaya lolos whitelist `clean_html`. Verifikasi live /tentang-kami di 8011 (logo termuat, 3 paragraf).

## 2026-12-06 — Tag produk baru: LAST STOCK (kasus #4 "stok mepet, mungkin kembali")

Istilah Inggris "Last Stock" dipilih pemilik (konsisten dengan PRESALE/LIMITED). Janji berbeda dari Limited: Limited = pasti tidak muncul lagi (termasuk versi collab, ditutup tanggal tertentu maupun sampai stok habis); Last Stock = stok amat terbatas, masih mungkin muncul lagi tapi tidak dijamin. Terpasang di 4 permukaan: detail produk (`pp-flag.is-last-stock`), kartu katalog (`pc-flag`), flag homepage & bot (`hp-flag`), pill admin (`ptag-last-stock`). Warna chip amber `#FEF3C7`/`#92400E` — aksen semantik warning, satu keluarga palet fixed. Prioritas flag homepage: Presale → Limited → Last Stock. Terapkan lewat `db:seed --class=TagSeeder` + tag di produk admin. Bundle CSS baru `app-DBVEz6cE.css` (hard refresh).

## 2026-12-06 — Halaman CMS user: lebar kolom 720 → 960px + tipografi naik

Umpan pemilik: halaman buatan menu Page terasa "kecil/boxed". `frontend/page/show` — `.cm-wrap` 720→960px, judul 28→32px, prose 15/26→16/28. Tetap tidak menyamai 1300px halaman akun karena konten ini mode baca (prosa panjang); 960 + 16px adalah batas nyaman sebelum baris teks sulit dilacak mata. Berlaku ke semua halaman CMS (FAQ, Cara Belanja, dst).

## 2026-12-06 — FAQ: konten 16 tanya-jawab dari web lama, diverifikasi lalu dipasang via PageSeeder

Sumber: dump FAQ WordPress lama (doc/kodingan/faq.txt) — substansi kebijakan dipertahankan, markup Elementor/WP dibuang total (faq_to_details menerima format `h4.faq-q` → accordion native). Yang dikoreksi agar sesuai sistem: biaya platform (Toco Rp 1, bukan "gratis"; Shopee DP 25% dari sisa, FP Rp 2.000 — default fee_*), metode bayar + ShopeePay (ada di PaymentMethodSeeder), link internal `/cara-belanja` & `/reseller`, istilah "berstatus Hangus" (bukan "menjadi milik"). firstOrCreate — halaman FAQ yang sudah ada di env lain tidak ditimpa. `FaqBlockTest` 7/7.

## 2026-12-06 — Label "Bayar di CO Marketplace" menyebut platform terpilih (Toco/Shopee)

Umpan pemilik: user lupa marketplace yang mereka pilih. Detail pesanan & invoice kini tampil "Bayar di CO Toco"/"Bayar di CO Shopee" dari kolom `orders.platform`; ringkasan checkout live-update labelnya saat radio platform berganti. Baris status dashboard ("Menunggu Pelunasan & CO Marketplace") dan halaman admin pembayaran tetap generik. `RefundPolicyTest` assertion diperbarui (2) — 9/9, `InvoiceItemAttribution`+`OrderReceipt` 9/9.

## 2026-12-06 — Settings: 5 kabel email yang mati disambungkan (audit "ubah di menu = keubah di sistem")

Audit 92 key menu Settings: semuanya beneran dibaca sistem (0 pajangan utuh), cache `app_settings_all` di-flush otomatis oleh observer `Setting::saved/deleted` (ubah → langsung nempel), `ensureDefaultSettings` `firstOrCreate` (tidak pernah reset ke default), paritas default `SettingsSeeder` vs controller identik. Sisa kabel mati di keluarga email, kini tersambung: `notif_admin_bukti_bayar` (sebelumnya toggle yang tidak pernah dibaca — bukti bayar masuk tetap kirim email admin + email cs + bell) kini mengontrol ketiga kanal di `PaymentProofService`; recipient email bukti bayar dari `email_cs` (hardcode `cs@mercatoria.id`); from-address 4 email transaksional (order dibuat/status berubah/reminder keranjang/bukti ditolak) dari `email_notification` (hardcode `info@mercatoria.id`); from email OTP admin dari `email_security`; `email_stop_reason` jadi tooltip chip "Email Pelanggan: OFF" di header admin. `SuppressCustomerEmailWhenPaused` ikut pakai `email_cs` untuk bypass-list. Semua default tidak berubah — perilaku identik selama admin tidak mengubah nilai. `PaymentProofAdminEmailTest` 3/3, settings suite 26/26, `EmailKillSwitchTest`+`AdminTopbarPauseDataTest`+`EmailTest` 8/8, `TwoFactorAdminTest`+`AdminUiFixTest` dalam batch 48/48.

## 2026-12-06 — Dashboard user: banner ulang tahun + polish progress tier

`ProfileController::show` kirim `isBirthday` + `birthdayGift` (nominal dari `setting()` — koin/voucher/min. belanja, konsisten dengan reward `user:birthday-bonus`). Di hari ultah user, di bawah header tampil banner tinta selebar baris: "Selamat Ulang Tahun, {nama depan}!" + info hadiah + tombol ke `/profile/wallet` — bukan penambah reward baru, murni ngasih tau (reward dikirim scheduler 07.00 WIB). Progress Tier: teks mentah "silver → gold" diganti chip posisi (Silver abu → panah → Gold bold), bar dibuang `max-width`-nya jadi full width, track/fill rounded + `transition width`. `_account-style` + `profile/show` + `ProfileController`; `UserDashboardTest` 9/9, `TierProgressTest`+`AdminPenaltyTest` 6/6.

## 2026-12-06 — Halaman Cara Belanja: konten alur belanja 9 step via PageSeeder

`PageSeeder` mengisi `cara-belanja` dengan panduan 9 step yang disesuaikan alur sistem: label tombol persis ("Tambah ke Keranjang", "Lanjutkan ke checkout"), DP/Bayar Penuh dipilih di checkout (bukan saat konfirmasi), batas 1×24 jam unggah bukti + konsekuensi Pembayaran Gagal/hangus koin, timer 7 hari checkout marketplace (PRD 17.5), reward koin hanya yang ada di sistem (share/undang/absen/ultah — fitur review Out of Scope v1, jadi tidak ditulis). Klaim jadwal ops "tanggal 26" dan "15.00 WIB" dipertahankan (kebijakan pemilik, bukan mekanisme sistem). Tetap `firstOrCreate` — konten yang sudah ada di env lain tidak ditimpa. `PagesTest`+`FaqBlockTest` 16/16.

## 2026-12-06 — Voucher admin: dialog Sunting kembali + pill status simetris

Alur sunting kembali ke modal `<dialog>` server-side per voucher (form `PUT` terisi server-side, tombol Batal/Simpan) menggantikan prefill form atas via JS — JS `vocEditVoucher`/`vocCancelEdit` dan hidden `_method`/`is_public` dihapus. Pill status Aktif/Nonaktif dirapikan via spacing (`py-1.5` + `leading-none`, dot `shrink-0`), badge Nonaktif ke `#F1F0F4` biar kontras dengan baris putih. Redaksi radio Distribusi diperjelas + toggle JS pakai `classList.toggle('hidden', …)`. `VoucherClaimTest`+`VoucherIssueEmailTest` 13/13.

## 2026-12-06 — Polish kecil (commit sisa kerjaan sesi lain, diminta pemilik)

`MerchCategorySeeder`: daftar keyword kategori dirampingin (buang over-matching: 'akrilik', 'gantungan', 'button badge', 'nuigurumi', dsb). View admin: hapus hint toko default di games, 2 baris penjelas di orders/index, badge nomor invoice (Roboto Mono) di order detail. `doc/cjk-subset-chars.txt` (artefak lama) dihapus. Test terkait 26/26.

## 2026-12-06 — Timeline status jadi TIMELINE CABANG (mockup disetujui pemilik)

Keluhan: riwayat status kepanjangan (bulk update item bisa 40+ baris). Desain baru: **rel utama = perjalanan status order; pergerakan item jadi cabang** yang nyandung di titik item mulai bergerak, nyambung balik saat order maju. Grup: pre-order berbagi kloter (`split_batch_no`) = satu cabang **"Kloter N"**; merch = cabang per produk; cabang >4 pergerakan memadatkan yang terlama di `<details>` (terbaru selalu terlihat).

- Migration: kolom `order_item_id` langsung masuk create `order_status_logs` (2026_10_28_120400 — diminta pemilik, karena rencana migrate:fresh; tidak ada migration tambahan). Baris lama tetap tampil via fallback grouping per teks note.
- `recordEvent` param `orderItemId`; `ProgressItemController` (update + bulk) mengisi.
- `OrderTimelineService` + komponen `x-order-timeline` (admin & frontend) + partial cabang; geometri cabang pakai elemen + inline style tanpa pseudo-element — aman-copy tanpa rebuild CSS.
- **Regresi lain dipulihkan**: `74c3e2b` tak sengaja mengubah `showNote` → note panjang event (forfeit "PRD 9.3 — tanpa undo") kembali tampil di timeline; dikembalikan ke perilaku `ac517e7` (3 test lama merah → hijau).
- Verifikasi live di 8011 dengan order demo MER-0002 (admin + frontend, screenshot), data demo dibersihkan setelahnya. Test 42/42 (OrderTimelineBranchTest baru 7 + OrderTimelineTest + OrderItemProgressTest + ProgressItemTest), PHPStan 0.

## 2026-12-06 — Fee Shopee DP 25% → 30,3% (fee marketplace naik)

Angka aktual pemilik: jual 100.000 di Shopee → bersih 76.750 (potongan efektif **23,25%**). Karena aplikasi memarkup tagihan pelunasan (`sisa × (1 + fee)`) dan Shopee memotong persentase dari harga ter-inflate, nilai setting yang benar = `fee ÷ (1 − fee)` = 23,25/76,75 = **30,29 ≈ 30,3** — bukan 23,25 (isi 23,25 → bersih cuma 94.595 dari sisa 100rb).

Diubah: `SettingsSeeder` + `SettingsController::ensureDefaultSettings` (`fee_shopee_dp` '25' → '30.3', type string agar desimal), `PageSeeder` teks FAQ customer (25% → 30,3%), PRD v4.18 → **v4.19** (6 titik: tabel fee platform, rumus estimasi pelunasan, contoh 20.6/20.7, tabel setting). `fee_shopee_fp` (flat Rp 2.000) tidak diubah.

**Untuk v2**: baris setting di DB lama tidak tertimpa seeder — ubah lewat /office/settings → Pricing → Fee Shopee DP persen → 30.3 (atau copy file + ubah setting manual).

## 2026-12-06 — Editor email digedein

`resources/views/admin/email-templates/index.blade.php` (umpan pemilik: kotak editor sempit): area ketik Quill `min-height` 320px (mobile) / 380px (desktop), tetap tumbuh mengikuti isi. Verifikasi live di 8011.

## 2026-12-06 — Editor email template jadi rich text (Quill)

`resources/views/admin/email-templates/index.blade.php` (umpan pemilik: editor masih plain): textarea monospace diganti **Quill 2 Snow** on-demand (`resources/js/email-editor.js` + vite input baru). Toolbar dibatasi ke format yang lolos whitelist `clean_html` (heading h2/h3, bold/italic/underline, warna teks & tanda, tautan, clear — tanpa list: `data-list` output Quill 2 dibuang purifier; tanpa gambar). Chip variabel sisip di posisi kursor Quill; sinkron ke hidden textarea → pratinjau live tetap segar tiap ketikan (modul men-dispatch event `input`). Verifikasi live di 8011: render + ketik/bold/chip + pratinjau ikut; semua format lolos purifier (dicek via tinker). Bonus: Roboto Mono chip & badge kode dihapus. Detector hard 0, `EmailTemplateTest` 5/5.

## 2026-12-06 — Template email umum profesional (acuan New Order WooCommerce pemilik)

Keluhan pemilik: email terlalu plain. Shell email dirombak terstruktur ala email order ekomersial namun tetap bawa identitas Mercatoria: eyebrow label tipe email + judul besar (subjek ter-render), body DB sebagai kalimat pembuka, **tabel produk** (Produk/Qty/Harga + foto 40×40), **kartu total** (baris terakhir bold), **CTA pill** otomatis saat `{{link}}` URL (tautan ekor body dibuang biar tak dobel), salam “Tim Mercatoria”. `EmailTemplateService` dapat META label/CTA per kode + `brandedData()`; `OrderCreatedNotification` kirim items+totals terstruktur; admin /office/email-templates Pratinjau & Test Send kini memakai layout persis yang terkirim (bug bonus: `contentToHtml` kini `clean_html` untuk body HTML — lubang XSS tertutup, tertangkap test lama). Verifikasi: `previewHtml(order_created)` di-screenshot — struktur tampil profesional; suite email 35/35; PHPStan 0.

## 2026-12-06 — AKAR BUG modal isi cart ketemu: whitespace-nowrap tabel diwarisi modal

Setelah fix flex (`shrink-0`) ternyata masih nimpa di v2 — debug live di :8000: dialog modal berada **di dalam `<td>`** tabel yang punya class `whitespace-nowrap`; sifat itu **diwariskan** ke semua teks modal (white-space inherited), jadi nama produk tak pernah wrap walau layout flex benar. Repro statis dengan CSS build v2 ternyata BENER (karena tanpa tabel) — membuktikan sumbernya konteks tabel. Fix permanen: `white-space:normal` inline di `<dialog>` (kebal gaya aman-copy, tanpa rebuild aset). Diverifikasi live di v2: inject style yang sama ke dialog terbuka → nama wrap 2 baris, harga rapi kanan. Commit `c6776ab`.

## 2026-12-06 — Modal Isi Cart: harga tidak menimpa nama produk

`resources/views/admin/cart-abandonments/index.blade.php` (umpan pemilik): span harga `whitespace-nowrap` tanpa `shrink-0` mensusutkan box di bawah lebar konten → overflow menimpa nama produk panjang. Span kini `shrink-0 text-right`, nama wrap di kolomnya sendiri.

## 2026-12-06 — Progress Item: bulk update status item (minta pemilik)

Item sering datang berbarengan — kini bisa bulk: checkbox per baris item (boleh lintas pesanan), bar bulk di atas tabel (pilih status → "Terapkan ke N item", tombol aktif saat ≥1 terpilih). `app/Http/Controllers/Admin/ProgressItemController@bulkUpdate` + route `POST /office/progress-item/items/bulk` (ditaruh sebelum route `{item}`): hanya item milik pesanan dlm rentang menu; transaksi DB; event timeline per item (forceNew); bell digroup per pesanan (daftar nama item); global sinkron per order setelah semua item selesai; AdminLog ringkasan. `ProgressItemTest` 19/19, PHPStan 0. Bonus: Roboto Mono (no. order & SKU) di menu ini → font sans default.

## 2026-12-06 — BUG FATAL: riwayat pergerakan item menukar produk

`app/Services/Order/OrderStatusService.php` + `app/Http/Controllers/Admin/ProgressItemController.php` (laporan pemilik): move item A lalu item B tanpa status row global di antaranya diperlakukan sbg double-submit oleh dedupe `recordEvent` → event item A dipakai ulang, badge ditimpa status item B, nama produk tetap item A (riwayat menampilkan produk yang salah). Fix: param `forceNew` di `recordEvent` — tiap move item = event sendiri. Test regresi baru di `ProgressItemTest` (16/16), PHPStan 0.

**Catatan data lama**: baris event yang sudah salah di DB demo (nama Radiant + badge Bea Cukai dari move Starlight) tidak dibetulkan otomatis — kalau perlu riwayat akurat, hapus manual baris `order_status_logs` itu via tinker.

## 2026-12-06 — Modal Isi Cart: max-width via inline style (fix full-width di v2)

`resources/views/admin/cart-abandonments/index.blade.php`: class `max-w-[640px]` belum ke-compile di CSS build v2 (arbitrary value baru butuh `npm run build`) → modal jadi full-width. Max-width dipindah ke inline style (aman tanpa rebuild aset).

## 2026-12-06 — Timeline 'Item Ada Pergerakan': hanya nama & status yang tebal

`resources/views/components/order-timeline-row.blade.php` (umpan pemilik): note format lama "Item {nama} kini {status}" dipecah — 'Item'/'kini' reguler, hanya nama produk & status yang tebal. Dipakai di detail pesanan user & admin sekaligus (komponen bersama).

## 2026-12-06 — Modal Isi Cart: nama produk utuh + modal lebih besar

`resources/views/admin/cart-abandonments/index.blade.php` (umpan pemilik): hapus `truncate` pada nama produk di modal Isi Cart (nama panjang kini wrap), modal dilebarkan 480px → 640px, list max-h 72 → 96.

## 2026-12-06 — Dashboard user: hapus link 'Semua Pesanan' di seksi Tagihan

`resources/views/frontend/profile/show.blade.php` (umpan pemilik): link "Semua Pesanan" di header seksi Tagihan Menunggu dihapus — redundan dengan tab "Pesanan Saya" di nav akun.

## 2026-12-06 — /office/reports: angka tanpa font mono

`resources/views/admin/reports/index.blade.php`: hapus `font-mono` (IBM Plex Mono) di label & angka utama 9 kartu laporan — angka kini pakai font sans default (kelanjutan preferensi yang sama di halaman payments). Impeccable hard findings 0, `AdminReportTest` 4/4.

## 2026-12-06 — Form Tambah Spammer: required email & no_hp

`resources/views/admin/spammers/index.blade.php`: atribut `required` pada input Email & No HP form Tambah Spammer (server-side di `SpammerController@store` sudah required — client-side yang hilang). Subjudul form dikoreksi dari "salah satu wajib" → "Email & No HP wajib diisi" sesuai validasi aktual. Sekalian: kolom IP address tabel ban `font-family:'Roboto Mono'` → font sans default (preferensi angka tanpa Roboto Mono). Impeccable hard findings 0; `SpammerAdminTest` + `AutoBanSpammerTest` 8/8.

**Temuan belum ditindak (menunggu keputusan pemilik):** input **"Alasan"** di form Tambah Spammer **tidak pernah tersimpan** — controller memaksa `reason = Spammer::REASON_MANUAL` dan mengabaikan input (kolom `reason` di tabel cuma nampilin badge "Manual"). Kalau mau alasan manual tersimpan dan tampil di tabel, tinggal wire `reason` input → `$data['reason']` (fallback `REASON_MANUAL`).

## 2026-12-06 — Audit menyeluruh Tutorial VPS vs repo: 9 ketidaksesuaian diperbaiki (minta pemilik)

Audit penuh `doc/Tutorial VPS Mercatoria.html` terhadap kode aktual. Ketidaksesuaian yang diperbaiki:

1. **Composer**: daftar install memuat paket yang tidak ada di repo (`maatwebsite/excel`, `spatie/laravel-activitylog`) dan versi salah (`livewire ^3.5`→**4.0**, `intervention ^3.11`→**4.4**, `dompdf ^3.0`→**3.1**, `sitemap ^7.3`→**8.0**); kurang `mews/purifier:^3.4`. Dev: PHPUnit→**Pest 5** + pint 1.27. Publish block: `Spatie\Backup` dihapus (AMANDEMEN 1a), hanya Purifier yang di-publish.
2. **NPM**: 17 paket draf (GrapesJS/Flatpickr/SweetAlert2/Chart.js/plugins Alpine/forms/typography) → **7 paket aktual** (Tailwind 4, Alpine 3.17, Quill, concurrently, dll).
3. **vite.config/app.css/app.js**: draf masih Tailwind 3 (`@tailwind base` + object config JS) → diganti arahan copy dari repo (Tailwind 4: `@import` + `@source` + `@theme`; app.js = Alpine + Quill on-demand; input vite = app.css/app.js/cms-editor.js/image-protection.js).
4. **.env**: var `IMAGE_*` dan `GA4_MEASUREMENT_ID` **tidak pernah dibaca kode** — proteksi foto/watermark & GA4 hidup di settings DB (`/office/settings`); SHIPPING_* tetap sah (dibaca config).
5. **config/mercatoria.php**: draf menulis file besar (store/order/snapshot/bell/state/coin/share/image_protection) yang **key-key-nya tidak pernah dibaca kode** — diganti file aktual kecil (shipping + mail_control) + penjelasan bahwa 79 key bisnis hidup di SettingsSeeder/`setting()`.
6. **Storage mkdir**: disamakan whitelist `ProtectedImageController` — tambah variants/payment-methods/preorder/documents; `payments` → **payment-proofs (privat)**; `backups` dihapus.
7. **SettingsSeeder row**: rate_rmb_idr 2200 → **3000** (+ faktor ongkir 0,5, fee Toco/Shopee/QRIS, dst sesuai seeder).
8. **memory_limit row**: intervention/image ^3.11 → ^4.4.
9. **Troubleshooting**: baris solusi install maatwebsite/excel diganti (paket tak dipakai; ikuti composer.json).

Plus (commit sebelumnya dalam hari yang sama): `ADMIN_SEED_PASSWORD` di .env, subseksi **8.3 Login Pertama Super Admin**, daftar **20 cron** aktual, **Langkah 9.6 Checklist Pasca-Deploy** (`soldcount:sync`, schedule:list, XFF, GA4, backup pertama), angka 54 migration/12 seeder, dan **fix `GameSeeder.php`** (`'Girls' Frontline'` tak di-escape = bloker `db:seed` di deploy).

## 2026-12-06 — Tutorial VPS diselaraskan dgn kode aktual + fix GameSeeder bloker db:seed

- **`doc/Tutorial VPS Mercatoria.html`**: .env dapat blok `ADMIN_SEED_PASSWORD` (super_admin bootstrap, min 12 karakter, catatan hapus setelah seed pertama); seksi 8 dihitung ulang (54 migration, 12 seeder — tambah Developer/Game/IndonesiaRegions 91.541 baris/OrderSequence) + subseksi baru **8.3 Login Pertama Super Admin** (OTP security@, cek role, ganti password, bikin admin lain via UI); seksi 9 memakai **daftar 20 jadwal cron aktual** (daftar 13 lama memuat command yang bahkan gak ada di kode, mis. `orders:send-pickup-reminders`); langkah baru **9.6 Checklist Pasca-Deploy** (`soldcount:sync`, `schedule:list`, supervisor, clear cache, verifikasi XFF, GA4 via /office/settings, sanity check browser, backup pertama); tabel checklist akhir disesuaikan.
- **Fix `GameSeeder.php`** (ketemu saat mengecek jalur deploy): `'Girls' Frontline'` tidak di-escape → parse error → **seluruh `db:seed` gagal** di deploy. Diperbaiki jadi `'Girls\' Frontline'`; seeder lari bersih (30 game).
- File: `doc/Tutorial VPS Mercatoria.html`, `database/seeders/GameSeeder.php`.

## 2026-12-06 — AdminSeeder: akun bootstrap langsung super_admin + password produksi min. 12 karakter (umpan pemilik)

Tindak lanjut diskusi seeder dengan pemilik: dulu seeder hanya membuat `admin` lalu super_admin pertama harus di-promote manual via tinker (chicken-and-egg di form Edit User). Sekarang:

- **Akun baru dari seeder langsung `super_admin`** — kunci master lahir dari deploy, password = `ADMIN_SEED_PASSWORD` milik pemilik; tidak ada lagi step tinker manual.
- **Produksi wajib env, kini juga minimal 12 karakter** — `ADMIN_SEED_PASSWORD` pendek ditolak gagal keras (ini password super_admin). Dev tetap `password` (non-produksi saja).
- Guard kemarin tetap: akun lama (admin/super_admin) **tidak disentuh** — re-seed tidak menurunkan role dan tidak mereset password; pen-squat customer/crush tetap gagal keras.
- Test: 5 test hijau (fresh = super_admin; re-seed idempotent & tak menurunkan role; prod env → super_admin; env pendek ditolak; pen-squat ditolak; existing tak tersentuh). PHPStan 0.
- File: `database/seeders/AdminSeeder.php`, `tests/Feature/AdminSeederTest.php`.

## 2026-12-06 — Fix keamanan AdminSeeder: pen-squat email admin tidak dipromote (ketemu pemilik)

Lubang eskalasi di `AdminSeeder`: `firstOrNew('admin@mercatoria.id')` lalu `forceFill(role: admin)` mempromote **akun siapa pun** yang keburu mendaftarkan email itu sebagai customer/crush (registrasi terbuka → squatting sah-sah). Akibatnya saat `db:seed --force` di deploy, pen-squat otomatis jadi admin dengan **password miliknya sendiri** (seeder tidak mereset password akun lama) dan **email-nya ikut terverifikasi**. Bonus: profil admin yang beneran ikut tertimpa data template tiap re-seed.

- **Akun sudah ada & sudah admin/super_admin** → seeder **tidak melakukan apa-apa** (return; profil & password milik pemilik akun).
- **Akun sudah ada tapi bukan admin** (customer/crush = pen-squat) → seeder **gagal keras** (`RuntimeException`) dengan petunjuk bereskan manual lewat /office/users — keputusan promote tidak lagi otomatis.
- Akun baru tetap dibuat seperti semula (password default dev / `ADMIN_SEED_PASSWORD` di produksi, guard lama tetap).
- Test baru di `AdminSeederTest`: pen-squat gagal dipromote + profil/verifikasi/password tak tersentuh; admin/super_admin yang ada tidak disentuh. PHPStan 0.
- File: `database/seeders/AdminSeeder.php`, `tests/Feature/AdminSeederTest.php`.

## 2026-12-06 — Polish /office/users/{id}/edit ikut house style admin (umpan pemilik, impeccable)

Form edit/tambah user masih full inline-style dan tombol kotak — beda dari halaman admin lain. Dipoles presentation-nya (data, name/id, dan JS dropdown berantai Provinsi → Kota → Kecamatan → Kode Pos tidak disentuh):

- **Kerangka house style**: latar `#F8F9FA` + breadcrumb kecil, H1 `text-xl tracking-[-0.02em]`, kartu `rounded-2xl border bg-white shadow-sm` dengan header seksi, badge role jadi pill ber-border (hijau untuk admin), tombol pill (Simpan solid `#26222f`, Kembali/Batal ghost).
- **Label seksi** "INFO AKUN"/"INFO ALAMAT" jadi small-caps `11px tracking` seperti label tabel admin; grid field `grid-cols-1 sm:2 lg:4` dengan input seragam (`.usr-input` h-40px, focus ring ink, disabled dim) menggantikan lebar inline acak (220px/250px/190px…).
- **Error box** diberi ikon `bi-exclamation-circle`; kartu Sumber Referral ikut kartu house.
- **Tombol ganda dihapus (umpan pemilik)**: "Kembali" di header dihapus — fungsinya sama dengan "Batal"; "Batal" kini tampil di footer mode Tambah maupun Edit (dulu hanya Edit).
- Browser-verified: render rapi, dropdown berantai berfungsi (pilih provinsi → kota terisi), submit tersimpan + redirect. Test `AdminUserTest` hijau; detector impeccable 0 temuan keras (10 advisory).
- File: `admin/users/form.blade.php`.

## 2026-12-06 — Isi cart ditinggalkan: modal dengan count + total (umpan pemilik, impeccable)

"Lihat isi cart" di /office/cart-abandonments tadinya `<details>` di kolom Aksi yang sempit — cart 1 item oke, tapi cart banyak bikin baris tabel menjulur dan nama produk melecet. Kini jadi **modal `<dialog>` per user** (pattern sama dgn dialog voucher):

- **Count di tombol**: "Lihat isi cart (6 produk)" (pill, konsisten dgn tombol Ingatkan/Hapus) — admin tahu isinya sebelum membuka (beda dari kolom Item yang menjumlah qty, makanya pakai kata "produk").
- **Modal isi cart**: header "Isi Cart — {nama}" + "N produk · terakhir diubah {waktu}", list baris produk **dengan thumbnail** (foto varian kalau ada, fallback foto produk, fallback ikon `bi-image` — pattern sama dgn tabel produk) dan **nama varian sebagai baris kedua** di bawah nama produk, qty × harga + sejak d/m H:i di kanan; cap tinggi + scroll (`max-h-72 overflow-y-auto`) untuk cart super banyak; footer **Total** nilai cart + tombol Tutup; Escape/×/klik backdrop nutup sendiri.
- Catatan: gambar varian di data asli disimpan di `products/var-*.ext` (folder yang sama dgn produk) sehingga tayang via whitelist `/storage/*` yang ada — tidak perlu route baru.
- File: `admin/cart-abandonments/index.blade.php`. Detector impeccable: hanya advisory pre-existing (ukuran font seksi lama).

## 2026-12-06 — Redesign /office/payments: modal breakdown DP/FP/Pelunasan + fix tolak dobel (umpan pemilik, impeccable)

Halaman verifikasi pembayaran dirombak: tabel daftar pembayaran (No. Pesanan, Pelanggan, Tipe, Metode, Nominal, Status, Upload, Detail) + modal `<dialog>` per pembayaran berisi bukti transfer, blok "PEMBAYARAN INI" (nominal, tipe, uploader, meta verifikasi/alasan tolak), dan **blok RINCIAN PESANAN** yang bikin admin aware posisi pembayaran: scheme (DP/Full Payment), nilai barang, sudah diterima (DP·Pelunasan dipisah), refund, **sisa pelunasan** (atau "Lunas"), proyeksi "kalau pembayaran ini diterima → sisa X / Rp 0 — lunas", biaya CO marketplace sebagai info harga (bukan pembukuan), dan tabel item. Footer pending: input alasan tolak + tombol Tolak/Terima (terima solid hijau); non-pending: ringkasan hasil + tombol Lihat Pesanan.

- **Breakdown dihitung di controller** (`PaymentController::index`): `max(0, total − verified(DP+FULL+SETTLEMENT) − refund selesai)` per order — rumus sama dengan halaman order user, sekali dihitung per order, eager-load `order.user/items.snapshot/payments/refunds/verifier`.
- **Bukti transfer**: klik pada file buka viewer `office.payment-proofs.show` (bukan lagi langsung download file mentah).
- **Bug fix — tolak dobel 500**: `OrderPaymentController@reject` selalu memanggil `changeStatus('menunggu_pembayaran')`; kalau order sudah di `menunggu_pembayaran` (bukti kedua setelah tolak pertama) → `InvalidOrderTransitionException` → 500 dan pembayaran tak pernah tertolak. Sekarang transisi di-skip bila status sama (pattern sama dgn OrderStatusController, umpan 5 Des). Browser-verified end-to-end: tolak dengan alasan tersimpan (`rejected` + `reject_reason`), terima tetap jalan.
- **Footer tombol-link**: "Buka detail pesanan →" kini tombol ghost (`pay-btn-ghost`) konsisten dengan aksi lain, sejajar Tolak; form reject/verify dipisah jadi dua form mandiri (tanpa atribut `form=` yang rawan). CSS `.pay-link` dihapus.
- File: `Admin/PaymentController.php`, `Admin/OrderPaymentController.php`, `admin/payments/index.blade.php`. Test: `AdminPaymentGuardTest` hijau; PHPStan 0.

## 2026-12-05 — Menu admin baru "Progress Item": geser status per item (umpan pemilik)

Satu order bisa berisi banyak item yang dikirim official di waktu berbeda, tapi pemilik sering lupa item itu punya siapa. Menu baru `/office/progress-item` (sidebar → Transaksi, ikut list-check) adalah **antrian padat satu baris per item** (bukan kartu per order — 50 order tetap bisa di-scan): tab status global dengan count (Pembayaran Diterima s.d. Bea Cukai + Semua), pencarian (no_order/produk/SKU/varian/toko), dan tiap baris: 📷 foto • nama • varian • 🏪 store • SKU • qty • **dropdown status per item** (auto-submit). Identitas pembeli sengaja tidak ditampilkan — cukup di halaman order detail (keputusan pemilik).

- **Global = item terendah (PRD 18)**: order tetap tampil sampai SEMUA item `sampai_wh_indonesia`, lalu global otomatis naik dan order takeout (WA ke pembeli tetap di halaman order — bukan per item).
- **Item boleh mundur, global hanya maju** (keputusan pemilik): recompute global di `OrderStatusService::syncGlobalFromItems()` — item tanpa status dianggap mengikuti status order; loncatan >1 tahap berjalan bertahap lewat rantai transisi sah `changeStatus()` (satu pintu: timeline + bell buyer + side-effect); mundur diabaikan.
- Dropdown hanya status progres (LIFECYCLE) — status terminal (gagal/refund/hangus) lewat jalurnya sendiri. AdminLog tercatat per perubahan item; flash info menyebutkan bila global ikut naik.
- File: `Admin/ProgressItemController.php` (baru), `OrderStatusService@syncGlobalFromItems` + `nextStepToward`, route `office.progress-item.*`, view `admin/progress-item/index.blade.php`, entri nav. Test: `ProgressItemTest` 10 test (lihat item, 403 customer, item maju/global ikut, global tak mundur, loncatan bertahap, takeout + bell buyer, item null ikut order, rentang menu, tab filter, pencarian).
- Perbaikan antar-peer: `NavListCacheAndMerchSeedingTest` disesuaikan ke ambang kategori 5 (peer `d8155bb` menaikkan ambang tapi hanya update `MerchCategoryTest`).

Suite penuh 1295/1296 (1 skip MySQL).

## 2026-12-04 — Chip tag Limited & Presale berwarna di /office/products (umpan pemilik, impeccable)

Kolom Tag di tabel produk sebelumnya semua abu (`#F1F0F4`) — Limited & Presale tak bisa dibedakan sekilas. Kini keduanya memakai hue yang sama dengan flag di kartu produk frontend (`product-card.blade.php`): **Limited** merah (#FFF5F5 / #9E2B25), **Presale** biru (#E1F5FE / #0277BD); tag lain tetap netral. Gaya chip konsisten dengan chip Split Box yang sudah ada; markup dipindah ke kelas `.ptag` (style block di atas tabel) supaya tak mengulang inline style per baris. Kontras ≥4.5:1; tidak ada test yang mem-pin markup lama.

## 2026-12-04 — Semua alur autentikasi tercatat di /office/auth-logs (umpan pemilik)

Gap liputan Log Sistem ditutup. Sebelumnya hanya login sukses/gagal/terkunci/spammer + logout yang tercatat; kini:

- **Tebakan OTP salah** (`TwoFactorController@verify`): tiap POST kode salah → `AuthLog::record(login_failed, ..., 'kode OTP salah')`; tebakan ke-5 (OTP dihanguskan) → alasan 'kode OTP dihanguskan'. Tanpa ini brute force OTP admin tak terlihat di log — counter lama hanya di cache. Label baru di blade: "Kode OTP salah", "Kode OTP hangus (5× salah)".
- **Registrasi** (`RegisterController@store`): `AuthLog::register` (label lama "Daftar Akun" akhirnya terpakai).
- **Minta reset password** (`ForgotPasswordController@store`): aksi baru `password_reset_requested` — dicatat apa pun status emailnya (tanpa user_id), anti-enumerasi tetap utuh karena respons identik.
- **Reset password** (`ResetPasswordController@store`): sukses → `password_reset` dengan user_id; gagal (token basi/email tak terdaftar/throttle) → `password_reset` dengan alasan 'token invalid' / 'email tidak terdaftar' / 'terlalu sering meminta reset'.
- **Verifikasi email** (`VerifyEmailController@verify`): aksi baru `email_verified`.
- Label baru di `auth.blade.php`: "Minta Reset Kata Sandi" (biru), "Email Terverifikasi" (hijau). Konstanta baru di `AuthLog`: ACTION_REGISTER, ACTION_PASSWORD_RESET_REQUESTED, ACTION_PASSWORD_RESET, ACTION_EMAIL_VERIFIED.

Test: `AuthLogAuthFlowTest` (6 test: register/minta reset/reset sukses/token invalid/verifikasi email, termasuk email tak terdaftar tetap tercatat tanpa notifikasi) + 2 test di `TwoFactorAdminTest` (tebakan salah tercatat; 5× salah = OTP hangus + entri ke-5 'dihanguskan'). TwoFactorAdminTest 18/18; PasswordResetTest+LoginTest+AuthLogAuthFlowTest 29/29.

## 2026-12-04 — Download invoice tercatat di Log Aktivitas & Log Admin (umpan pemilik)

Label "Unduh Invoice" di `/office/activity-logs` sudah lama ada di view, tapi controller tak pernah mencatat aksinya — halaman selalu kosong untuk aksi ini.

- **User** (`Frontend/OrderController@invoice`): track GA4 manual diganti `ActivityLog::record('download_invoice', 'Unduh invoice {no}', ['no_order' => ...])` — GA4 tetap terkirim via mirror otomatis ActivityLog.
- **Admin** (`Admin/OrderController@invoice`): paritas packing list — `AdminLog::record(..., 'download_invoice', 'Order', id, 'Download Invoice')` + GA4 `admin_download_invoice`.
- Test regresi: `InvoiceActivityLogTest` (2 test — catatan: route admin adalah `office.orders.invoice`, bukan `orders.invoice` yang redirect).

## 2026-12-03 — Jalur backend "Catatan perubahan" dihapus (lanjutan umpan pemilik)

Lanjutan commit 473e6c6: setelah input UI dihapus, jalur backend-nya ikut dibongkar — rule `note` dilepas dari `OrderStatusFormRequest` dan `OrderStatusController` berhenti meneruskan catatan ke `changeStatus()`. Admin kini ganti status cukup pilih status + Perbarui Order. **Kolom `order_status_logs.note` dipertahankan** karena dipakai sistem untuk penjelasan otomatis timeline pesanan customer ("Bukti bayar diverifikasi", "Lewat 1x24 jam tanpa bukti bayar valid", "Denda tidak dibayar sampai batas", dsb.) — pemilik diinfokan; bila mau dihapus penuh, teks-teks itu ikut hilang. Test UAT yang kirim `note` saat patch status disesuaikan. Target admin order/timeline/UAT 73/73.

## 2026-12-03 — Detail order admin: field "Catatan perubahan" dihapus + kartu Pelunasan hanya untuk DP (umpan pemilik)

Umpan pemilik di `/office/orders/{no}`: (1) field "Catatan perubahan" di kartu Aksi Order tidak dibutuhkan — dihapus dari semua order; (2) kartu "Pelunasan & Denda" masih muncul untuk FP padahal pelunasan marketplace cuma relevan untuk DP.

- **Catatan perubahan**: input note di kartu Aksi Order dihapus (ubah status cukup pilih status + Perbarui Order). Kolom `note` di `order_status_logs` & backend tidak diubah — timeline tetap bisa menampilkan note dari penulisan sistem/inject.
- **Pelunasan kondisional**: kartu judul `Pelunasan & Denda` untuk DP, `Denda & Hangus` untuk FP; blok Pembayaran (Web)/Pelunasan marketplace + tombol "Tandai Pelunasan Diterima" hanya dirender untuk scheme dp. Halaman Inject menyusul: kartu jadi `Denda & Hangus` (placeholder pelunasan di form kosong tidak berguna) — paritas judul kartu inject↔detail dipertahankan (test urutan kartu tetap hijau).
- Detail teknis: judul kondisional memakai `{!! !!}` karena `{{ }}` di atribut komponen kartu ter-escape ganda (h2 di component meng-escape lagi).

Suite penuh 1214/1216 — satu-satunya fail CartTest berasal dari WIP peer (cart/index.blade.php belum ter-commit), bukan perubahan ini; target terkait admin order/timeline/inject/refund 80/80 hijau.

## 2026-12-03 — Nomor order UAT loncat ke MER-9398: seeder mengabaikan rentang factory 9001–9999

Laporan pemilik: urutan Pesanan Saya menampilkan `MER-0001` lalu `MER-9398` — "bug fatal". Telusuri DB UAT (read-only): ada order `MER-9397` (30 Nov) tanpa item & pembayaran dengan user Faker — data OrderFactory (band 9001–9999) yang nyemplung di DB UAT dari sesi capture uji; `OrderSequenceSeeder` mem-take max dari SEMUA order `MER-*` sehingga counter tersinkron ke 9397, lalu checkout asli 3 Des mendapat `MER-9398`. (Order `MER-0001` asli dibuat 2 Des sebelum counter ke-sync.)

- **Keputusan pemilik**: order `MER-9397`/`MER-9398` di-skip (biarkan); yang penting urutan ke depan benar.
- **Koreksi UAT**: `order_sequences.last_number` disetel ke 1 → order berikutnya `MER-0002`, urut lagi (satu UPDATE, disetujui pemilik).
- **Fix akar (dev + v2)**: `OrderSequenceSeeder::maxExistingSequence()` kini mengecualikan rentang factory 9001–9999 dari scan max. Aman: order bisnis hanya bisa bernomor 9xxx bila counter sudah melewati 9000 (counter ≥ nomor manapun di rentang itu), jadi pengecualian tidak pernah menurunkan posisi asli — tapi data uji yang nyemplung tidak bisa lagi menulih counter. Test regresi baru di `OrderNumberTest` (factory 9397/9001 diabaikan; order bisnis 0002 tetap dihitung). 5/5 (+1 skip MySQL by-design).

## 2026-12-03 — BE notes tuntas: label platform packing list dari setting + riwayat koin dipaginasi + laporan tahan filter tanggal terbalik

Tiga catatan lama di changelog diselesaikan sekaligus (permintaan pemilik "gas semua"):

- **`doc_platform_label` (BE note Packing List)** — setting baru group `document`, format `kode=Label,kode=Label` (default `toco=Toco,shopee=Shopee`). Helper baru `doc_platform_label()` di helpers.php membaca setting itu; packing list PDF kini pakai helper (bukan array manual di blade) — platform baru yang belum terdaftar tetap tampil pakai ucfirst, bukan kosong. Alat Desain Dokumen belum punya field UI untuk ini (setting editable via DB); field form menyusul bila pemilik minta. Test baru di DocumentDesignTest: label dari setting + fallback platform tak dikenal.
- **Riwayat koin dipaginasi (catatan audit 28 Nov)** — `ProfileController::coins()` kini `paginate(30)` (sebelumnya `get()` semua transaksi — makin berat seiring umur akun). Pager memakai `vendor.pagination.catalog-pager` (cgp-*) yang sama dengan Pesanan Saya; tab filter klien (Aktif/Akan Expired/Riwayat) tetap beroperasi pada halaman terlihat. Test baru `CoinsPaginationTest` (30/halaman + pager + halaman kedua 5 baris).
- **Laporan tahan filter tanggal terbalik (catatan audit 28 Nov)** — `ReportController::index()`: bila `from > to`, rentang dibalik rapi (startOfDay/endOfDay masing-masing) sehingga chart & kartu menghitung rentang benar; sebelumnya `range(0, negatif)` menghasilkan dua titik tanggal aneh. Test baru di AdminReportTest (from > to → view data dibalik, chartData 2 titik).

Suite penuh 1214/1215 (1 skip MySQL); phpstan 0.

## 2026-12-03 — Route pesanan pelanggan pindah ke /profile/orders + halaman detail/bayar menyatu kosakata akun (permintaan pemilik)

Pemilik memindahkan view Pesanan Saya ke `frontend/profile/index.blade.php` (folder orders digabung ke profile — "1 kesatuan") dan meminta URI route mengikuti. Dikerjakan FE:

- **URI route** area pesanan pelanggan kini di bawah `/profile/orders`: list `/profile/orders`, detail `/profile/orders/{no_order}`, bayar `/profile/orders/{no_order}/pay`, invoice & receipt mengikuti. **Nama route TIDAK berubah** (`orders.index/show/pay/invoice/receipt/payments.store/payment-options.update`) — semua `route('orders.*')` di blade/service/test tetap valid, tidak ada yang perlu diubah di sisi pemanggil.
- **Redirect legacy 302** `/orders`, `/orders/{no}`, `/orders/{no}/pay|invoice|receipt` → `/profile/orders/...` (link di email/notifikasi lama yang sudah terkirim ke inbox tidak jadi 404; bisa di-301 saat produksi).
- **URL hardcoded** di 4 service (link notifikasi OrderStatusService, RefundService, SplitBoxService; robots.txt disallow di HomeController) diperbarui ke `/profile/orders/...`. Email baru otomatis ikut karena memakai `route()`.
- **40 file test** dengan URL langsung `/orders/...` dipatch ke `/profile/orders/...`.
- **Halaman detail (`frontend/order/show.blade.php`) & bayar (`frontend/order/pay.blade.php`)** ditulis ulang ke kosakata area akun `ac-*` (box akun, section header #fbfbfb, ac-table, ac-btn/ac-link/ac-note, fokus keyboard bertema) — selaras dashboard/Pesanan Saya. Logika tidak berubah: form unggah bukti, anti double-submit, GA4, file picker, timeline status (komponen `x-order-timeline-row` tetap). CSS mati `od-card/head/table/cta`, `pay-title/meta/card/actions` dihapus dari app.css; yang tersisa hanya `od-sum`, `od-tl/od-dot` (dipakai komponen timeline), `#file-label`, `pay-submit/spinner`, `pay-qr`.
- **TIDAK disentuh**: `frontend/order/invoice.blade.php` & `receipt.blade.php` (dokumen cetak, wilayah peer), admin `/office/orders/*`.

**Catatan BE:** kalau ada integrasi eksternal/link cetak yang membukus URI `/orders/...` langsung (tanpa `route()`), pakai `/profile/orders/...` mulai sekarang; legacy redirect 302 menutup email lama.

## 2026-12-03 — Desain Dokumen: upload logo terkunci test regresi (alur upload ternyata belum pernah ditest)

Laporan pemilik: "tiap upload logo, gak terganti secara permanen" — didiagnosa berlapis. Temuan: alur upload logo di repo ini SEHAT di semua lapisan — probe test-kernel (POST → setting terisi + file fisik nyimpan di `storage/app/private/documents/` + `setting()` kebaca balik + logo lama terhapus) DAN probe lewat HTTP server asli (login admin via curl + OTP dari log → POST multipart `php -S` → sukses). Controller versi lama (yang masih di v2) juga dingetes dengan swap sementara: sama-sama sukses. Di UAT (v2) yang nyata: DB tidak punya satu pun row `doc_logo_path`/`doc_logo_size` (sementara controller/blade v2 masih versi lama — controller belum punya `logo_size`), dan TIDAK ADA satu pun tulisan `doc_*` sejak 1 Des 23:03, jadi percobaan simpan hari ini gak pernah sampai ke controller (blade ter-sync 22:47 kemungkinan setelah percobaan terakhir pemilik). Karena alur upload logo belum pernah ada testnya (di sinilah bug kelas ini lolos), ditambahkan test regresi `upload logo tersimpan permanen`: logo pertama → path setting + file fisik ada; logo kedua → path berganti dan file pertama dibuang. Dokumentasi pas dari penyelidikan; v2 perlu disinkronkan controller terkini lalu dites ulang oleh pemilik (bila masih gagal, perlu console browser pemilik). Test DocumentDesign 3/3.

## 2026-12-03 — Test flaky nama acak + catatan flaky peer dituntaskan

Catatan peer 1 Desember ("AdminUiFixTest flaky-per-seed") dieksekusi: `toContain($customer->name)` → `toContain(e($customer->name))` di AdminUiFixTest (nama acak bisa ber-apostrof, ter-escape di HTML). Test 7/7 hijau.

## 2026-12-03 — Pre-order: thumbnail daftar tidak ter-geprek + banner & periode jadi wajib

- **Thumbnail daftar** `admin/preorder/index`: `120×44 object-fit:cover` (crop geprek) → **120px lebar, kotak 4:1 `object-fit:contain` + latar `#F9FAFB`** — proporsi banner asli utuh, tanpa potong, baris rapi seragam.
- **Banner & periode wajib** (keputusan pemilik): `cms-editor.js` menahan submit form preorder bila banner belum diunggah / tanggal mulai–selesai kosong → modal Info "Lengkapi dulu: …" + fokus/scroll ke input yang kurang; bonus: guard tanggal selesai ≥ tanggal mulai. BE tak berubah (guard level UX). Kupastikan di server asli: kosong → alert muncul tanpa navigasi; terisi tanggal → alert cuma soal banner.

## 2026-12-03 — Halaman publik /preorder-baru ikut gaya aslinya (mercatoria.id)

`frontend/preorder/show.blade.php`: judul **"PREORDER AKTIF"** kini tampil (sebelumnya `sr-only`) — besar, uppercase, tengah, Roboto ~56px (clamp 30–56px), ink `#26222f` — dan **garis pembatas putus-putus 1px** antar blok banner (`.preorder-divider`, margin 40px), meniru situs asli (Elementor: h2 56px/600 + divider dotted 1px hitam, tanpa garis sebelum banner pertama). Kupastikan render 2 blok: judul + tepat 1 garis di antara. Test 32/32.

## 2026-12-03 — Redesign halaman Pre-order (index + form) ke standar halaman admin lain

Dua file `admin/preorder` diselangkan ke DESIGN-ADMIN: wrapper `p-4 sm:p-6 lg:p-8` (ganti `max-w-5xl` tanpa padding); header h1 20px + subline + ritme 24px; **Kembali** pill ghost di form; tombol `+ Tambah Banner`/`Simpan Banner`/`+ Tambah Tahap` → **pill**; kartu daftar diberi head **"Daftar Banner Pre-order"** h2 16px/700 + subline + chip jumlah banner; token tabel `#F9FAFB` (ganti `#F1F1F3/#FBFBFB`), padding sel 16px 20px; badge status ber-titik + biru `#E8F5FA/#0C6FA6`; empty state ikon bi-images 40px; Hapus banner ganti `confirm()` browser → **`data-confirm` di FORM** (PRD 30); sub-blok tahap ikut konvensi `.dv-sub`; catatan foto `#eee/6px` → `#ddd/8px`; select status 38px + **fix bug `@selected` tanpa `>`** (label option Draf/Terbit kosong). Struktur BE sendiri (`$pages`, satu banner per entri) tak berubah. Kupastikan visual: index kosong + form create (Kembali, kartu, pill, select). Test 24/24.

## 2026-12-03 — Fix: dua modal konfirmasi bertumpuk & submit ganda di Verifikasi Pembayaran

Akar: **dua sistem konfirmasi global aktif bersamaan** di halaman admin — `app-modal.js` (dipakai frontend & tombol Livewire split-box, atribut `data-confirm-title/text/danger`) DAN `x-admin.confirm-modal` (PRD 30) — dua-duanya memasang listener `submit` global untuk `form[data-confirm]`. Di halaman ber-dialog native (detail pembayaran) keduanya terpicu: satu terlihat, satu tersembunyi di bawah top layer; alur ESC/batal bisa meloloskan **submit kedua** yang kena guard `abort(422)` backend (pembayaran sudah terverifikasi) — halaman error mentah. Fix: intersepsi form di `confirm-modal` kini `e.stopImmediatePropagation()` — satu penjaga per form admin; `app-modal.js` tetap pegang konfirmasi tombol/klik Livewire di split-box & frontend (tak tersentuh). Reproduksi penuh di server asli: klik Terima → tepat satu dialog → satu POST → sukses. Test 21/21.

## 2026-12-03 — Polish halaman Verifikasi Pembayaran + modalnya ke standar sistem

Sisa deviasi dikunci ke sistem: tombol **"Terima Pembayaran" hijau solid -> tinted** (`#E8F5E9/#167A3D`, hover `#CDE8D4`) mengikuti "Proses" Pengembalian Dana — solid hanya untuk ink; padding sel tabel 14 -> **16px 20px** (padankan Daftar Pesanan); head modal 20 -> **16px 24px** (padankan head dialog Voucher); tombol tutup kelas `.pay-close` dengan hover ink + focus ring tema; input alasan tolak dapat focus ring ink (`.pay-input`); dialog kini `aria-labelledby` no. order; fokus awal dialog = tombol Terima (`autofocus`) — bukan tombol tutup yang sebelumnya dapat ring default browser. Kupastikan visual di browser (tabel + modal pending). Test 20/20.

## 2026-12-03 — Fix: modal konfirmasi kalah dari dialog halaman (Verifikasi Pembayaran tak bisa diverifikasi)

`admin/confirm-modal` jadi **`<dialog>` native (showModal)** — sebelumnya div fixed `z-index:9999` yang selalu kalah dari `<dialog>` halaman yang dibuka `showModal()` (top layer > semua z-index), sehingga di halaman Verifikasi Pembayaran modal "Terima pembayaran ini?" muncul di belakang dialog detail dan tak bisa diklik. Sekarang dua dialog bertumpuk rapi: dialog halaman di bawah, konfirmasi di atas. Paritas perilaku dipertahankan: ESC/klik luar/Batal menutup, tombol bahaya merah `#9E2B25` vs ink, mode Info (adminAlert) tanpa Batal, intersepsi `form[data-confirm]` & `data-confirm-dynamic` tak berubah. Kupastikan di browser: dialog detail + konfirmasi tumpuk, semua tombol tercapai klik. Test 24/24.

## 2026-12-03 — Baris "Store:" dihapus dari tabel item Detail Pesanan (admin)

Baris `Store: {nama_toko}` di bawah nama produk diganti jadi varian saja: sub nama produk sekarang **varian (bila ada, kosong bila tidak) + SKU** — info toko tidak lagi tampil per-item. Test order admin 14/14.

## 2026-12-03 — Label Pengiriman (PDF) diselaraskan ke dunia Packing List

`admin/orders/shipping-label.blade.php` (kerjaan BE, render Dompdf A5) selaras ke comp Official Receipt ala Packing List: **header kembar** — kiri logo (pakai setting `doc_logo_size`, sebelumnya hardcoded 40px) atau fallback brand 26px letterspace + tagline "Merch For Better Future"; kanan judul besar **"Label Pengiriman"** uppercase warna aksen + metadata (No. Order mono, Tanggal Order format "d F Y", Platform hijau #047857) menggantikan header kecil "No. Order"; paper margin/padding dipadankan (12px / 32px); footer ditambah **baris kontak** (● mercatoria.id ✉ `doc_email_cs`) sama seperti Packing List. Alamat "Dikirim Kepada" tetap inti dokumen (beda dari packing list — keputusan pemilik). PDF 1 halaman kupastikan render; test AdminProductCrud 26/26.

## 2026-12-03 — Audit halaman admin ronde 6: Developer, Game, Tag ikut diluruskannya (pemilik mengizinkan menyentuh file WIP)

Pemilik mengizinkan menyentuh file yang semula WIP. Sisa yang menyimpang di `developers/games/tags/index.blade.php`: **head kartu h2 16px/600 → 700** (Tambah Developer/Game/Tag + Daftar ×2 ×2); **kartu catatan bawah** border #F9FAFB → #ddd (×3). Sisanya sudah dalam bahasa standar (header 20px, th token, dv-sub, dialog, bulk). Perhatian: komit file ini mengikutkan perubahan teks/copy yang sedang menggantung dari sesi lain (rewording slug-hint & copy) — memang bagian dari file yang sama. Test 15/15 (AdminDeveloperBulk, AdminGamesBulk, CrudUAT).

## 2026-12-03 — Audit halaman admin ronde 5: ritme jarak antar-blok (permintaan pemilik)

Sweep lanjutan: ritme jarak antar-blok 32px (mb-8/mt-8 Tailwind) → 24px (mb-6/mt-6) di Dashboard (baris kartu stat & blok bawah) dan baris kartu stat Voucher — menyamakan halaman lain yang memakai 24px. Sisanya dinyatakan bersih: token warna lama tidak tersisa di blade admin (di luar file WIP peer & dunia mock invoice document-design), judul dialog 15px/600 konsisten antar halaman, semua radius-8 sisa adalah input/select. Test 8/8 (Landing, AdminVoucher, AdminDashboardData/Stat).

## 2026-12-03 — Audit halaman admin ronde 4: head kartu & empty state (permintaan pemilik)

Sweep lanjutan: **head kartu h2 16px/600 → 700** (20 tempat) di Rank, Kirim Gift, Template Email, Kategori Merch, Pre-order Builder, Produk form, Pengaturan Sistem, Toko — menyamakan bobot head "Daftar X" ala Users/Vouchers; **subtitle Detail Pesanan** 14 → 13px + titik; **empty state tanpa ikon** diberi ikon 40px #ddd — Rank (Belum ada pelanggan) & Spammers ×2 (Belum ada data spammer / Tidak ada IP terban); ikon empty state tanpa warna di Log Aktivitas & Produk diberi #ddd; judul 2 modal Pengaturan (Kill-Switch, Email Test) 18px/600 → 16px/700 ala dialog lain. h3 sub-label 14px di panel Pengaturan dipertahankan (hierarki dalam sub-block). Test 36/36 (Spammer, Rank+Gift, SettingsFormCoverage, AdminProductCrud).

## 2026-12-03 — Audit halaman admin ronde 3: label form & pill tersisa (permintaan pemilik)

Sweep lanjutan: **label formulir 13px #555** (48 tempat) → token 12px #757575 di Users form, Produk form, Pengaturan Sistem, Pre-order Builder, modal Kirim Gift — ronde kemarin cuma mengganti kemunculan pertama per file, kini semua; **th #757575 → #555 + letter-spacing** di Kloter SplitBox (6) & tabel Rank (1); **tab Log Sistem ×3 file** dari radius 8 (kotak) → pill 9999px (tidak tertutup shim layout karena berupa <a>, bukan <button>); **tombol tersisa di Produk** (Tambah Produk + ikon, Reset, Sunting per-baris, Preview) → pill; frame bukti bayar & ikon mata di Pesanan radius 8 → 9999/12px. Sisa radius-8 terverifikasi hanya input/select & dunia mock invoice (disedemakan). Test 51/51 (AdminLog, AdminProductCrud, AdminUser, AdminSettings, SplitBoxBatchesPage).

## 2026-12-03 — Audit halaman admin ronde 2: wrapper lama & badge tersisa (permintaan pemilik)

Lanjutan sweep: **wrapper lama** `background:#F8F9FA; min-height:100vh; padding:24px` (padding statis, tidak responsif) → `p-4 sm:p-6 lg:p-8` di Orders index/inject/show, Pengaturan Sistem, Kloter SplitBox (body layout sudah #F8F9FA, wrapper lama jadi redundan); **badge "Selesai"** di Detail Pesanan masih #CDE8D4 → #E8F5E9 (satu-satunya sisa token lama). Hover #CDE8D4 di tombol success (Voucher/Refund/Cart) dipertahankan — itu hover standar #E8F5E9. Radius-8 tombol sudah dikawal rule global di layout (9999px !important). data-confirm terverifikasi semuanya di FORM. Test 12/12 (AdminOrder, SettingsFormCoverage, SplitBoxBatch).

## 2026-12-03 — Audit menyeluruh halaman admin: sisanya yang menyimpang dibereskan (permintaan pemilik)

Sweep semua blade admin (file WIP peer dilewati). Ditemukan & difix: **header lama** (h1 24px/jarak 40px) di Input Order, Detail Pesanan, Pengaturan Sistem, Kloter SplitBox, Pre-order Builder, Produk (subtitle 14→13px); **kartu border #F9FAFB tak terlihat** → #ddd di panel Pengaturan (st-nav + semua settings-panel), Kloter SplitBox, 3 kartu Pre-order, kartu catatan Stores & Merch Categories; **token warna lama** di badge status Detail Pesanan (sama dengan index: biru in-progress, gagal/hangus/refund, selesai), error box #991B1B → #9E2B25 (Payment Methods, Pre-order), tombol hapus per-inv di Produk ke pill #FFF5F5/#F3C4C4, hover #FEE2E2 → hover:border-#9E2B25 (Voucher, Cart Abandonment), hover mata #DBEAFE → #E8F5FA (index Pesanan); jarak header Log Sistem ×3 & Laporan 40 → 24px. Inner sub-block .dv-sub (#F9FAFB) sengaja dipertahankan — itu konvensinya. Test 43/43 (AdminOrder, SettingsFormCoverage, Landing, AdminProductCrud, AdminProductVariantsTable).

## 2026-12-03 — Daftar Pesanan: diselaraskan ke bahasa desain admin (permintaan pemilik)

Polish `admin/orders/index.blade.php` (chips status, bulk action, dan pagination tetap utuh): header h1 24 → 20px + letter-spacing + subtitle berakhir titik + jarak 40 → 24px; tumpukan "gumpalan" border #F9FAFB (filter, bulk, tabel nyambung radius 16/16-0-0/0-0-16) dipecah jadi tiga kartu mandiri border #ddd dengan jarak 20px; kartu tabel diberi head **"Daftar Pesanan"** + subline + chip jumlah; th ke #555 letter-spacing 0.08em; badge status ber-titik warna + token dirapikan (selesai #CDE8D4 → #E8F5E9; gagal/hangus/refund #FEE2E2–#FCE7F3 → #FFF5F5/#9E2B25; biru in-progress #DBEAFE/#1E40AF → #E8F5FA/#0C6FA6); Reset jadi pill ghost; empty state ber-ikon 40px. Logic bulk & filter tidak berubah; test AdminOrder + CatalogOrderUAT 19/19.

## 2026-12-03 — Verifikasi Pembayaran: dari kartu bertumpuk jadi list + modal detail (permintaan pemilik)

Umpan: "mending list lalu klik salah satu listnya dan keluar modal yg isinya kayak skrg". Halaman `admin/payments/index.blade.php` dirubah strukturnya: daftar **tabel** satu baris per pembayaran (No. Pesanan mono, Pelanggan nama+email, Metode+Tipe, Nominal, Status badge ber-titik, Upload, Aksi tombol pill **Detail**) — klik baris (atau tombol Detail) membuka **dialog** berisi isi kartu verifikasi yang lama: info pelanggan + total, tabel item pesanan, bukti transfer (klik buka tab baru) + meta upload/metode/tipe/status, dan footer aksi — Terima Pembayaran pill hijau, Alasan tolak + Tolak pill merah, atau status "sudah diproses" + Lihat Pesanan. Semua form verifikasi/reject tetap POST ke route yang sama (BE tidak berubah); tabel list pure-presentation, modal per-pembayaran di-render Blade seperti pola dialog voucher. Test AdminOrder + AdminAccess + PaymentProofServe 16/16; modal kupastikan terbuka di browser.

Polish `admin/payments/index.blade.php` (struktur kartu-per-pembayaran dipertahankan): wrapper `p-4 sm:p-6 lg:p-8`, header h1 24 → 20px + letter-spacing + subtitle 13px; kartu border #F9FAFB → #ddd; badge status ber-titik warna + token dirapikan (Terverifikasi #CDE8D4 → #E8F5E9, Ditolak #FEE2E2/#991B1B → #FFF5F5/#9E2B25); th tabel item ke #555 letter-spacing 11px uppercase; semua tombol jadi pill — Terima Pembayaran (radius 8 → pill), Tolak (pill ghost-danger), Lihat Pesanan (pill ghost); alasan tolak #991B1B → #9E2B25; empty state ber-ikon 40px. Alur verifikasi/tolak + alasan + bukti bayar tetap utuh. Test AdminOrder + AdminAccess 12/12.

## 2026-12-03 — Pengembalian Dana: redesain penuh ke bahasa desain admin (permintaan pemilik)

Redesain `admin/refunds/index.blade.php` dari gaya lama (h1 24px, kartu border #F9FAFB tak terlihat, aksi text-link underline-on-hover) ke comp world: wrapper `p-4 sm:p-6 lg:p-8`, header h1 20px + subtitle berakhir titik; kartu filter border #ddd; kartu tabel ber-head **"Daftar Pengembalian Dana"** + subline ("Proses atau tolak permintaan yang masih menunggu.") + chip jumlah permintaan; th #555 letter-spacing; badge status ber-titik warna (Requested amber / Completed hijau / Rejected merah); aksi **Proses** (pill hijau) & **Tolak** (pill merah) menggantikan text-link, dengan konfirmasi `data-confirm` tetap; baris Rejected/Completed menampilkan teks status di kolom aksi; kolom baru **Dibuat** (tanggal permintaan); empty state ikon 40px #ddd. Logic BE & konfirmasi tidak berubah; test Refund + AdminRefundsIndex 14/14.

## 2026-12-03 — Voucher: diselaraskan ke bahasa desain admin (permintaan pemilik)

Polish `admin/vouchers/index.blade.php`: gap ganda antara kartu stat dan kartu formulir (mb-8 + mt-6 = 56px) dirapatkan jadi 24px (jarak header tetap lega sesuai catatan pemilik di file); semua label formulir (Buat Voucher Baru + dialog Sunting + dialog Terbitkan) dari 13px #555 → 12px #757575 sesuai token; catatan bawah tabel yang berisi catatan developer ("Kolom Tipe dihapus karena…") diganti catatan pengguna: "Voucher diterbitkan per pelanggan — masa berlakunya dihitung sejak diterbitkan." Kartu stat, badge Aktif/Nonaktif, badge Publik, tombol pill Sunting/Terbitkan/Hapus, dan dialog tetap utuh. Test AdminVoucher 3/3.

## 2026-12-03 — Keranjang Ditinggalkan: diselaraskan ke bahasa desain admin (permintaan pemilik)

Redesain `admin/cart-abandonments/index.blade.php`: halaman sudah memakai token warna/font comp — yang kurang adalah struktur. Perbaikan: jarak header 40px → 24px, jarak bawah kartu stat 32 → 24px; kartu Filter diberi head **"Filter & Pencarian"** + subline ("Saring daftar keranjang dengan periode, status, dan kata kunci."); head tabel **"Daftar Keranjang"** diberi subline ("Dikelompokkan per pengguna — yang paling baru ditinggalkan di atas.") dengan chip jumlah di kanan. Kartu stat (Potensi Omzet/Minggu Ini/Total Semua), badge status (Ditinggalkan amber / Sudah follow-up biru), tombol pill Ingatkan/Follow-up/Hapus, dan detail isi cart di bawah baris tetap utuh. Test CartAbandonment 5/5.

## 2026-12-03 — Pengguna: toolbar jadi Hapus Terpilih (hapus massal), Simpan Perubahan pensiun (permintaan pemilik)

Umpan: "harusnya bukan tombol Simpan Perubahan tapi hapus bulk ya kan sudah kita ubah tadi". Benar — toolbar halaman Pengguna kini **Hapus Terpilih** (danger pill, disabled sampai ada baris tercentang). **Perubahan BE**: endpoint baru `POST office/users/bulk-delete` → `UserController@bulkDestroy` (JSON, guard sama dengan destroy per user: akun sendiri / super_admin / user berriwayat order dilewati dengan alasan, bukan menggagalkan semuanya; AdminLog per user "Hapus massal pengguna") + route `office.users.bulk-destroy` (konvensi sama dengan games/developers/stores bulk-delete). Konfirmasi dialog: daftar nama yang akan dihapus + ketik **HAPUS**; hasil menampilkan jumlah terhapus + yang dilewati beserta alasannya, lalu reload. Konsekuensi: karena Simpan Perubahan hilang, select peran di tabel juga dipensiunkan — kolom Peran jadi badge baca-saja berwarna; pengeditan peran satu-satunya lewat halaman Sunting. Test permanen baru `AdminUserBulkDeleteTest` (guard order/super_admin/self + payload kosong + customer ikut terhapus) — bersama CrudUAT & SuperAdminRole 24/24.

## 2026-12-03 — Pengguna: Peran & Status berwarna per level (permintaan pemilik)

Umpan: "kolom Peran dan Status warna tiap level/rank beda-beda biar keliatan bedanya". Di `admin/users/index.blade.php`: Peran kini badge berwarna per level — Crush pink (#FDF2F8/#BE185D), Pelanggan biru (#EFF6FF/#1D4ED8), Admin ungu (#EDE9FE/#6D28D9), Super Admin gelap (#26222f/putih) — makin tinggi makin gelap; select peran yang bisa diedit ikut mewarisi warna level-nya dan berubah real-time saat diganti (JS `applyRoleColor`). Status bertambah titik warna di badge (MVP hijau, ONS biru, Grace amber, Ex abu, Blocked merah). Test CrudUAT + SuperAdminRole 21/21.

## 2026-12-03 — Pengguna: nama & email tidak bisa diedit di tabel (umpan pemilik)

Umpan: "nama dan email di list tidak bisa diedit, edit hanya bisa dari tombol Sunting". Di `admin/users/index.blade.php`: sel Nama/Email kembali jadi teks biasa (nama 14px 500 #26222f, email 13px #757575, selaras No HP), input inline dihapus; satu-satunya kolom yang bisa diedit di tabel adalah Peran. JS Simpan Perubahan ikut disesuaikan: baris dibanding hanya lewat select peran, nama/email dikirim dari `data-name`/`data-email` baris agar validasi PUT tetap terpenuhi; teks head, footer kartu, dan catatan bawah direvisi. Edit nama/email/detail lain satu-satunya lewat halaman Sunting (form). Test CrudUAT + SuperAdminRole 21/21.

Kolom Status = `current_state` pelanggan (MVP/Ex/ONS/Blocked/Grace) yang dipindah dari halaman Peringkat Pelanggan (komit 20bdfd0, keputusan pemilik: "rank hanya data belanja").

## 2026-12-03 — Pengguna (index/create/edit): diharmoniskan ke desain admin (permintaan pemilik)

Redesain `admin/users/`: (1) **index** — wrapper `p-4 sm:p-6 lg:p-8`, header h1 20px + subtitle berakhir titik + chip Admin/Pelanggan + tombol pill Tambah Pengguna; kartu cari border #ddd + label 12px #757575 + tombol pill Cari/Reset; kartu tabel ber-head "Daftar Pengguna" ("Sunting langsung di baris — lalu Simpan Perubahan.") + toolbar bulk + th #555 letter-spacing + tombol Sunting/Hapus pill + dialog Hard Delete & modal umpan balik tombol pill; catatan bawah border #ddd. (2) **form (create/edit)** — wrapper, h1 20px, tombol Kembali pill dengan ikon, kartu form head diberi subline "Lengkapi data lalu simpan perubahan.", label 12px #757575, error box color #9E2B25, tombol Simpan pill + Batal pill, box referral border #ddd. Dropdown berantai provinsi/kota/kecamatan/kode pos & semua logika JS tetap utuh. Test CrudUAT + SuperAdminRole + Spammer + Rank 30/30.

## 2026-12-03 — Modal Kirim Gift hanya di Rank (umpan pemilik)

Umpan pemilik: modal Kirim Gift tempatnya hanya di /office/customers/rank, tapi masih muncul di area Pengguna. Faktanya di repo: index Pengguna memang tidak pernah memuatnya (kemungkinan yang dilihat pemilik salinan v2 lama atau form edit), tapi **users/form** (Edit Pengguna) memang masih memuat modal gift untuk pelanggan — dihapus dari sana, beserta variabel `$vouchers` dari `UserController::edit()` (import Voucher ikut dibersihkan). Kirim Gift kini hanya dari Rank (include tunggal di rank.blade.php). Test permanen baru di CustomerRankGiftTest: rank memuat "Kirim Gift", users.index & users.edit tidak. Test Rank+Gift 6/6.

## 2026-12-03 — Rank Pelanggan: status dipindah ke Pengguna (umpan pemilik)

Umpan pemilik: di Rank yang dibutuhkan hanya seberapa banyak dia belanja — status (MVP/Ex/ONS/Blocked/Grace) tempatnya di Pengguna. (1) **rank.blade.php**: filter Status dihapus (sisa: Pencarian, Tier, Urutkan, Arah), badge status dihapus dari kolom lencana (kini kolom **Tier** dengan badge tier saja), kartu Filter diberi head "Filter & Urutan" + subline "Peringkat dihitung dari belanja valid — tanpa tagihan gagal & hangus.", tombol Ekspor/Terapkan pakai kelas pill rk-btn, th diseragamkan #555 + letter-spacing. (2) **CustomerRankController**: kolom Status dihapus dari CSV ekspor (header + baris) dan `current_state` dihapus dari select; filter param `state` dihapus dari query. (3) **users/index**: kolom **Status** baru setelah Peran — badge `current_state` pelanggan (MVP hijau, Ex abu, ONS biru, Blocked merah, Grace amber; bukan customer = —), eager-load `customer:user_id,current_state` di UserController (hindari N+1). Verifikasi screenshot kedua halaman: rank tanpa status, users menampilkan Grace/MVP/—. Test Rank+Gift & UserState 7/7.

## 2026-12-03 — Spammer: diharmoniskan ke desain admin (permintaan pemilik)

Redesain `admin/spammers/index.blade.php`: wrapper `p-4 sm:p-6 lg:p-8`, header h1 20px + subtitle berakhir titik + chip "N Diblokir / N IP Terban" di kanan. Form Tambah jadi kartu ber-head ("Isi email atau No HP — salah satu wajib diisi.") dengan field dalam sub-blok abu (label 12px #757575) + tombol pill Tambah di bawah — paritas Metode Pembayaran/Banner Slider. Dua tabel diberi head ("Daftar Spammer" / "IP Terban" + subline), th 11px/600 #555 + letter-spacing 0.08em, kartu border #ddd overflow hidden; badge Diblokir diselaraskan ke token merah (#FFF5F5/#9E2B25, sebelumnya #FEE2E2/#991B1B); chip Permanen gelap dipertahankan; baris IP terkait tetap sub-blok #F9FAFB dengan chip pill + tombol Bebaskan; tombol Buka Blokir / Forever Delete / Bebaskan jadi pill ghost & danger; dialog Forever Delete tombol pill. Semua logika utuh (unblock, forever delete dgn konfirmasi ketik email, pagination). Test Spammer + AutoBan 8/8.

## 2026-12-03 — Halaman CMS (index/create/edit): diharmoniskan ke desain admin (permintaan pemilik)

Redesain ketiga halaman `admin/pages/`: (1) **index** — wrapper `p-4 sm:p-6 lg:p-8`, header h1 20px + subtitle berakhir titik + tombol pill "Buat Halaman Baru"; daftar dari kartu terpisah jadi SATU kartu "Daftar Halaman" ber-head ("Halaman berstatus Terbit langsung tampil di URL slug-nya.") dengan baris per halaman (judul + slug mono + meta kiri; chip Publish/Draf + tombol pill Edit ghost & Hapus danger kanan), separator #F9FAFB, empty state di dalam kartu, dialog hapus ikut tombol pill. (2) **create/edit** — wrapper, header h1 20px + subtitle (edit diberi subtitle yang semula tidak ada), kartu form border #ddd, label 12px #757575, tombol pill: Simpan (primary + ikon), Preview (ghost + ikon), Kembali (ghost + ikon panah, bukan teks underline), dialog preview tombol Tutup pill + border #ddd. (3) **Bug diperbaiki**: dropdown Status di create/edit sejak semula cacat markup — tag `<option>` tidak pernah punya `>` penutup (`@selected(...)Draf</option>`) sehingga teks Draf/Terbit ketelen jadi atribut dan dropdown tampil KOSONG; kini `@selected(...) > Draf</option>` dan opsi terverifikasi tampil (Draf/Terbit, selected benar) di browser sungguhan. Test Pages + CrudUAT 23/23.

## 2026-12-03 — Banner Slider: diharmoniskan ke bahasa Tag/Dev/Game (permintaan pemilik)

Redesain `admin/hero-slides/index.blade.php`: wrapper `p-4 sm:p-6 lg:p-8`, header h1 20px + subtitle berakhir titik + chip Aktif/Nonaktif. Form Tambah jadi kartu ber-head ("Gambar banner rasio 16:9 — dipotong otomatis di beranda.") dengan sub-blok abu + dv-grid 2 kolom (Gambar upload rasio lebar | Urutan + hint + Status toggle 40x22), tombol pill "Tambah Slide" di bawah — satu bahasa dengan halaman Tag/Developer/Game. Daftar slide: kartu tunggal "Daftar Slide" dengan baris per slide (gambar 200px kiri, Urutan + Status toggle + #id tengah, tombol pill Simpan ghost / Hapus danger kanan), separator #F9FAFB, empty state di dalam kartu. Bonus bug: `data-confirm` semula di TOMBOL Hapus sehingga modal konfirmasi global (PRD 30) tidak pernah muncul — hapus langsung tanpa konfirmasi; kini atribut pindah ke hidden delete form (paritas halaman produk) dan modal terverifikasi muncul di browser sungguhan. Upload JS (validasi tipe/5MB, preview, drag-drop) tetap utuh. Test HeroSlide + Upload + ImageWebp 13/13.

## 2026-12-03 — Metode Pembayaran: form pakai bahasa dv (Tag/Dev/Game) + lebar kolom tabel (umpan pemilik)

Umpan pemilik: (a) kolom Kode & Nama di tabel terlalu lebar — Instruksi yang harusnya melebar; (b) di form, Nama Pemilik jangan kelebaran; (c) samakan form dengan Tag/Developer/Game/Merch-Cat karena inputnya mirip-mirip. (a) Tabel diberi lebar kolom eksplisit: Kode 120px, Nama 170px, Tipe 140px, Detail 180px, Instruksi tanpa lebar (menyera ruang sisa), Aktif 70px. (b+c) Form Tambah dirancang ulang ke bahasa dv-* yang sama dengan halaman Game: sub-blok abu #F9FAFB + grid 3 kolom (150px | 1fr | 1fr) — kolom 1: Tipe + Status toggle, kolom 2: Kode (mono) + Nama, kolom 3: detail kondisional (bank: Nama Bank, No. Rekening, Nama Pemilik — masing-masing lebar kolom, tidak ada lagi flex:1 yang melebar; QR: frame upload 120px + tombol pill "Upload QR" gaya Game), di bawahnya baris dv-row "Instruksi" (input max 480px) lalu tombol pill Tambah. Bonus perbaikan logika: sebelumnya ada DUA input bernama `instructions` (di blok bank dan blok QR) yang sama-sama terkirim — PHP mengambil yang terakhir (blok QR tersembunyi) sehingga instruksi bank dari form tidak pernah kesimpen; kini instruksi jadi SATU input di luar blok kondisional. Toggle tipe JS pakai display default (bukan flex) sesuai struktur dv-col. Verifikasi: form ↔ tabel screenshot, switch tipe Bank↔QR diklik di browser sungguhan (bank hilang, QR muncul). Test PaymentMethodAdmin + ModulesUAT 11/11.

## 2026-12-03 — Metode Pembayaran: diharmoniskan ke desain admin (permintaan pemilik)

Redesain `admin/payment-methods/index.blade.php` menyusul dashboard/laporan/log: wrapper `p-4 sm:p-6 lg:p-8`, header h1 20px + subtitle 13px berakhir titik, kartu border #ddd radius 16, tombol berubah jadi pill (Tambah, Simpan Perubahan, Hapus Terpilih, tombol modal), label form 12px #757575, header kartu form diberi subline "Pilih tipe dulu — kolom detail mengikuti tipe yang dipilih.", th tabel 11px/600 #555 + letter-spacing 0.08em, catatan bawah jadi sub-block #F9FAFB border #ddd. Semua logika tetap utuh: form kondisional bank/QR, upload QR (form + per baris), edit inline, bulk save/hapus, toggle aktif, modal umpan balik, empty state. Tabel scroll horizontal di mobile (terverifikasi 390px), form stack. Test PaymentMethodAdminTest + ModulesUAT 11/11.

## 2026-12-04 — Polish `/office/settings`: bersihkan markup yatim di seksi Pengiriman (umpan pemilik, impeccable polish)

Laporan pemilik: ada bug UI di halaman Pengaturan Sistem. Akar: sisipan field "Faktor Ongkir Batam → Jakarta" (dd34a37) masuk di tengah struktur field lama sehingga meninggalkan ekor yatim `<span>Rp/kg</span></div></div>` — tag penutup tanpa pembuka membuat DOM tak seimbang (label "Rp/kg" liar muncul di posisi salah + risiko struktur seksi berantakan di bawahnya). Tiga baris ekor dihapus; struktur field kini rapi (input + unit `× tarif` ditutup lengkap).

Terverifikasi via render: jumlah `<div>` buka/tutup seimbang 247/247 di HTML final, "Rp/kg" tampil tepat 2× (CN→Batam & Batam→Jakarta), field faktor ditutup unit sendiri. Suite penuh 1255/1256 (1 skip MySQL).

## 2026-12-04 — Timeline "Perubahan Status" di admin disatukan dengan desain halaman pelanggan (umpan pemilik, impeccable)

Laporan pemilik: timeline status di detail pesanan admin "agak susah dibaca" — titik kecil, meta tanggal uppercase mono 11px, note menempel di baris meta. Desain admin & frontend di `OrderTimelineRow` kini **satu markup bersama** (desain pelanggan yang terbukti nyaman): rail 2px + titik 14px dengan cincin lembut pada entri terakhir, status 15px (terkini 600 + pill hijau "Saat ini"), meta 12px biasa, dan note admin sebagai chip abu `od-tl-note`. Kelas `od-*` global di app.css — layout admin sudah memuat app.css, jadi tanpa CSS baru. Kartu memakai `<ol class="od-tl">` (tanpa rail garis kiri ganda). Test OrderTimelineTest yang mem-pin kelas lama (bg-ink/bg-rule/text-gray-700) diperbarui mem-pin desain bersatu; suite 1254/1255 (1 skip MySQL).

## 2026-12-04 — Lanjutan: gambar bukti besar & caption dihapus dari kartu Pembayaran (umpan pemilik)

Umpan lanjutan pemilik: setelah digabung, gambar bukti besar + caption "Bukti pembayaran MER-xxxx — Rp xxx · Verified" jadi redundan karena tabel riwayat sudah memuat tipe/nominal/bukti/status. Gambar & caption dihapus; kartu kini berisi: (1) baris aksi Verifikasi/Tolak dengan pengantar "Ada bukti menunggu verifikasi — lihat lewat kolom Bukti di tabel" hanya bila ada bukti pending, (2) tabel riwayat pembayaran. Judul kartu diseragamkan "Riwayat Pembayaran" di detail & Inject (paritas terjaga).

## 2026-12-04 — Detail pesanan: Riwayat + Bukti Pembayaran jadi satu kartu "Pembayaran"; label CO Marketplace tanpa "Estimasi"; nominal tak pernah Rp 0 (umpan pemilik)

Permintaan pemilik atas halaman detail pesanan (admin):
1. **Riwayat Pembayaran & Bukti Pembayaran digabung** jadi satu kartu berjudul "Pembayaran" di posisi Bukti Pembayaran (kolom kanan): gambar bukti + tombol Verifikasi/Tolak di atas, tabel riwayat pembayaran (tipe/nominal/bukti/status) di bawahnya. Kartu kolom kiri yang tersisa cukup "Perubahan Status" (timeline). Halaman Inject mengikuti pola yang sama (paritas urutan kartu detail↔inject dipertahankan — test AdminOrderTest).
2. **"Estimasi CO Marketplace" → "CO Marketplace"** — nilai dari marketplace itu angka pasti dari inject/antrian, bukan perkiraan.
3. **Nominal pembayaran tak pernah Rp 0** — bila record pembayaran tak menyimpan `amount` (data lama/injekan), tampilan jatuh ke wujud harganya: **denda** untuk bukti denda, **tagihan web** (total FP / uang muka DP) untuk sisanya; berlaku di caption bukti maupun kolom Nominal tabel riwayat.

Suite penuh 1255/1256 (1 skip MySQL).

## 2026-12-04 — Aksi pesanan gak lagi senyap: flash sukses untuk ubah status, verifikasi & tolak bukti bayar (umpan pemilik)

Laporan pemilik: update pesanan terasa "tombol mati" — gak ada notif sukses, reload gak keliatan (redirect balik ke halaman yang sama persis). Akar: `OrderStatusController::update` tidak pernah mengirim flash — satu-satunya aksi di halaman detail pesanan yang diam (ubah tanggal, tarik alamat, pelunasan, hangus, hapus semua kasih flash). Ditemukan juga dua jalur senyap lain di `OrderPaymentController`: verifikasi sukses & tolak sukses (kasus spesial-nya justru dikasih flash).

- Ubah status → `Status order diperbarui ke {label}.`
- Verifikasi sukses → `Bukti bayar diverifikasi — pesanan lanjut ke Pembayaran Diterima.`
- Tolak sukses → `Bukti bayar ditolak — customer dinotifikasi beserta alasannya.`
- Test regresi: flash ubah status (InvalidTransitionHandlingTest), verifikasi & tolak sukses (AdminPaymentGuardTest — jalur normal: bukti diupload dulu supaya transisi sah). Suite penuh 1255/1256 (1 skip MySQL); phpstan 0.

## 2026-12-04 — Command audit alamat `regions:audit`: laporkan profil yang tak cocok daftar wilayah (pilihan pemilik, read-only)

Pemilik memilih opsi 1 dari dua tawaran: laporan saja, tanpa auto-fix. Command `regions:audit` (read-only) memeriksa SEMUA user beralamat terhadap isi `indonesia_regions` saat ini dan melaporkan: nama provinsi/kota/kecamatan yang tak ada di daftar (dengan kandidat terdekat via LIKE supaya gak menebak), id `*_id` yang tidak sinkron dengan nama tersimpan, dan kode pos yang bukan milik kecamatan itu. Opsi `--user=` untuk memeriksa satu user.

- Output contoh: `[user #3] Budi — kota: "Jakarta Selatan"` + `→ kandidat: Kota Jakarta Selatan`.
- Tidak mengubah data apa pun; perbaikan tetap manual via Edit Profil (nilai lama kini tampil sebagai opsi warisan sejak dd2dcf8).
- Test baru AuditRegionNamesTest (nama lama + kandidat; user sehat; kode pos salah). Catatan teknis: `expectsOutputToContain()` Laravel memakai satu ekspektasi per write() — baris masalah & kandidat ditulis terpisah. Suite penuh 1249/1250 (1 skip MySQL); phpstan 0. Insiden: file sempat dikarantina Avast untuk kedua kalinya (exclusion repo ditambahkan pemilik).

## 2026-12-04 — Fix cascade wilayah: nilai lama yang tak cocok daftar wilayah tidak lagi memicu 404 & merusak form (umpan pemilik)

Laporan pemilik: di Edit Profil, dropdown Kota kosong dan Kecamatan berubah jadi text input. Console: `GET /api/regions/districts/ 404` — URL tanpa id. Akar: nilai kota tersimpan di profil tidak cocok dengan daftar wilayah saat ini (tabel `indonesia_regions` pernah di-reseed, mis. 'Jakarta Selatan' vs 'Kota Jakarta Selatan'); JS cascade tetap melanjutkan fetch kecamatan dengan `kota_id` kosong → 404 → `fallbackInput()` mengubah Kecamatan jadi text input, kota dibiarkan kosong.

Perbaikan di `frontend/profile/edit.blade.php` dan `admin/users/form.blade.php`:
- `fillSelect()` kini **mengembalikan status match**; bila nilai tersimpan tidak cocok, nilai itu ditampilkan sebagai **opsi warisan** ("... — pilih ulang dari daftar") tanpa id — user tetap melihat nilai lamanya dan diminta memilih ulang.
- Cascade hanya melanjutkan fetch level berikutnya bila level di atasnya **benar-benar match** (id terisi); bila tidak, level bawah tetap tampil dengan nilai lama sebagai opsi warisan.
- Guard `!id.value` ditambahkan di semua change-listener sebelum fetch — id kosong tidak pernah lagi menghasilkan request 404.
- Register page tidak terdampak (tanpa nilai tersimpan) tapi kini juga ter-guard.

Server-side sehat: keempat endpoint `/api/regions/*` diverifikasi balikin data lengkap di :8000 dan :8010. Suite penuh 1237/1238 (1 skip MySQL); cascading diverifikasi di browser (pilih provinsi → kota terisi; id kosong → guard, tanpa request).

## 2026-12-03 — Fix OTP admin terkirim 2x: debounce 10 detik + guard double-submit tombol Masuk (umpan pemilik)

Laporan pemilik: kode OTP admin dikirim 2x. Akar: tombol "Masuk" di halaman login tidak punya guard double-submit — POST /login tereksekusi 2x (double-click / Enter+click), setiap POST sukses langsung `TwoFactorController::issue()` → 2 email; rate limiter hanya menghitung percobaan GAGAL sehingga tidak mencegat. Efek terburuk: kode ke-2 menimpa kode ke-1 di cache sehingga email pertama otomatis mati (admin ngetik kode lama = salah terus).

- **Debounce di `issue()`**: cache `admin_otp_cooldown:{id}` 10 detik — POST /login kedua memakai kode yang masih hangat (tetap valid) tanpa email kedua. `resend` memakai `force:true` sehingga selalu mengirim kode baru (throttle 5/menit di route tetap menjaga); cooldown lewat = kode baru.
- **Guard double-submit** di `resources/views/auth/login.blade.php`: tombol submit dinonaktifkan segera saat form dikirim.
- Test baru di TwoFactorAdminTest: double-submit → 1 email & kode pertama tetap valid; resend dalam cooldown → kode baru; login ulang setelah cooldown lewat → kode baru. Suite penuh 1234/1235 (1 skip MySQL).

Catatan insiden: file ini sempat hilang dibersihkan Avast (false positive, nama file terkunci delete-pending; dilepas lewat taskkill php.exe + restore Avast) — server :8000/:8010 sempat mati dan dihidupkan ulang.

## 2026-12-03 — "Auto-generate" jadi "Sinkronkan Kategori": tombol kini mengkategorikan produk, bukan cuma bikin kategori (umpan pemilik)

Laporan pemilik: dari 6 produk, klik auto-generate hasilnya 0 — karena tombol lama HANYA membuat kategori baru, tidak pernah meng-assign produk ke kategori; produk tanpa pasangan malah dibiarkan NULL sehingga cuma terlihat di "Semua Produk" dan menghilang dari semua tab kategori. Aturan anti-sampah ≥3 produk juga bikin 6 produk bernama unik tidak menghasilkan kategori apa pun.

Tombol diganti jadi **Sinkronkan Kategori** dengan tiga fase untuk semua produk aktif yang belum punya kategori (`merch_category_id` null):
1. **Match keyword** — kategori yang kuncinya cocok (nama + slug) langsung di-assign.
2. **Kategori baru** — kata bersama dipakai ≥3 produk yang belum match dibuat jadi kategori, produknya ikut di-assign (aturan anti-sampah tetap: tanpa segmen `[...]`, nama/slug game jadi stoplist, stoplist kata pengisi set/vol/item/...).
3. **Sisa masuk "Other"** — tidak ada lagi produk yang menghilang dari semua tab kategori; kategori Other dibuat otomatis bila terhapus.

Produk yang SUDAH punya kategori tidak disentuh (pilihan manual dihormati). Flash kini informatif: `Sinkronisasi kategori: 2 produk dikategorikan ke kategori lama, 1 kategori baru (Photocard), 2 produk masuk Other.` Command `merch:auto-categories` ikut format baru. Test di MerchantCategoryTest diperluas (match lama, Other, produk berkategori tak disentuh, kategori baru berisi produknya); suite 1226/1227 (1 skip MySQL); phpstan 0.

## 2026-12-03 — Fix auto-generate kategori merch: nama game, '[]', dan kata sampah tidak masuk lagi (umpan pemilik)

Laporan pemilik: hasil "Auto-generate dari produk" aneh — nama game & tanda `[]` ikut jadi kategori. Akar masalah di `MerchCategoryService::autoGenerateFromProducts()`: pemecah kata tidak kenal `[ ] :` sehingga nama produk `[REVERSE:1999] Radiant Memoir...` menghasilkan "kata" pertama `[reverse:1999]` yang langsung jadi nama kategori; semua kata nama produk ditanam sebagai keyword; nama game tidak difilter.

Aturan baru:
1. **Semua segmen `[...]` dibuang** dari nama produk sebelum dipilah — tag game tidak pernah jadi kategori/keyword.
2. **Nama/slug semua Game jadi stoplist** — kata yang sama dengan (bagian dari) nama game tidak boleh jadi kategori.
3. **Ambang frekuensi**: kata hanya jadi kategori bila dipakai **≥ 3 produk** yang tidak match kategori manapun — nama unik satu produk tidak boleh.
4. **Stoplist kata pengisi**: set, vol, item, merch, goods, official, original, limited, size, edition, spesial, dst. tidak jadi kategori walau sering muncul.
5. Keyword kategori baru = **kata bersama itu saja** (bukan semua kata nama produk), sehingga matching berikutnya tetap presisi.

Test baru di MerchCategoryTest (tag game & bracket tidak masuk; nama game tidak jadi kategori; kata <3 produk ditolak; produk match seeded tidak diproses) + NavListCacheAndMerchSeedingTest disesuaikan ke ambang 3 produk. Suite penuh 1222/1223 (1 skip MySQL); phpstan 0. Catatan: kategori sampah hasil generate lama di DB tetap harus dihapus manual via CRUD — generator baru tidak membersihkan yang lama.

## 2026-12-03 — Dokumen baru: LABEL PENGIRIMAN khusus gudang + keputusan atas BE notes packing list (permintaan pemilik)

Pemilik memutuskan tiga catatan BE "belum bisa dari FE" di entri Packing List:
1. **Seksi Pengiriman (resi/ekspedisi/berat-dimensi): DIBUANG** — gak perlu masuk dokumen.
2. **Kolom "Kondisi saat pack" (OK/defect): DIBUANG** — pemilik cukup butuh tahu barang ada/gak, dan itu sudah dicover centang isi paket yang ada.
3. **Label Pengiriman: DIBUAT.**

**Label Pengiriman** = dokumen kecil terpisah khusus gudang yang nempal di bungkusan, memuat alamat pembeli — justru kebalikan packing list yang sengaja tanpa alamat (privasi customer tetap terjaga di dokumen cetak lain). Isi: brand/logo, No. Order + tanggal, platform (via `doc_platform_label`), nama penerima, **alamat lengkap** (alamat + kecamatan/kota + provinsi + kode pos, baris kosong dilewati), No. HP, jumlah jenis barang + rujukan ke Packing List. Kertas **A5** (`setPaper('a5')`), gaya comp bar 3 warna + font comp (`@font-face` file://).

- Route `GET office.orders/{no}/shipping-label` → `OrderController@shippingLabel` (admin only, customer 403) + tombol "Label Pengiriman" di header detail order.
- `AdminLog` `download_shipping_label` + GA4 `admin_download_shipping_label`.
- Test regresi baru di AdminProductCrudTest (PDF 1 halaman %PDF + admin ok / customer forbidden + isi alamat/HP/order tercetak + AdminLog). Suite penuh 1221/1222 (1 skip MySQL); phpstan 0.

## 2026-12-03 — Desain Dokumen: dokumen PACKING LIST (permintaan pemilik)

Sampai sekarang alat Desain Dokumen hanya menaungi invoice; packing list sudah ada (PDF dari OrderController::packingList) tapi tidak menyatu dengan dunia desain comp. Dibuat: (1) **Mock di preview** — kartu Preview kini punya toggle segmented "Invoice / Packing List"; chip skenario FP/DP/Refund disembunyikan saat mode Packing List (skenario hanya relevan untuk invoice). Mock packing list kertas A4 (794px, aspect-ratio 210/297) gaya comp: bar 3 warna, brand + wordmark fallback (logo ikut slider Ukuran logo), judul PACKING LIST warna aksen + metadata (No. Order, Tanggal Order, Pembeli, Platform: Toco), tabel centang isi paket (kolom kotak centang ✓, Produk & SKU mono, Varian, Qty), kotak Catatan Pembelian kuning (contoh: "Bubble wrap ekstra…"), footer panduan "Periksa isi paket sesuai checklist sebelum ditutup." + area Tanda tangan packer + kontak web/email. (2) **PDF asli** (`admin/orders/packing-list.blade.php`) ditulis ulang tabel-based gaya comp (aman Dompdf: bar tanda tangan 3 sel, tanpa gradient) dengan konten sama — **tetap tanpa alamat pembeli** sesuai keputusan & test lama (AdminProductCrudTest menegaskan tidak ada alamat di PDF). (3) **Perbaikan fitZoom**: kini mengukur paper yang terlihat langsung (wrapper pv-zoom bisa ter-stretch saat toggle dokumen sehingga tinggi kartu salah); stabil bolak-balik Invoice↔Packing List. Verifikasi: toggle diklik di browser sungguhan (tinggi scaler 812px konsisten), PDF dirender 1 halaman via PyMuPDF.

**BE notes / belum bisa dari FE** — **SEMUA SUDAH DIPUTUSKAN PEMILIK 3 DES** (lihat entri "Dokumen baru: LABEL PENGIRIMAN" di atas): (1) setting `doc_platform_label` dibuat; (2) seksi Pengiriman dibuang; (3) "Kondisi saat pack" dibuang (centang isi paket cukup); (4) Label Pengiriman dibuat sebagai dokumen terpisah.

## 2026-12-03 — Invoice & web receipt: selaras umpan pemilik — tanpa catatan dana kembali & badge status per item

Tindak lanjut umpan pemilik lewat peer ("catatan dana kembali di baris item tidak perlu", "badge status di tiap item tidak perlu") yang semula hanya diterapkan di mock — invoice PDF asli & web receipt (buatanku) masih membawa keduanya. Invoice asli: badge status item (Sedang Diproses, dst.) + catatan "Dana kembali Rp x" per baris dihapus; refund tetap terlihat lewat badge REFUNDED xN + baris ringkasan Pengembalian Dana (tanggal saja, tanpa "Ref #" — menyusul pembersihan peer d15dfdb). Web receipt diberi perlakuan sama (badge status, catatan dana kembali, "Ref #" dihapus). `InvoiceDataService` dirapikan: `itemStatuses`, `refundAmountByItem`, `refundRef` tidak lagi di-suplai (tidak ada konsumen); komentar service mendokumentasikan keputusan pemilik. Test InvoiceItemAttributionTest & OrderReceiptTest diubah menegaskan TIDAK ada teks itu. Test 20/20; phpstan 0.

## 2026-12-03 — Desain Dokumen: ukuran logo bisa diatur (permintaan pemilik)

Seksi Brand kini punya slider "Ukuran logo" (24–120px, step 2, default 56px) — setting baru `doc_logo_size`. Preview mock langsung mengikuti slider saat digeser; invoice asli (PDF) memakai setting yang sama untuk max-height logo. Packing list tetap pakai ukuran kecilnya sendiri (36px, layoutnya beda). Verifikasi interaktif: slider digeser ke 96px → logo mock 96px, label ikut. Suite 1204/1206 (2 fail tetap WIP peer di dashboard).

## 2026-12-03 — Desain Dokumen: seksi "Teks" dihapus + catatan dana kembali dihapus (umpan pemilik)

Umpan pemilik: seksi "Teks" (Tagline header + Teks footer) tidak dibutuhkan, dan tulisan "Dana dikembalikan (-1 qty / -Rp …) pada …" di baris item juga tidak perlu. Seksi Teks dihapus dari form (alat kini: Brand → Kontak → Kanal Sosial → Watermark); validasi & simpan dua setting itu dilepas dari controller, nilai tetap dibaca dari DB/default oleh invoice & packing list (default controller diseragamkan ke teks comp: tagline "Official Chinese IP & Game Merchandise Store", footer terima kasih comp — nilai lama di DB tetap berlaku). Mock tagline/footer kini render nilai setting (bukan input yang sudah hilang), kata "Mercatoria" di footer tetap tebal warna aksen via .pv-accent. Catatan dana kembali di baris item mock dihapus (beserta JS-nya); refund tetap terlihat lewat badge REFUNDED, qty coret, nominal coret, dan baris Pengembalian Dana di ringkasan. Fail suite penuh (2) tetap berasal dari WIP peer di dashboard; test terkait desain dokumen & invoice hijau.

## 2026-12-03 — Invoice: header turun dari bar tanda tangan (umpan pemilik)

Umpan pemilik: nama toko (MERCATORIA) dan stamp PAID/LUNAS terlalu nempel ke bar gradien di atas — seharusnya turun sedikit. Padding atas konten mock 14→40px sehingga brand + stamp mulai ±40px di bawah bar; invoice asli (PDF) ikut: margin-top header 8→20px. Jarak grand card↔footer tetap 37px (muat A4). Verifikasi screenshot. Test DocumentDesign + Timezone lolos.

## 2026-12-03 — Invoice: bersih-bersih privasi & sisa gaya WooCommerce (umpan pemilik)

Umpan pemilik: (a) chip "Customer ID #120" sama saja membongkar DB (ID pelanggan internal ikut tercetak); (b) stamp PAID/LUNAS mepet ke badge Partial Refund; (c) "Ref #93813" itu gaya WooCommerce — Laravel tidak punya; (d) nomor HP contoh jangan ditulis redaksi. (a) Chip Customer ID dihapus dari Billed To (mock + invoice asli). (b) Jarak stamp↔badge 6→14px. (c) Semua referensi "Ref #…" dihapus — header mock "(Ref: 93799)", catatan item refunded "(Ref #93813)", baris Pengembalian Dana "(Ref #93813 • tanggal)"; invoice asli kini hanya menampilkan tanggal refund, mock juga. (d) Contoh mock: HP "+628123456789", nama "Pembeli 2" (tanpa "(redaksi PII)"). Note: fail UserDashboardTest (2/9) pada suite penuh berasal dari WIP peer di dashboard (`<em>(0)</em>` di judul section) — gagal juga tanpa perubahan ini, tidak disentuh. Test terkait invoice/desain dokumen lolos (DocumentDesign + Timezone).

## 2026-12-03 — Desain Dokumen: polesan mock (jarak footer, badge item, ikon WA/Threads)

Umpan pemilik: (a) kartu Pembayaran Bersih mepet ke badge Verified Digital Receipt, (b) badge status di tiap item tidak perlu, (c) ikon WhatsApp & Threads bukan glyph yang benar. (a) Akar masalah: konten mock (dengan font Inter) melebihi kotak A4 ±50px sehingga blok kalkulasi meluber menempel footer — vertikal dirapatkan (padding header/grid/tabel/summary/footer) hingga konten muat + jarak ≥40px; ikut kandungan tabel 5 kolom (41/7/16/16/20). (b) Badge "Diproses" dihapus dari item; skenario non-refund tanpa badge item sama sekali (badge REFUNDED tetap muncul hanya pada skenario refund). (c) Ikon WA (Billed To statis + ICONS map header) dan Threads diganti glyph brand resmi Simple Icons (solid fill, viewBox 24). Verifikasi zoom screenshot: glyph WA & Threads benar, jarak footer lega. Test 1205 passed.

## 2026-12-03 — Desain Dokumen: tombol skenario contoh di preview (FP Lunas / DP / Refund)

Umpan pemilik: mock preview hanya menampilkan satu contoh (kasus refund comp), jadi varian DP dan FP bersih tidak bisa dilihat dari alat. Header kartu Preview kini punya segmented control: **FP Lunas / DP / Refund** (default Refund = comp) yang mengubah data demo mock secara langsung — stamp (PAID / LUNAS hijau vs DP DIBAYAR aksen), metode (QRIS/BCA), skema, catatan skema pre-order, badge Partial Refund, baris item kedua (Refunded rose + catatan dana kembali vs Diproses polos), baris Pengembalian Dana, nominal Pembayaran Bersih (Rp 354.072 / Rp 177.036 / Rp 134.536) + baris "Sisa pelunasan" di kartu grand. Elemen demo diberi id; setScenario() mengelola semuanya, badge "Diproses" ikut warna aksen. Invoice asli tidak berubah (varian sudah otomatis per order). Verifikasi interaktif di browser nyata (klik tiap tombol, semua state benar). Catatan: dev server :8000 di mesini bukan repo repair ini (cache OTP tidak pernah muncul di file cache repo) — verifikasi pakai dump HTML + server statis sementara. Test 1205 passed.

## 2026-12-03 — Invoice: font comp ter-install di Dompdf + halaman web receipt (catatan BE (c) & (d) tuntas)

Penutup dua catatan BE terakhir dari entri invoice v2 (2026-12-02):

1. **(c) Font comp ter-install di Dompdf.** TTF Inter (400/700), Plus Jakarta Sans (400/700) & Cinzel (700) diunduh dari Google Fonts (lisensi OFL) ke `resources/fonts/` (ikut repo, aman dari composer install). Blade invoice mendaftarkan `@font-face` file:// yang dibaca Dompdf — metric cache otomatis ditulis ke `storage/fonts/` (folder baru + `.gitignore`, isinya build-cache tidak di-commit). PDF invoice kini render pakai Inter/Plus Jakarta/Cinzel asli, bukan fallback DejaVu; fallback tetap aman bila file tidak ada. Test PDF lulus dengan font ter-registrasi.
2. **(d) Halaman web receipt.** Route baru `GET orders.receipt` (`/orders/{no_order}/receipt`, `OrderController::receipt` — pemilik order atau admin), view `frontend/order/receipt.blade.php`: versi HTML comp receipt — header brand + stamp LUNAS/DP, Billed To **dengan alamat pengiriman** (khusus halaman web; PDF invoice tetap tanpa alamat), kartu Payment & Fulfillment lengkap (pengiriman/rute/ongkir dari InvoiceDataService), tabel item dengan badge refund/status, koin & kalkulasi + baris Pengembalian Dana, footer + badge Verified. Toolbar (tidak tercetak): tombol Unduh PDF, **toggle "Sembunyikan alamat"** (centang = sembunyikan, untuk dicetak/disimpan), tombol Cetak/Simpan PDF (`window.print()`), CSS `@media print`. Font web via Google CDN + fallback lokal.

Test baru: `OrderReceiptTest` 3/3 (akses pemilik/forbidden user lain/badge refund) — suite penuh 1206/1207 (1 skip MySQL); phpstan 0. Font & receipt dicommit terpisah; perhatikan sisi OneDrive harus copy `resources/fonts/*.ttf` + buat folder `storage/fonts/`.

## 2026-12-03 — Invoice: catatan BE di changelog invoice v2 dituntas (a, b, e) — data ternyata sudah ada

Tindak lanjut catatan "Butuh data/keputusan BE" entri 2026-12-02 (invoice v2). Ketiganya ternyata sudah tersedia di DB — tidak perlu migration:
- **(a) atribusi refund per item**: tabel `refund_items` (2026_11_15) sudah ada & terisi `RefundService`; `order_items.refunded_qty` juga ada. Baru: `App\Services\Order\InvoiceDataService::derived()` mengatribusikan qty + nominal refund per item (`refund_items`, fallback `refunded_qty`), suplai ke PDF via kedua controller invoice (frontend + admin). Invoice kini menampilkan badge **REFUNDED xN** per baris, catatan "Dana kembali Rp x", baris berlatar rose utk item full-refund.
- **(e) status per item (PRD 18)**: kolom `order_items.status` sudah ada — badge status item (mis. "Sedang Diproses") kini tampil di baris item invoice.
- **(b) pengiriman**: snapshot item sudah menyimpan `store_name` (Toco) + breakdown ongkir per unit — kartu Payment & Fulfillment kini punya baris **Pengiriman Dari** (toko), **Rute Pengiriman** (China → Batam → Jakarta → kota tujuan), **Ongkir** ("Gratis Ongkir" bila nol, atau nominal + "termasuk di harga").

Juga: docblock property model `Refund` & `RefundItem` dilengkapi; docblock `Refund::items()` jadi multi-line (phpstan inferensi generik). Blade invoice defensif (`??` default) supaya render langsung tanpa controller tetap valid (test lama 16/16 tetap hijau). Test baru `InvoiceItemAttributionTest` 4/4; suite penuh 1202/1203 (1 skip MySQL); phpstan 0.

Sisa catatan BE yang BELUM tuntas: (c) font Inter/Plus Jakarta/Cinzel di Dompdf (butuh download font, belum diizinkan) dan (d) halaman web receipt dgn toggle sembunyikan alamat (UI + keputusan).

## 2026-12-03 — Pricing: range "Mulai dari" utk produk variable

Lanjutan fix koin/harga display. Detail produk: bila harga antar varian berbeda tampil **"Mulai dari Rp170.000 – Rp220.000"** (harga maks lebih kecil & abu); sama semua → "Mulai dari Rp170.000"; prefix hilang begitu varian dipilih. Bug card beranda dibetulkan: harga MIN tidak lagi dibungkus `<s>` (strikethrough) — sebelumnya kelihatan seperti harga lama yang dicoret; kini range bersih "Rp170.000 – Rp220.000". CSS `.pp-price-to`. File: `ProductController` (frontend), `frontend/product/show.blade.php`, `frontend/home/index.blade.php`, `frontend/home/bot.blade.php`, `app.css` (sebagian sudah ter-commit di 76cdc3c milik peer).

## 2026-12-03 — Desain Dokumen: aksen otomatis dari warna logo (permintaan pemilik)

Umpan pemilik: pilihan "Warna Aksen" tidak dibutuhkan — cukup ikut warna logo. Pemilih aksen (6 radio Royal/Tinta/Navy/Biru/Hijau/Bata) dihapus dari halaman alat; warna aksen kini otomatis: helper `doc_extract_accent()` (helpers.php) men-sampel piksel logo via GD (buang piksel transparan/netral/terlalu terang-gelap, ambil bucket warna dominan, gelapkan bila lightness > 140 agar terbaca sebagai teks) dan disimpan ke setting `doc_accent_color` saat Desain disimpan; tanpa logo fallback Royal `#202585` (comp). Invoice/packing list tetap baca setting yang sama, jadi ikut otomatis. Preview live juga ikut instan: JS men-sarikan warna dari logo yang diupload via canvas (algoritma sama), tanpa menunggu simpan. Verifikasi ekstraksi: PNG dominan hijau `#2E7D32` → `#3C843C`. Varian invoice dicek render: DP (stamp "DP DIBAYAR" aksen + sisa pelunasan di kartu grand, tanpa badge refund) dan FP tanpa refund (badge/baris refund hilang, stamp hijau). Test 1198 passed.

## 2026-12-02 — Invoice asli & mock disamakan 100% ke referensi v2 pemilik (Official Receipt)

Pemilik memberi referensi revisi `mercatoria_invoice_receipt_v2.html` dan minta invoice yang sudah di-approve auditor disamakan persis. Dua artefak diperbarui:

1. **Mock preview** (`admin/document-design/index.blade.php`): kertas kini A4 skala penuh 794px (fix proporsional via JS `fitZoom()`, transform-scale mengikuti lebar kolom) dengan struktur comp v2 — bar tanda tangan 3 warna, header brand+metadata+stamp miring, Billed To + kartu Payment & Fulfillment, tabel Item & SKU 5 kolom (SKU mono, badge Diproses, baris refunded bg rose + catatan dana kembali), kartu Koin Mercatoria & Promo (didapatkan/ditukarkan/kupon), catatan skema pre-order + nominal CO toko, kalkulasi dengan baris Pengembalian Dana (merah) dan kartu gradient Pembayaran Bersih, footer + badge Verified Digital Receipt. Font comp (Inter/Plus Jakarta/Cinzel) dimuat khusus halaman ini.
2. **Invoice asli** (`frontend/order/invoice.blade.php`, dipakai download PDF admin & pelanggan, Dompdf): ditulis ulang struktur comp yang sama dengan data nyata — stamp LUNAS/DP dari pembayaran terverifikasi, Tanggal Bayar = `payments.verified_at` WIB, badge Partial Refund dari `refunds` selesai, per-item SKU + diskon + varian, Koin Didapatkan (transaksi earned) / Ditukarkan (used_at_checkout) / kode kupon (`user_voucher→voucher`), label skema (Full Payment/DP), Nominal CO Toko (`fee_co_marketplace`), Grand card "Pembayaran Bersih = dibayar − refund". Layout tabel murni (aman Dompdf), muat 1 halaman A4, aksen/stempel mengikuti setting.

**Butuh data/keputusan BE** (dicatat sesuai instruksi): (a) kolom `order_item_id` + `refunded_qty` di tabel `refunds` belum ada — atribusi refund per item (badge REFUNDED di baris) tidak bisa diderive; refund tampil sebagai baris ringkasan + badge header; (b) info pengiriman (kurir/Toco, gratis ongkir) tidak tersedia di orders — seksi "Pengiriman" comp dilewati, butuh kolom/kelompok data shipping; (c) font comp Inter/Plus Jakarta Sans/Cinzel belum ter-install di engine PDF — render memakai fallback DejaVu; agar identik, install font itu di Dompdf BE; (d) toggle "Sembunyikan alamat" comp butuh halaman web receipt (bukan PDF); PDF selalu mencantumkan alamat lengkap; (e) status per item (badge "Diproses" comp) belum ada di order item — butuh kolom status per item atau sumber status produk.

Saran setting default agar sama dengan comp: `doc_invoice_tagline` = "Official Chinese IP & Game Merchandise Store", `doc_footer_text` = teks comp (lihat blade). Test suite 1198 passed; TimezoneTest disesuaikan ke desain baru (Tanggal Order d F Y + Tanggal Bayar WIB).

## 2026-12-03 — SECURITY: get_real_ip anti-spoof (temuan audit fokus security-audit skill)

Audit fokus (skill security-audit, guidance mode) menemukan: `get_real_ip()` mempercayai X-Forwarded-For/X-Real-IP tanpa syarat — header yang dikontrol klien — sehingga ban IP (SpammerIp), verifikasi crawler, dan log audit bisa dipalsukan satu header (ban evasion + log forgery). Fix: REMOTE_ADDR publik = koneksi langsung → dipakai langsung, header diabaikan; REMOTE_ADDR private/loopback (behind proxy) → barulah XFF/X-Real-IP dipercaya (kandidat publik pertama). Test HelpersIpTest ditulis ulang sesuai semantik baru (anti-spoof + proxy path + invalid value). Catatan deploy (OPS-DEPLOY): nginx wajib overwrite XFF (`proxy_set_header X-Forwarded-For $remote_addr;`, bukan $proxy_add_x_forwarded_for) + pasang TrustProxies, jika tidak header palsu ikut tersimpan di belakang proxy. Temuan lain: TrustProxies belum ada (rate limiter by-IP jadi bucket global di belakang nginx) — masuk checklist deploy; konten CMS dirender raw (by design, defense-in-depth). Kontrol terverifikasi baik: OTP attempt-cap, whitelist input checkout, koin/voucher atomic, refund admin-gated + locked, ownership 403, traversal guards, fillable tanpa role, crawler DNS-verify, turnstile fail-closed. Full suite 1223 lulus (1 skip).

## 2026-12-01 — Detail Order admin: bersihkan ongkir & Fee QRIS (umpan pemilik)

Umpan pemilik: kenapa ada baris Ongkir (tampil Rp 48.380 tapi tidak dihitung ke Total Pesanan), kenapa Fee QRIS tampil Rp 0 padahal bayar via Bank BCA, dan hapus perhitungan “Detail Ongkir & Harga”. Penjelasan: ongkir CN→ID adalah costing internal (PRD 47.7A, sudah termasuk dalam harga jual — tidak dipungut dari pembeli), jadi menampilkannya di ringkasan membingungkan. Perubahan di admin/orders/show: (1) collapsible “Detail Ongkir & Harga” per item dihapus; (2) baris Ongkir di Ringkasan Biaya dihapus (+ variabel $orderOngkir); (3) baris Fee QRIS hanya tampil bila fee_qris > 0 (service sudah benar: fee hanya metode QRIS ≥ threshold). Data ongkir di snapshot TETAP tersimpan (dipakai costing/laporan), hanya UI yang dibersihkan. Test 32/32.

## 2026-12-01 — Checkout: teks tombol “Buat Pesanan” turun dari tengah (umpan pemilik)

Penyebab: komponen x-button menyuntik py-2 (padding 8px atas/bawah) sementara .ck-go menetapkan height 60px + line-height 60px — dengan border-box ruang konten tinggal 44px vs baris teks 60px, teks terdorong ±8px di bawah tengah dan bisa patah dua baris di layar sempit. Fix .ck-go (app.css): display:flex + align-items/justify-content center, padding:0, line-height 1.2, white-space:nowrap. Verifikasi browser: teks persis di tengah, tinggi tetap 60px, label tetap 1 baris walau lebar dipaksa 140px. Test 9/9.

## 2026-12-01 — Desain Dokumen: mock invoice ditulis ulang mengikuti referensi pemilik (Official Receipt)

Pemilik memberi referensi `mercatoria_invoice_receipt.html` (A4 premium bergaya WooCommerce) dan minta mock disamakan. Mock kini mereplikasi strukturnya: gradient signature bar navy→iris→sky, header brand kiri (nama + subline “Merch For Better Future”, tagline, kontak berikon globe/mail/WA) vs kanan (stamp “PAID / LUNAS” rounded, judul INVOICE / RECEIPT, metadata Invoice No./Order/Payment Date), seksi 2 kolom Billed To (ikon + chip Pre-Order Batch) vs kartu Payment & Fulfillment (Metode/Reference ID/Shipping Route), tabel Item & Series/IP 5 kolom (sub-IP warna aksen, 3 baris demo), Order Notes + kalkulasi (Subtotal/Cargo/Discount − emerald) dengan kartu grand-total gradient, footer thank-you + badge “Verified Digital Receipt” + baris link resmi & ikon sosial. JS live preview di-upgrade: contactLine/socialLine membangun baris berikon (SVG helper `ico()`), gradient bar & sub-IP & ikon mengikuti aksen terpilih, logo menyembunyikan blok brand utuh (pv_brandbox). Sisa `>` liar dari bedah sebelumnya dibersihkan. Semua hook lama utuh; test 12/12.

## 2026-12-01 — Template Email: panel Tipe Email dipanjangkan ke bawah (permintaan pemilik)

Umpan pemilik: kartu "Tipe Email" masih bisa dipanjangkan ke bawah. Grid dua kolom `align-items:start` → `stretch` (kartu kanan menyamai tinggi kolom kiri), kartu jadi flex kolom, dan batas `max-height:calc(100vh - 140px)` pada daftar dilepas → `flex:1` mengalir penuh; daftar 27 tipe kini memanjang sampai batas bawah kartu Pratinjau (selisih bawah terukur 0px). Test EmailTemplate 5/5.

## 2026-12-01 — Desain Dokumen: isi invoice jadi 2 kolom dalam 1 kontainer (permintaan pemilik)

Permintaan pemilik: isi invoice mock dirapikan jadi 2 kolom dalam 1 kontainer agar enak & mudah diaplikasikan ke template invoice asli. Kiri = brand + Billed To + tabel item (kolom Varian dilepas, jadi sub-baris di bawah nama item — 5 kolom terlalu sempit); kanan (garis vertikal #eef0f4) = stamp LUNAS + judul + nomor + kartu Payment & Fulfillment + Subtotal + Total/Tagihan Web. Mock jadi flex kolom — footer (garis + tagline + sosial) menempel dasar kertas A4 via margin-top:auto, kosongnya footer saat setting DB kosong adalah perilaku JS bawaan. Semua hook JS live preview utuh (pv_brand/pv_tagline/pv_footer/pv_socials terverifikasi update langsung). Pelajaran: bedah python dengan anchor "\n                        </div>" berbahaya (cocok di bagian awal file → blok terduplikasi); pulih via git checkout HEAD + tulis ulang sekali. Test 12/12.

## 2026-12-01 — Desain Dokumen: kolom preview menyamai batas bawah kartu kontrol (umpan pemilik)

Umpan pemilik: kolom preview berakhir lebih tinggi dari kolom kontrol sehingga ada ruang kosong di bawahnya. Kartu preview kini `h-full flex flex-col` — header-bar ala kartu konten (judul + chip “A4 · Live”), backdrop #F9FAFB `flex-1` mengikuti sampai garis bawah kartu kontrol, mock A4 tetap max 620×760. Sticky dihapus (kini sama tinggi, tidak perlu mengikuti scroll). Verifikasi browser: selisih garis bawah kedua kolom 0px; simpan → tetap di halaman + flash. Temuan sampingan: test AdminUiFixTest:60 flaky-per-seed (nama pelanggan acak ber-apostrof ter-escape di atribut value sehingga assertSee teks mentah gagal) — lulus saat seed berbeda; perbaiki dengan assertSee(e(...)) — file milik agent UI, tidak diubah tanpa koordinasi. Test 12/12 (rerun).

## 2026-12-01 — Desain Dokumen: rapikan layout mubazir (tindak lanjut umpan pemilik)

Umpan pemilik: halaman terlalu melebar, komponen mubazir. Tiga langkah: (1) enam kartu kontrol terpisah (Brand/Warna/Kontak/Teks/Kanal Sosial/Watermark) dilebur jadi SATU kartu dengan sub-seksi label mono uppercase (BRAND/WARNA AKSEN/…) + pemisah hairline #F9FAFB — sama pola sub-grup Pengaturan; tombol Simpan menempel di dasar kartu; (2) grid dibatasi max-w-6xl mx-auto supaya di layar lebar tidak melar kosong; (3) kartu preview lg:sticky lg:top-6 — mengikuti scroll, tak menyisakan ruang putih di bawah. Mock invoice, id/nama field, dan kedua blok JS (upload + live preview) tidak berubah. Verifikasi browser: sticky terbukti (preview menempel di top 24px setelah scroll 900px), simpan → tetap di halaman + flash “Desain dokumen disimpan.” Catatan diagnosa (bukan bug halaman): saat menguji di port 8010, POST/redirect sempat tampak “ter-logout” — dua penyebab non-produk: (a) selector automation `form button[type=submit]` generik mengambil form pertama di layout admin yang ternyata form Logout di header — pengujian wajib scope form per action-nya; (b) APP_URL bawaan localhost:8000 membuat route() absolut menunjuk server lain saat menguji di port lain — APP_URL dikembalikan ke nilai aslinya setelah diagnosa. Test 12/12.

## 2026-12-01 — Desain Dokumen: diselaraskan ke kosakata Dashboard/Laporan/Logs

$impeccable atas permintaan pemilik. Wrapper inline → p-4 sm:p-6 lg:p-8; h1 24px → 20px tracking rapat + subtitle 13px + gap 40px (standar); grid kontrol 360px+preview → Tailwind grid-cols-[360px_minmax(0,1fr)] (menumpuk di HP); kartu kontrol & preview #F9FAFB border → #ddd rounded-2xl shadow-sm p-5; judul seksi 13px 600 (pola Pengaturan); label & input mengikuti standar form admin (h-10, radius 8px, focus ring ink); chip pilihan aksen ber-highlight saat terpilih (has-[:checked]); tombol upload logo → pill; tombol Simpan Desain → pill primary penuh; label “Preview Invoice” → text-base bold (pola kartu konten). Mock invoice di preview & semua id/nama field/JS (upload logo, live preview brand/aksen/kontak/teks/watermark/sosial) dipertahankan utuh — dibuktikan di browser: live preview mengikuti ketikan brand & pilihan aksen (Bata #9E2B25), watermark muncul/hilang, simpan tersimpan ke DB & redirect normal (aksen dikembalikan ke nilai asli #141B22 setelah uji). Test DocumentDesign/AdminUiFix/UiComponents 12/12.

## 2026-12-01 — Keranjang Ditinggalkan: redesain ke kosakata Dashboard/Laporan/Logs

$impeccable atas permintaan pemilik. Wrapper inline (padding 28×32, min-height calc) → p-4 sm:p-6 lg:p-8 bg #F8F9FA; h1 24px → 20px tracking rapat + gap header 40px; chip “minggu ini/total” di header diganti 3 kartu stat ala Dashboard (label mono uppercase 10px + chip ikon 36px tinted: omzet hilang amber #FEF3C7/#92400E, minggu ini info #E8F5FA/#0C6FA6, total ink #F1F0F4) dengan angka mono text-2xl bold; kartu #F8F9FA → border #ddd rounded-2xl shadow-sm; filter ala Laporan/Logs (label 12px #757575, input h-10, tombol Filter pill 38px); tabel pakai header-bar border-b #ddd + chip jumlah (ala Pesanan Terbaru), thead band #F9FAFB + th 11px #555 uppercase 0.08em, sel 14px, divide-y #F9FAFB; badge Ditinggalkan/Sudah follow-up jadi pill tinted berikon (biru #E8F0FE/#1E40AF → #E8F5FA/#0C6FA6 sesuai token Log Sistem); tombol aksi Ingatkan/Follow-up/Hapus jadi pill; empty state ala log (ikon 40px #ddd, padding 48px); bug CSS “justify:between” yang tidak valid diperbaiki jadi justify-between. Fungsi & filter tidak berubah — diuji di browser dengan data nyata (cart 30 jam): kartu stat terisi, badge & pill tampil, detail isi cart terbuka, modal konfirmasi hapus muncul & batal aman. Test CartAbandonment/AdminUiFix/UiComponents 15/15.

## 2026-12-01 — Admin: ritme header & tombol dijadikan seragam satu aturan (ronde 5)

Pemilik menegaskan syarat selaras-seragam-konsisten, maka tiga sisa ketidakseragaman dituntas sekaligus: (1) jarak blok judul → konten 40px (sebelumnya 24px, voucher 20px di Template Email) diberlakukan sebagai standar pada 29 halaman admin (Logs×3, Laporan, Pengaturan, Orders, Products, Users, Payments, dst.) lewat sweep terarah hanya pada blok yang berisi h1; (2) teks tabel voucher 13px → 14px persis tabel Logs, sel sekunder Min Belanja/Masa #757575 → #555 ala sel keterangan log; (3) tombol Filter & Reset di ketiga halaman Log Sistem radius 8px → pill 9999px setinggi 38px, menyusul keluarga tombol CTA (Ekspor CSV, Tambah Voucher, ord-btn). Verifikasi browser: gap 40px di voucher & logs, sel 14px, Filter pill; suite penuh 1197 lulus (1 skip MySQL-only).

## 2026-12-01 — Voucher: jarak header→kartu dilebarkan (ronde 4, permintaan pemilik)

Pemilik merasa jarak blok judul ("Voucher / Kode diskon…") ke kartu statistik mepet. Pengukuran nyata: 24px — sama persis dengan Log Sistem (24px), tapi terasa sesak di layar lebar. Dilebarkan mb-6 → mb-10 (40px) + mt-0.5 → mt-1 pada subtitle; terverifikasi browser (40px) dan terlihat lega di 1280px. Halaman lain tetap 24px sampai pemilik minta sama.

## 2026-12-01 — Voucher: tabel diselaraskan ke standar Log Sistem (ronde 3)

Lanjutan ronde 2 lewat pembanding screenshot pemilik (voucher vs Log Sistem yang sudah disetujui): th band beralih border #ddd + bg 50% → bg #F9FAFB solid dengan border-b #F9FAFB halus (ala tabel Log Sistem); padding sel px-5 (20px) → px-4 (16px) dan py-3; teks sel 12px → 13px dengan hierarki dua tingkat ala Log (utama #26222f medium/mono 600, sekunder #757575); badge Aktif/Nonaktif dihilangkan bordernya dan diberi ikon (check-circle/slash-circle) sesuai badge aksi Log; empty state ala Log (ikon 40px, padding 48px). Fungsi tak berubah; test 15/15.

## 2026-12-01 — Voucher: selaras Dashboard, Laporan & Pengaturan (ronde 2)

$impeccable atas permintaan pemilik ("beda jauh" dari Dashboard/Laporan/Settings setelah ronde 1): kartu stat, form & kartu tabel beralih border #F9FAFB → #ddd + rounded-2xl + shadow-sm persis kartu Dashboard/Laporan; kartu stat kini memakai chip ikon 36px tinted (ticket #F1F0F4/#26222f, send #E8F5E9/#167A3D, gift #FEF3C7/#92400E) ala Dashboard, label mono uppercase 10px, angka mono text-2xl bold; kartu Daftar Voucher memakai header-bar border-b #ddd (ala kartu "Pesanan Terbaru") dengan tabel th 11px uppercase tracking 0.08em #555 + divide-y #F9FAFB + hover bg-[#F9FAFB]/50; tombol utama & aksi tabel berbentuk pill (radius 9999px, ala Laporan rp-btn); label form 12px → 13px. Fungsi & semua alur tak berubah — dibuktikan end-to-end di browser (buat UIHARMONI → dialog sunting → hapus via modal konfirmasi, AdminLog delete tercatat, DB bersih). Test VoucherClaim/AdminUiFix/UiComponents 15/15.

## 2026-12-01 — Template Email: copy de-jargon (label, deskripsi, teks default)

Isi/kata-kata halaman & email bawaan disamakan dengan bahasa sistem: katalog label/deskripsi (“order”→“pesanan”, “FP/DP”→“pembayaran penuh atau DP”, “Reminder Pelunasan”→“Pengingat Pelunasan”, “Reset Password”→“Atur Ulang Kata Sandi”, “Follow-up”→“Tindak Lanjut”, “Notif Admin”→“Notifikasi Admin”, “expired”→“kedaluwarsa”, “via cron”→“otomatis oleh sistem”, “2FA”→“kode verifikasi”); data contoh “Nama Customer”→“Nama Pelanggan” (EmailTemplateService); teks default seeder: body Pengingat Pelunasan tanpa “CO”, subjek “Notifikasi Admin — Bukti Bayar Masuk”, voucher kedaluwarsa, H-7 tanpa “Segera order!”, subjek keranjang “Keranjang Belanjamu Masih Menunggu”. EmailTemplateTest diperbarui mengikuti data contoh. Catatan: seeder memakai updateOrCreate — jalankan ulang db:seed hanya jika belum ada kustomisasi, atau ubah manual di editor (row lama tidak berubah otomatis). Suite penuh 1198 hijau.

## 2026-12-01 — Template Email: tinggi kartu Tipe Email = tinggi kolom kiri

Melanjutkan percobaan peer (d3f0837, grid stretch): stretch ternyata menyizing baris ke max-content 27 item (~2900px, halaman melebar, bukan sejajar Pratinjau). Solusi: kartu Tipe Email (et-side, flex column + ul flex:1 scroll) diberi max-height = tinggi kolom kiri yang diukur JS kecil (fitSide pada load/resize; lewati ≤960px), fallback CSS calc(100vh - 48px) saat JS mati, mobile direset media query. grid kembali align-items:start; struktur flex & sticky header grup dari peer dipertahankan. Hasil: ujung bawah kartu Tipe Email sejajar persis dengan ujung kartu Pratinjau. Suite penuh 1198 hijau.

## 2026-12-01 — Desain Dokumen: full width

Tool desain dokumen sebelumnya dibungkus mx-auto max-w-6xl (terkotak di tengah, beda dengan halaman admin lain yang penuh) plus wrapper sendiri min-h-screen bg-[#F8F9FA] menumpuk shell. Kini full width mengikuti shell, header mb-10 → mb-6; kanvas A4 di kolom kanan tetap berukuran asli di tengah kolom. Suite penuh 1198 hijau.

## 2026-12-01 — Desain email sistem (yang kelihatan “tidak berubah”)

Akar keluhan “gak ada yg berubah” di Pratinjau: kerangka kartu admin sudah baru, tapi isi emailnya sendiri masih template krem (#F2EFE8, border #D8D2C4, Georgia). Tiga file email dirombak ke design system (latar #F9FAFB, kanvas putih radius 12 border #ddd, teks ink/abu, tombol pill ink, sub-blok #F9FAFB, “Salam, Tim Mercatoria”): frame pratinjau + kirim di EmailTemplateController::emailFrame, email asli Pesanan Dibuat (resources/views/emails/order-created), dan template notifikasi Laravel (vendor/notifications/email). Fallback badge user #D8D2C4 → tint ink. CSS inline table email-safe tanpa webfont. Suite penuh 1199 hijau.

## 2026-12-01 — Template Email: kartu Pratinjau

Kartu Pratinjau yang tadinya kotak abu datar: header diberi deskripsi “Seperti yang diterima pelanggan — diperbarui otomatis saat kamu mengetik.” (judul pendek “Pratinjau”); isi email kini dirender di kanvas putih 640px di tengah dengan border #ddd dan radius 12 — kelihatan seperti email sungguhan, bukan blok abu; iframe kosong saat awal memunculkan “Merender pratinjau…” yang hilang otomatis setelah render pertama (JS menembunyikan #et-preview-loading). JS render/chips tak berubah. Suite penuh 1198 hijau.

## 2026-12-01 — Template Email: polesan akhir

Header diberi pill jumlah “N Tipe Email” (paritas halaman lain); judul kartu Pratinjau 14 → 16px (paritas judul kartu); badge daftar de-jargon “Pakai default” → “Pakai bawaan”, “Nonaktif — default” → “Kustom nonaktif”; item terpilih di daftar Tipe Email dari border penuh jadi aksen garis kiri 3px ink + latar abu (lebih halus); focus ring keyboard untuk tautan daftar; chip kode template diberi tooltip. Suite penuh 1198 hijau.

## 2026-12-01 — Template Email: selaras Dashboard/Laporan/Logs

Halaman editor template email sudah punya struktur 2 kolom + pratinjau, tapi masih gaya lama di banyak titik. Sekarang: wrapper shell; h1 20px + subjudul 13px; semua kartu border #F9FAFB → #ddd; form editor jadi baris label-kiri/kontrol-kanan dalam sub-blok abu (Subjek, Status toggle switch + hint “Nonaktif = email memakai format bawaan.” — dulu checkbox, Isi Email + hint + chip variabel + textarea mono lebar penuh); tombol Simpan/Kirim Uji/Hapus/Perbarui pill; error #9E2B25; latar pratinjau #F8F9FA → #F9FAFB; kartu Tipe Email diberi deskripsi “Klik tipe untuk menyunting.”; header grup letter-spacing .08em. et-grid 2 kolom, JS preview/chips, name/id field tak berubah. Suite penuh 1198 hijau.

## 2026-12-01 — Rank Pelanggan: selaras Dashboard/Laporan/Logs

Halaman rank pelanggan masih gaya lama total. Sekarang: wrapper shell; h1 20px + subjudul bertitik; Ekspor CSV pill; filter jadi baris label-kiri/kontrol-kanan dalam sub-blok abu (Pencarian, Status ← dulu “State”, Tier, Urutkan, Arah) + tombol pill Terapkan; kartu Daftar Pelanggan border #ddd + header berdeskripsi + footer “N pelanggan” + paginasi di dalam kartu; th uppercase #555 letter-spacing; sel 12/16; nomor urut, email, dan semua angka Roboto Mono; badge warna → token (MVP success, ONS/Platinum info, Blocked danger, Grace warning); sort label “Total Order/AOV” → “Total Pesanan/Rata-rata Belanja” (juga header CSV di CustomerRankController); modal Kirim Gift: border #ddd, judul 16px, tombol pill, hint radius 12, copy “ke user” → “ke pelanggan”. Route/filter/JS Alpine & name field tak berubah. Suite penuh 1198 hijau.

## 2026-12-01 — Toko: redesain ke bahasa Pengaturan + selaras Dashboard/Laporan/Logs

Halaman Toko masih gaya lama total. Sekarang: wrapper shell `p-4 sm:p-6 lg:p-8`; h1 20px tracking -0.02em + subjudul 13px bertitik; pill stat "N Toko" (glosarium Store→Toko); form Tambah jadi baris label-kiri/kontrol-kanan dalam sub-blok abu (Nama, Min Belanja RMB, Ongkir Lokal RMB — angka Roboto Mono), tombol pill "+ Tambah Toko"; kartu Daftar Toko border #ddd + header berdeskripsi + footer hanya jumlah; monogram di sel Nama; th uppercase #555 letter-spacing; modal warning tint #FEF3C7; error #9E2B25; hint form & footnote dobel dihapus (footnote kini "Toko dipakai sebagai tier ongkir..."); copy modal Store→Toko. ID/JS bulk save-delete & format_rmp tak berubah. Suite penuh 1198 hijau.

## 2026-12-01 — Game: checklist Developer 2 kolom

Checklist Developer di form Tambah Game jadi grid 2 kolom (lebar 1/3 kartu terlalu tinggi memanjang ke bawah bila 1 kolom); di ≤640px kembali 1 kolom. Nama tetap di-truncate dengan title. Suite penuh 1198 hijau.

## 2026-12-01 — Game: Status ke kolom 2 + checklist Developer dirapikan

Koreksi draf: toggle Status pindah ke kolom 2 (Nama, Slug, Status) — kolom 1 hanya Logo. Checklist Developer di kolom 3 yang “berantakan” (checkbox accent-color tampak kotak gelap, nama panjang menumpuk tak rapi) kini daftar vertikal dengan checkbox custom (.dv-check: border #ddd radius 4, tercentang = ink + centang putih, focus ring) dan nama di-truncate dengan title. Halaman Developer tidak berubah (salah paham dikembalikan). Suite penuh 1198 hijau.

## 2026-12-01 — Game: form Tambah 3 kolom (draf)

Permintaan pemilik: form Tambah Game disusun 3 kolom — kolom 1 Logo (tinggi 2 baris) + Status di bawahnya; kolom 2 Nama, Slug; kolom 3 Toko Bawaan, Developer. Label pindah ke atas kontrol (kolom sempit), hint tetap di bawah masing-masing; Status diselaraskan ke dasar kolom (margin-top:auto); “Aktif” tidak lagi pindah baris di kolom sempit (flex). Grid jadi 1 kolom di ≤900px; di ≤640px urutan Logo→Status→Nama→Slug→Toko→Developer. Semua name/id/JS upload & save tak berubah. Suite penuh 1197 hijau.

## 2026-12-01 — Audit keseragaman 4 halaman referensi produk

Audit menyisakan 2 selisih mikro di Kategori Merch: angka Prioritas (form & tabel) kini Roboto Mono sesuai konvensi angka, dan placeholder kolom Kata Kunci "keyword1, keyword2" → "cth: hoodie, sweater" (tanpa jargon). Tag, Game, Developer dinyatakan bersih — struktur, token, th, pill stat, empty state, footnote, modal & JS identik. Suite penuh 1197 hijau.

## 2026-12-01 — Tag, Kategori Merch, Game: diseragamkan ke struktur Developer

Pemilik merasa 4 halaman referensi produk tidak seragam — benar: Developer sudah memakai struktur Pengaturan (form baris label kiri + sub-blok, header kartu berdeskripsi, monogram) sedangkan tiga lainnya masih struktur lama dengan penyelarasan token saja. Tag, Kategori Merch & Game kini dibawa ke struktur yang sama: form Tambah jadi baris label-kiri/kontrol-kanan dalam sub-blok abu dengan hint di bawah input (slug otomatis; hint kata kunci & prioritas pindah ke barisnya; Game: Logo/Toko Bawaan baris + hint fungsinya, Aktif checkbox → toggle switch paritas Developer); tombol pill “+ Tambah X”; kartu Daftar X diberi header + “Sunting langsung di baris, lalu Simpan Perubahan.” dan footer hanya jumlah (hint dobel dihapus); monogram awal di sel Nama (Tag & Kategori; Game tetap pakai logo). Semua name field, id, JS bulk save/delete, upload & data tak berubah. Suite penuh 1197 hijau.

## 2026-12-01 — Kategori Merch, Tag, Game, Developer: selaras Dashboard/Laporan/Logs

$impeccable atas permintaan pemilik; empat halaman referensi produk kena penyelarasan identik: wrapper p-4 sm:p-6 lg:p-8; h1 24px → 20px tracking rapat + subtitle berakhir titik (Kategori Merch: “auto-group” jargon dihapus); kartu tambah & tabel #F9FAFB → #ddd; th #757575 → #555 + letter-spacing 0.08em; kotak error #991B1B → #9E2B25; ikon modal info #FFFBEB → #FEF3C7; footnote Tag yang menduplikasi kalimat dua kali dirapikan satu. Developer yang sudah memakai bahasa Pengaturan ikut diselaraskan wrapper/h1/th/border. Struktur form-tambah, edit-inline, bulk, auto-slug & modal tak berubah. Suite penuh 1197 hijau.

## 2026-12-01 — Produk (daftar & form): selaras Dashboard/Laporan/Logs

$impeccable atas permintaan pemilik; index & form produk kena penyelarasan sama: wrapper padding tetap 24px → p-4 sm:p-6 lg:p-8; h1 24px → 20px tracking rapat + subtitle berakhir titik; kartu filter/aksi massal/tabel/form #F9FAFB → #ddd (sub-blok dalam kartu tetap #F9FAFB); th tabel #757575 → #555 + letter-spacing 0.08em; chip tag & chip hitung tab aktif dari palet Tailwind (#DBEAFE) → tint ink #F1F0F4; chip Split Box → token info #E8F5FA/#0C6FA6; badge Draf #FFFBEB → #FEF3C7; tanggal produk d/m/Y → translatedFormat “01 Des 2026”; tab form “General” → “Umum”; warna error #991B1B → token #9E2B25 (kotak error + pesan JS). Struktur, tab status, bulk action, duplikat/hapus per baris & upload tak berubah. Suite penuh 1197 hijau.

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

## 2026-12-04 — Security audit source-only (run-1, skill security-audit, profil quick)
- Audit 2 gelombang: 6 hunter + 5 verifier + 1 coverage-critic; 13 coverage unit (validator PASS).
- Temuan CONFIRMED 4: (1) HIGH stored DOM XSS customer→admin (nama bebas-text → innerHTML user picker /office/orders/inject; sink top-search admin bersifat latent; fix escHtml/JSON_HEX_TAG); (2) MEDIUM refundItems tanpa guard status/pembayaran/cap (form refund trap di order sudah-refund); (3) LOW rute /office/payment-proofs tanpa auth.session (gap revocation pasca rotasi password); (4) LOW cap refundable check-then-act tanpa lock (2 sesi admin).
- REJECTED 1: referral multi-akun (refutasi ekonomis, ROI negatif).
- NEEDS-VALIDATION 6 lead + 37 hardening note. Output lengkap: security-audit-skill/mercatoria/run-1/ (REPORT.md, FINDINGS-DETAIL.md, NEEDS-VALIDATION.md, findings.json, coverage-ledger.json).
- Tidak ada perubahan kode target pada run ini (source-only).

## 2026-12-04 — Fix HIGH: XSS innerHTML nama pelanggan di admin (commit c8930de)
- Temuan run-1 `admin.blade.js.innerHTML.unescaped-user-name` diperbaiki pada sink yang hidup:
  - `inject.blade.php` (user picker `/office/orders/inject`): embed `$userList` kini `json_encode(..., JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)`; semua interpolasi (`u.id`, label) melalui helper `escHtml()` JS sebelum masuk `innerHTML`.
  - `admin/layouts/admin.blade.php` (top-search): `escHtml()` pada `x.url`/`x.title` di 3 seksi (produk, pesanan, pengguna) — sebelumnya `x.name`/`x.no_order` mentah; bonus: label hasil pencarian kini tampil benar (sebelumnya key mismatch).
- Regresi baru `AdminXssNameTest` (3 test, 7 assertion): embed hex-encode `<img`, `escHtml` hadir, pola interpolasi rentan hilang; API `office.search` tetap kirim title mentah (escaping di sisi konsumen).
- Verifikasi: test targeted 10/10 lulus (bersama `AdminUiFixTest`), `php artisan view:cache` OK. Full suite saat ini MERAH di area 2FA karena refaktor 2FA sedang berjalan dari thread lain (file `TwoFactorController.php` transien terhapus) — bukan area commit ini; disentuh hanya 3 file milik fix ini (git add selektif).

## 2026-12-04 — Fix MEDIUM: guard refundItems tanpa status/pending guard (commit menyusul)
- Temuan run-1 `refund-service.refundItems.no-cap-no-status-guard` — diterapkan SEBAGIAN:
  - `RefundService::refundItems`: guard kini dievaluasi DI DALAM transaksi dengan
    `lockForUpdate()` baris order (disiplin `complete()`): (1) tolak jika ada refund
    request `requested` pending; (2) tolak jika order sudah `dana_dikembalikan`
    (menyekat refund kedua atas uang yang sama + reversal tier ganda).
  - `admin/orders/show.blade.php`: form "Pengembalian Dana" disembunyikan pada order
    `dana_dikembalikan` / punya refund pending (menutup jebolan UI audit).
  - **Cap "refund ≤ pembayaran terverifikasi" TIDAK diterapkan** — bertentangan dengan
    aturan A pemilik 28 Nov 2026 ("refund boleh dicatat tanpa/melebihi pembayaran
    terverifikasi", commit c3470a6, test RefundPolicyTest "aturan A"). Menunggu keputusan
    pemilik sebelum mengubah aturan itu.
  - `blockedReason()` (cek transisi status penuh) sengaja TIDAK dipakai mentah di jalur
    ini: mayoritas status "order lanjut" (sampai_wh_china … selesai) tidak bisa transisi
    ke dana_dikembalikan, padahal semantik DP "barang habis → order lanjut" butuh
    partial refund di status tersebut.
- Regresi: 3 test baru di RefundTest (pending ditolak, dana_dikembalikan ditolak, UI form
  hilang di kedua state). RefundTest+RefundPolicyTest+SplitBox 29/29 lulus; PHPStan 0 error.
- Full suite 1235 test: 1220 lulus, 1 skip; 14 gagal semuanya di area 2FA milik refaktor
  thread lain yang masih berjalan (TwoFactorController.php transien terhapus) — bukan area
  perubahan ini.

## 2026-12-04 — Aturan A dicabut: refund tanpa pembayaran terverifikasi kini ditolak (keputusan pemilik)
- Keputusan pemilik 4 Des 2026: "masa belum bayar kita suruh refund" — aturan A lama
  (28 Nov 2026, commit c3470a6, "tanpa cap") DICABUT. Ini sekaligus menuntaskan sisa
  rekomendasi temuan MEDIUM audit run-1 `refund-service.refundItems.no-cap-no-status-guard`.
- `RefundService::refundItems` (dalam transaksi, baris order terkunci):
  - Tolak refund jika order belum pernah punya pembayaran terverifikasi (non-refund).
  - Cap: uang yang keluar ≤ pembayaran terverifikasi − refund (requested+completed).
    Refund DP yang cuma dikredit ke sisa pelunasan (tanpa uang keluar) TIDAK kena cap —
    semantik "barang habis → order lanjut" (WC #321) tetap hidup (E-1…E-4b lulus semua).
  - Pengecualian `historicalRecord: true` khusus inject order: pesanan inject tidak punya
    record pembayaran (uang lama di luar sistem) — pencatatan refund qty historis tetap bisa.
- View detail order admin: form "Pengembalian Dana" kini juga disembunyikan di order
  tanpa pembayaran terverifikasi (konsisten dengan guard server).
- Test: "aturan A: tanpa cap" direvisi jadi 2 test (ditolak tanpa bayar; ditolak melebihi
  sisa, termasuk sisa berjalan setelah refund parsial). Fixture RefundOrderStatusTest +
  test FP di RefundTest diberi pembayaran terverifikasi. Full suite 1235/1236 (1 skip MySQL);
  PHPStan 0 error.

## 2026-12-04 — Fix 2 LOW audit: auth.session di payment-proofs + cap refund dalam transaksi
- **LOW (a) `office.payment-proofs.missing-auth-session`**: rute `/office/payment-proofs/{path}`
  kini memakai `['auth','auth.session','admin']` — sesi admin yang diambil sebelum rotasi
  password ikut mati di pembaca bukti bayar, sama seperti seluruh group /office.
- **LOW (b) `refund-service.refund-cap-check-then-act-race`**: cap refund kini di-re-check
  DI DALAM transaksi dengan `lockForUpdate()` baris order lewat helper baru
  `assertRefundCapWithinTransaction()` — dipasang di `request()` (requestFull/requestPartial/
  requestByCustomer), `directRefund()`, dan `complete()` (nominal refund sendiri
  dikecualikan dari alreadyRefunded). Dua sesi admin yang submit serentak tidak bisa lolos
  berduaan melampaui pembayaran terverifikasi; cek controller tetap ada untuk pesan UX.
- Test: 2 regresi baru di RefundTest (requestPartial > sisa ditolak di level service; request
  kedua ditolak setelah refund pertama selesai). Fixture uji yang memanggil jalur refund di
  order tanpa pembayaran kini dibayar dulu via helper `payOrderVerified()` (konsisten aturan
  A revisi). Full suite 1238 test: 1237 lulus, 1 skip MySQL; 1 gagal = MerchCategoryTest milik
  WIP thread lain (seeder-nya masih dimodifikasi di working tree) — bukan area perubahan ini.

## 2026-12-04 — Validasi & tuntas 6 lead needs_validation audit run-1 (semua SELESAI)
1. **admin-seeder-default-password-production** — AdminSeeder kini menolak membuat akun
   super admin dengan password 'password' di produksi: wajib env ADMIN_SEED_PASSWORD,
   tanpa itu db:seed gagal keras. Non-produksi tetap 'password' (test/idempotent).
2. **auth.2fa.otp-attempt-cap-reset-by-resend** — resend tidak lagi mereset penghitung
   tebakan salah (budget tebakan menempel ke sesi 2FA, bukan ke kode); login ulang =
   budget segar. Debounce OTP jadi atomik (Cache::add) — dua POST bersamaan tak bisa
   lolos berduaan.
3. **refundItems.dp-gross-price-basis** — akar masalah ekonomis: refund DP berbasis harga
   penuh + koin/voucher hangus bisa menghasilkan "kelebihan" fiktif (uang keluar >
   uang masuk, mis. refund 175 rb padahal masuk 165 rb). Uang keluar DP kini dipotong
   ke sisa pembayaran terverifikasi (refund tetap tercatat harga penuh); FP tetap
   ditolak keras bila melebihi sisa.
4. **share-mint.uncapped-credit-per-owner** — cap harian per pemilik kode share:
   default 100 event/hari (500 koin), atomik via Cache::add+increment, bisa diatur
   settings `coin_share_daily_cap` (terdaftar di seeder + panel admin). Farming IP
   rotasi kehabisan ekonomi; penggunaan normal tak terganggu.
5. **purge-crush-accounts-order-cascade-race** — purge kini mem-kunci baris user dan
   re-check whereDoesntHave('orders') di dalam transaksi yang sama: order yang
   kebablasan dibuat saat sweep tidak mungkin terkaskade terhapus.
6. **splitbox-service.closeBatchAndRefund.no-batch-lock.duplicate-refund-race** —
   status kloter di-re-check dengan baris batch TERKUNCI di awal transaksi: dua admin
   menutup kloter serentak tidak lagi menghasilkan refund ganda (replay test: panggilan
   kedua dengan instance stale → 0 refund baru).
- Test baru: AdminSeederTest (2), PurgeCrushAccountsTest (2), split-box race replay (1),
  share daily cap (1), OTP attempts (2), DP cash cap (1). Full suite 1247 test: 1246
  lulus + 1 skip MySQL (exit 0); PHPStan 0 error.

## 2026-12-04 — Hardening referral: cap bulanan bonus referrer (permintaan pemilik)
- Pemilik meminta temuan yang di-reject (referral-chain.phone-only-identity-binding) tetap
  dibendung. Konteks: ditolak sebagai temuan karena ROI farming negatif (akun palsu harus
  menyelesaikan order ratusan ribu untuk panen ±4 rb koin diskon), bukan karena tidak ada
  gap — guard lama (id/HP sama) memang lolos untuk akun dengan nomor HP berbeda.
- `OrderStatusService::creditReferrerFirstOrder`: bonus referrer (3.000 koin) kini berhenti
  di cap bulanan setting `coin_referral_referrer_monthly_cap` (default 20, 0 = tanpa batas)
  — dievaluasi dalam transaksi yang sama dengan lock referrer. Referee tetap maks 1× per
  akun (sudah terbatas "order pertama" secara alami).
- Setting terdaftar di SettingsSeeder + panel admin (group koin). Regresi: CoinEarnTest
  cap 3 referee → hanya 2 dibayar. Full suite 1250 test: 1249 lulus + 1 skip; 1 gagal =
  MerchCategoryTest milik WIP thread lain.

## 2026-12-04 — Bug-hunt dari log produksi lokal: verifikasi bayar di status salah kini ramah admin
- Sweep laravel.log (111 MB): mayoritas ERROR berasal dari test suite (channel `testing`,
  noise); error env=local (pemakaian nyata) sangat sedikit dan mayoritas one-off.
- Satu perbaikan nyata: admin verifikasi bukti bayar pada order yang statusnya tidak bisa
  transisi ke Pembayaran Diterima (mis. masih menunggu_pembayaran, bukti dibuat lewat
  jalur manual) → InvalidOrderTransitionException. Konvensi aplikasi sudah mengubahnya jadi
  pesan validasi (bukan 500), TAPI dana tidak tercatat. Kini (OrderPaymentController::verify):
  dana TETAP tercatat terverifikasi (fakta uang masuk, pola yang sama dengan order gagal),
  status tidak dipaksa, dan admin dapat pesan jelas. Regresi: AdminPaymentGuardTest (2).
- Hardening kecil: ImageOptimizerService memberi pesan jelas bila file sumber tidak ada
  (sebelumnya cryptic "Directory not found" dari Intervention); PageAssetController sudah
  menangani dengan report() sejak awal (39× log = handled, upload tetap sukses).
- Log lain yang dinilai bukan bug: Turnstile (wajar non-produksi), GA4 MP gagal (menunggu
  kredensial saat deploy), TwoFactorController include (insiden Avast, sudah beres),
  watermark "unsupported format" (test fake-file, fallback aman).

## 2026-12-04 — Fix email template: badan dobel & template custom tidak terpakai (umpan pemilik)
- Umpan pemilik (OTP 4 Des, dilihat via viewer HTML): email multipart/alternative berisi
  DUA body — text/plain berisi HTML mentah template, text/html berisi template terbungkus
  layout default Laravel (dua desain campur). Akar: EmailTemplateService::override()
  menStopel body HTML utuh ke MailMessage->line(), jadi Laravel menganggapnya paragraf.
- Fix: saat template aktif, callback withSymfonyMessage kini MENIMPA konten email secara
  langsung — html = body template utuh (desain custom benar-benar terpakai, sebelumnya
  justru yang tidak pernah tampil di client), text = versi teks polos (strip <head> +
  strip_tags + rapikan spasi). Berlaku untuk SEMUA template email yang aktif, bukan cuma OTP.
- Regresi: EmailTest — email tersusun wajib berisi desain template, bebas marker layout
  default, dan text/plain benar-benar polos. Full suite 1253 test: 1252 lulus + 1 skip (exit 0).

## 2026-12-04 — Desain email bermerek baru (permintaan pemilik: ganti desain krem)
- Layout baru `resources/views/mail/branded.blade.php`: latar #F4F5F7, kartu putih radius 14,
  logo + garis aksen #4FC3F7 di header, konten 14px system-font, footer dalam-kartu + copyright.
  Email-safe (tabel + inline style, tanpa Tailwind) — terverifikasi via preview visual.
- `EmailTemplateService::override()`: body template (teks polos maupun HTML) kini dibungkus
  layout bermerek; html = desain bermerek, text = teks polos. Desain kini MILIK KODE
  (1 sumber untuk semua 27 template), bukan HTML nyelip di database — template di DB tetap
  berisi konten teks yang mudah diedit admin.
- Port ke checkout v2 (server :8000 yang dipakai pemilik) bersamaan dengan fix badan-dobel.

## 2026-12-04 — Hapus teks "Invoice INV-..." di halaman pesanan customer
- `frontend/order/show.blade.php`: nomor invoice = no_order + prefix "INV-", jadi
  nampilin keduanya redundant & bikin bingung. Halaman customer kini cukup
  "Nomor Pesanan" + tombol Download Invoice PDF; nomor INV- tetap di dalam PDF & admin.

## 2026-12-04 — Ringkasan pembayaran per tahap di detail pesanan (umpan pemilik)
- `frontend/order/show.blade.php`: DP kini tampil 2 tahap jelas — "Bayar di Web · DP"
  (tagihan_web) dan "Bayar di CO Marketplace · pelunasan (estimasi)" (estimasi_co_marketplace);
  FP tetap "Bayar di Web" saja. Baris "Sisa pelunasan" + "Estimasi CO Marketplace" yang
  dobel/membingungkan digabung; "Sudah dibayar" hanya muncul bila ada pembayaran terverifikasi.
- Test RefundPolicyTest disesuaikan (DP = 2 tahap, FP = web saja).

## 2026-12-04 — Aturan bayar final: FP/DP sama-sama ada CO Marketplace (umpan pemilik)
- Semua order kini menampilkan 2 baris: "Bayar di Web" (DP/FP + fee QRIS kalau ada)
  dan "Bayar di CO Marketplace" (DP = sisa pelunasan + fee marketplace; FP = fee CO
  Rp 1 toco / Rp 2.000 shopee). Kata "estimasi" dihapus dari UI.
- Detail pesanan: `show.blade.php` pakai estimasi_co (DP) atau fee_co (FP).
- Invoice PDF: perbaiki FP yang tadinya tampil "Estimasi CO Marketplace Rp 0" —
  kini nominal CO toko = fee_co utk FP.
- Checkout: label "Estimasi CO Marketplace"/"Biaya CO Marketplace" → "Bayar di CO Marketplace".
- Test RefundPolicyTest disesuaikan (FP juga punya baris CO Marketplace).

## 2026-12-04 — Redesign "Riwayat Status" di detail pesanan user (umpan pemilik)
- Timeline baru: rail vertikal 2px + titik 14px (masa lalu = titik hollow, terkini =
  titik ink penuh + ring halus), judul 15px, status terkini diberi chip mono "SAAT INI"
  (hijau #167A3D), meta tanggal/aktor 12px, catatan admin jadi blok abu terpisah
  (tidak lagi nyisip di belakang "—").
- CSS od-tl di resources/css/app.css; markup di komponen order-timeline-row (variant
  frontend) + fallback order tanpa log. Variant admin tidak diubah.
- Fixture visual: storage/app/timeline-preview.html; OrderTimelineTest 17/17 lulus.

## 2026-12-04 — Buang note redundan "Bukti bayar diunggah" di baris status Ditahan (umpan pemilik)
- PaymentProofService: saat user unggah bukti, event "Mengunggah Bukti Bayar" (oleh user)
  sudah menjelaskan; baris status "Menunggu Verifikasi Admin" tidak lagi diberi note
  "Bukti bayar diunggah" yang malah terbaca nyeleneh. Order/Timeline test 26/26 lulus.

## 2026-12-04 — Invoice PDF: bersihkan blok non-desain + dukungan karakter Mandarin (umpan pemilik)
- Dihapus dari invoice (tidak ada di desain dokumen yang disetujui): baris "Rute Pengiriman",
  baris "Ongkir ... (termasuk di harga)", chip status/tier pelanggan ("MVP" + "MVP Silver"
  yang tampil dobel). Packing receipt (browser) tidak diubah.
- Font CJK: resources/fonts/NotoSansSC-{Regular,Bold}.ttf (subset fontTools dari Noto Sans SC —
  Latin-1 + kana + GB2312 penuh + tanda baca CJK/fullwidth; 2,3 MB per file, daftar karakter
  di storage/app/cjk-chars.txt). Daftar via @font-face file:// seperti Inter.
- Dompdf 3.1 punya fallback per-glyph (Text::apply_font_mapping) — 'Noto Sans SC' ditempel di
  ujung stack body/.mono/.display: Latin tetap Inter, Mandarin otomatis jatuh ke Noto.
- Pitfall weight 600: dompdf memetakan subtype "600" (bukan "bold") — butuh @font-face
  font-weight:600 tersendiri; tanpa itu teks semibold ber-CJK tampil "?????".
- Font penuh (10,5 MB) membuat render PDF OOM di memory_limit 128M → subset 2,3 MB menyelesaikan.
- Invoice asli MER-0003 terverifikasi: nama toko 重返未来1999旗舰店 & SKU Mandarin terbaca.
  Test InvoiceItemAttributionTest direvisi (rute/ongkir memang tidak lagi tampil).

## 2026-12-04 — Hapus kolom "Stok" di tabel /office/products (umpan pemilik)
- Kolom Stok (pill Tersedia/Kosong) dihapus dari tabel daftar produk biar tabel lega;
  info ketersediaan tetap bisa dilihat lewat filter "Semua Stok" di toolbar dan
  dikelola di form produk (edit). Toolbar filter tidak diubah.

## 2026-12-04 — Penyesuaian Pre-order Builder (umpan pemilik, 6 poin)
- JSON konten naik ke v3: { bonus: {nominal, items, start, end}, banner, tiers: [{min, cols, items: [{img, note}]}] }.
- Ketentuan Bonus: editor hanya isi 4 nilai (nominal ¥, maks item, mulai, selesai);
  kalimat pengantar + "hubungi kami melalui chat!" dibentuk sistem, tanggal tampil
  otomatis (format "10 – 24 Desember 2026" sebulan / "28 Des 2026 – 5 Januari 2027" lintas bulan).
- "Baris Foto" jadi tahap "Minimum Pembelian": nominal minimum ¥ + 1–5 foto + catatan
  kecil per foto (opsional, cth "random item"), bisa dibuat berkali-kali.
- "Judul kecil di atas banner" & "Meta Deskripsi (SEO)" dihapus dari editor; SEO otomatis.
- Lewat tanggal selesai: halaman 404 di publik (PublicSlugController::isExpired) dan
  cron harian `preorder:expire` (08:40 WIB) mengosongkan konten + menghapus SEMUA file
  di storage preorder/ — tidak ada foto orphan.
- Kompatibilitas: konten v2 lama (rows) tetap tampil (tanpa judul tahap) dan dibaca editor.
- Server tetap memvalidasi: path wajib preorder/*, note strip_tags max 120, tier max 80.

## 2026-12-04 — Label tipe pembayaran "Dp" → "DP" (umpan pemilik)
- Riwayat Pembayaran di detail order admin + halaman /office/payments: tipe pembayaran
  kini pakai label rapi (DP / Full Payment / Pelunasan / Refund / Denda), bukan ucfirst
  mentah yang menghasilkan "Dp".

## 2026-12-04 — Card biaya admin: tahapan pembayaran jelas (umpan pemilik — kebingungan 220rb vs 275rb)
- Order DP Shopee: customer membayar pelunasan Rp 275.000 di Shopee (sisa barang 220.000 × 1,25
  fee), tapi kartu admin menampilkan "Sisa Pelunasan Rp 220.000" bersebelahan "CO Marketplace
  Rp 275.000" tanpa penjelasan — sangat membingungkan.
- Ringkasan admin kini seperti halaman customer: "Bayar di Web" + "Bayar di {Platform}
  (Marketplace)" (nominal yang dibayar customer) + "Sudah Dibayar (Web)". Baris "CO Marketplace"
  dan "Sisa Pelunasan" yang dobel dihapus.
- Kartu Pelunasan & Denda: tampil "Pelunasan di {Platform} (dibayar customer)" = estimasi CO,
  lalu rincian "→ Dicatat di sistem (nilai barang)" + "→ Selisih = fee marketplace".
  Konfirmasi tombol menjelaskan bedanya. NOMINAL YANG DICATAT SISTEM TETAP NILAI BARANG —
  kalau 275rb dicatat, total terverifikasi 495rb dan hitungan refund kacau.
- Bug kecil: @php(...) multi-baris di blade tidak terkompilasi Blade (parse error) → blok @php.

## 2026-12-05 — Pre-order v4: banyak blok banner dalam 1 halaman (umpan pemilik)
- Konsep baru (konfirmasi pemilik): TETAP satu halaman /preorder-baru, tapi isinya
  sekarang BANYAK blok banner. Tiap submit = satu paket lengkap: banner + periode
  mulai–selesai + ketentuan bonus (nominal ¥ & maks item) + tahap minimum pembelian
  (foto bonus + catatan per foto). Banner antar-blok bebas beda atau sama.
- JSON konten naik ke v4 {v:4, blocks:[{banner,start,end,bonus,tiers}]}. Konten v3/v2
  lama otomatis dipetakan jadi satu blok (display maupun saat disimpan ulang).
- Menu admin /office/preorder = DAFTAR blok: thumbnail banner, periode, bonusan,
  dan STATUS yang dihitung dari tanggal berakhirnya — Dijadwalkan (belum mulai),
  Aktif, Selesai (lewat end). Diurut dari end terdekat (contoh pemilik: A 1–15,
  C 2–18, B 4–24 → urutan A C B). Klik "Tambah / Sunting Banner" buka editor.
- Kartu Publikasi di editor kini menampilkan status saat ini (Terbit/Draf).
- Halaman publik hanya menampilkan blok dalam masa preorder (blok tanpa tanggal =
  selalu aktif); semua blok selesai + halaman terbit = 404.
- Cron preorder:expire kini per-blok: blok lewat end dihapus, fotonya ikut terhapus
  KECUALI masih dipakai blok lain; file preorder/ yang tak dirujuk konten mana pun
  ikut disapu (anti orphan). Semua blok habis = konten dikosongkan (404).
- Editor resources/js/cms-editor.js ditulis ulang untuk daftar blok (tambah/hapus
  banner, upload, tahap berulang per blok).

## 2026-12-05 — Fix: navbar "Pre-order Baru" salah sasaran + status halaman kelihatan
- Link navbar (desktop & mobile) tadinya ke beranda#merch-baru (anchor homepage
  lama) — sekarang ke /preorder-baru, halaman builder preorder. Ada state aktif
  (biru) saat halaman itu dibuka.
- Daftar admin preorder menampilkan chip status halaman: "Halaman Terbit" atau
  "Halaman Draf — belum tampil di publik" (akar masalah 404: halaman tertinggal
  Draf).

## 2026-12-05 — Pre-order: tiap banner entri sendiri (simpan/sunting/hapus sendiri), publik tetap 1 halaman
- Konfirmasi pemilik: berbeda dari revisi sebelumnya, tiap banner kini = SATU baris
  database PreorderPage (slug unik preorder-XXXX). Simpan dari form "Tambah" = entri
  baru; sunting = satu banner; tombol Hapus per baris (foto ikut dibersihkan kecuali
  masih dipakai banner lain).
- Publik /preorder-baru tetap SATU halaman: controller mengumpulkan semua entri
  terbit yang dalam masa preorder (status dihitung dari tanggalnya), diurut dari
  end terdekat. Tidak ada banner aktif = halaman Menyusul (bukan error).
- Slug 'preorder-baru' khusus halaman gabungan; entri per banner bisa diakses
  langsung lewat slug uniknya (tampil bila terbit & dalam periode).
- Cron preorder:expire: entri lewat end dihapus utuh + fotonya (kecuali dipakai
  entri lain); file preorder/ tak dirujuk entri mana pun ikut disapu.
- Navbar "Pre-order Baru" (desktop & mobile) kini ke /preorder-baru — semula
  beranda#merch-baru (sisa anchor lama); state aktif saat halaman dibuka.
- Editor cms-editor.js kembali satu blok per halaman (banner, periode, bonus,
  tahap berulang). Sunting tidak mengubah slug entri.

## 2026-12-05 — Kartu Pelunasan & Denda: angka rupiah pakai font normal
- Umpan pemilik: angka 0 di breakdown pembayaran memakai font mono (Roboto Mono,
  gaya nolnya khas) — terasa aneh. Semua nilai rupiah di kartu Pelunasan & Denda
  (pembayaran web, pelunasan marketplace, rincian, denda) kini pakai font normal
  turunan halaman. Kode identitas (nomor invoice, kode voucher, SKU) tetap mono.

## 2026-12-05 — Status "Selesai" = pelunasan tercatat otomatis (umpan pemilik)
- Sesuai pemahaman pemilik: status Selesai berarti uang pelunasan sudah masuk dari
  marketplace. Kini OrderStatusService::changeStatus → Selesai otomatis membuat
  pembayaran tipe "Pelunasan" TERVERIFIKASI (tanpa bukti) dengan nominal nilai
  barang (total − pembayaran terverifikasi).
- Hanya untuk scheme DP; FP lunas penuh tidak membuat settlement. Idempotent:
  entri settlement yang sudah ada tidak diduplikasi (aman maju-mundur status /
  data lama).
- Tombol "Tandai Pelunasan Diterima" + route POST /orders/{no}/settlements
  DIHAPUS — kartu Pelunasan & Denda jadi ringkasan teks + hint cara kerja baru.
- verified_by diisi bila aksi lewat web (admin asli); dari service/cron tetap null.

## 2026-12-05 — Card Item Pesanan dipangkas sampai total (umpan pemilik)
- Card "Item Pesanan" di detail order admin tidak lagi menampilkan breakdown
  pembayaran (Bayar di Web / Bayar di Shopee Marketplace / Sudah Dibayar Web) —
  cukup Subtotal, Total Pesanan, Dana Dikembalikan (bila ada), Pembayaran Bersih,
  Fee QRIS (bila ada). Rincian per tahap ada di kartu Pelunasan & Denda.
- Fee marketplace (Bayar di Shopee dsb.) memang tidak masuk laporan keuangan:
  Laporan menghitung Payment (DP/Full/Pelunasan = nilai barang); fee marketplace
  hanya info untuk memberi tahu customer berapa yang harus dibayar di sana.

## 2026-12-05 — Tombol WhatsApp mengapung di beranda (umpan pemilik)
- Setting baru `wa_admin` (grup social, Pengaturan Sistem): nomor WhatsApp admin
  format 62xxx (input 08xx ikut dinormalkan ke 62).
- Komponen <x-floating-wa />: tombol bulat hijau mengapung kanan-bawah beranda,
  label "Chat Admin" muncul saat hover/focus, langsung ke https://wa.me/{nomor}.
  Nomor kosong = tombol tidak tampil. Pratinjau visual: storage/app/wa-float-preview.html.

## 2026-12-05 — Rapihkan card admin: tanpa "Pembayaran Bersih" & tanpa hint pelunasan
- Card "Item Pesanan" detail order admin: baris "Pembayaran Bersih" dihapus —
  total pesanan sudah mewakili (umpan pemilik). Baris Dana Dikembalikan tetap.
- Kartu Pelunasan & Denda: hint "Saat status order diset Selesai, pelunasan ini
  tercatat otomatis..." dihapus. Pesan "Pelunasan diterima — order lunas" hanya
  muncul untuk DP dengan sisa 0. Halaman inject tidak diubah (form hitung live).

## 2026-12-05 — Rapikan label setting WhatsApp (umpan pemilik)
- Label setting di Pengaturan Sistem diringkas: "Link WhatsApp (ikon sosmed di
  navbar & footer)" dan "Nomor WA admin untuk tombol chat di beranda (62xxx)".
  Description lama terlalu panjang/gaya AI.

## 2026-12-05 — Hapus label pengiriman, packing list baca CJK, invoice 1 lembar (umpan pemilik)
- Fitur Label Pengiriman dihapus total: tombol di detail order admin, route
  GET /orders/{no}/shipping-label, method AdminOrderController::shippingLabel,
  view admin/orders/shipping-label.blade.php, dan test-nya.
- Packing list PDF kini memuat font Noto Sans SC (subset) di ujung stack font —
  nama/SKU produk beraksen Mandarin tetap terbaca (sama seperti invoice).
- Invoice PDF di-rampingkan (margin/padding/judul/rongga antar seksi dipangkas)
  sehingga muat 1 lembar A4 walau order ramai (4 item + koin + catatan + alamat
  panjang terverifikasi 1 halaman via pengukuran dompdf).

## 2026-12-05 — Kartu Pelunasan & Denda di FP + Tanggal Order tanpa tombol simpan (umpan pemilik)
- FP (/profile/orders/...) kini menampilkan kartu "Pelunasan & Denda" (DP) /
  "Denda & Hangus" (non-DP) versi customer: sisa pelunasan (nilai barang),
  info bayar lewat marketplace (fee hanya info harga), dan status denda
  ("Tidak ada denda aktif..." saat bersih; denda berjalan saat Hangus).
  Tanpa aksi admin.
- Tanggal Order di admin tidak lagi punya tombol Simpan sendiri — input tanggal
  ikut form status (atribut form=) dan disimpan via tombol "Perbarui Order" di
  kartu Aksi Order. Route PATCH /orders/{no}/date + updateDate() dihapus;
  OrderStatusController::update kini juga menerima tanggal_order (status sama
  tidak lagi melempar transisi tidak sah — cukup tanggal yang berubah).
- Test lama yang menggantung di label/aset lama diselaraskan: RefundPolicyTest
  (label kartu DP + Sisa Pelunasan), EmailTest (aksen brand baru #635EE2).
  Test baru: OrderPenaltyCardTest (3 kasus kartu FP).

## 2026-12-05 — "Produk Terlaris" dihidupkan (sold_count tidak pernah terisi) (umpan pemilik)
- Akar masalah: kolom products.sold_count tidak pernah di-increment di mana pun —
  dashboard selalu kosong berapa pun status order. Bukan soal "harus Sedang
  Diproses".
- Aturan baru (SoldCountService, hitung ulang/idempotent): item dihitung terjual
  begitu order punya pembayaran TERVERIFIKASI (non-denda); refund per item
  (refunded_qty) mengurangi; order Pembayaran Gagal / Dana Dikembalikan tidak
  dihitung walau ada pembayaran terverifikasi.
- Hook: verifikasi bukti bayar (OrderPaymentController::verify), perubahan status
  (OrderStatusService::changeStatus), refund item (RefundService::refundItems).
- Command backfill `php artisan soldcount:sync` untuk data lama (jalankan sekali
  saat deploy VPS).

## 2026-12-05 — Laporan: breakdown 3 kartu atas (umpan pemilik: terasa rancu)
- Total DP Diterima → + "{n} order DP terverifikasi".
- Total Pelunasan → + "{n} pelunasan · nilai barang, fee marketplace di luar laporan".
- Total Penjualan (Selesai) → + "{n} order selesai — bayar penuh a · DP b".
- Catatan dasar periode di bawah baris kartu: DP & Pelunasan mengikuti tanggal
  pembayaran terverifikasi; Penjualan mengikuti tanggal order (nilai barang).

## 2026-12-05 — Laporan diperluas jadi 9 kartu (3×3) (umpan pemilik)
- Kartu baru: Bayar Penuh Diterima (uang masuk FP via web), Pesanan Dibuat
  (volume semua status), Dana Dikembalikan (refund selesai — uang keluar).
- Kartu Hangus diganti basis: kini nilai order yang hangus di periode ini
  (tanggal hangus_at) — definisi lama (pembayaran terverifikasi pada order
  hangus) nyaris selalu Rp 0 karena order hangus tidak dibayar.
- Tiap kartu punya baris rincian (jumlah order) + catatan dasar periode.

## 2026-12-05 — Dashboard: baris "Preorder Segera Berakhir" di Butuh Perhatian (umpan pemilik)
- Baris ke-5 di panel Butuh Perhatian: banner preorder publish yang masa
  berlakunya tinggal <= 3 hari (per blok; draft tidak dihitung). Link ke
  /office/preorder (daftar sudah diurut end terdekat).
- Alasan: satu-satunya item butuh perhatian yang hanya bisa diatasi pemilik
  (perpanjang end date); kalau lewat, cron menghapus entri + menyapu foto.

## 2026-12-05 — Form produk: pesan atribut/varian tampil inline (ala WooCommerce) (umpan pemilik)
- Kotak pesan global (#pf-msg) tidak lagi dipakai untuk aksi atribut/varian.
  Dua kotak inline baru: #attr-msg di bawah tombol Simpan Atribut, #var-msg di
  bawah tabel varian. Simpan Atribut, Buat Variasi Otomatis, Simpan Varians,
  bulk, hapus varian, dan navigasi halaman varian semuanya menampilkan pesan
  di seksinya — tanpa scroll memaksa & tanpa menyentuh pesan produk utama.
- Pesan yang dibawa lewat sessionStorage setelah reload (mode create) tetap di
  kotak global karena posisi tab belum tentu terbuka. Local var `attrMsg`
  di-rename jadi attrMsgText (sebelumnya men-shadow elemen #attr-msg).

## 2026-12-05 — Kategori merch: ambang kategori baru 3 → 2 produk (umpan pemilik)
- Nama game TETAP dilarang jadi kategori (beda konteks — konfirmasi pemilik);
  stoplist game + buang tag [...] tetap berlaku.
- MIN_PRODUCTS_PER_CATEGORY 3 → 2: dua produk yang berbagi kata kunci langsung
  mendapat kategori baru saat generate (merch:auto-categories / aksi admin),
  bukan dibuang ke Other.
- Kategori baru kini diambil dari NAMA produk saja — slug tidak ikut dipilah
  (slug lama yang beda dari nama bisa menciptakan kategori sampah saat produk
  membesar; slug tetap dipakai untuk matching kategori lama di fase 1).

## 2026-12-05 — Kategori merch: ambang kategori baru 2 → 5 produk (umpan pemilik)
- Umpan pemilik: total produk ±3000 dan terus naik — kata yang cuma dipakai
  segelintir produk tidak layak jadi kategori. MIN_PRODUCTS_PER_CATEGORY = 5.
- Sisa aturan tetap: nama game dilarang jadi kategori, tag [...] dibuang,
  stopword aktif, kategori baru hanya dari nama produk (bukan slug).

## 2026-12-05 — Voucher: issue ke pelanggan tertentu via EMAIL (umpan pemilik)
- Modal "Terbitkan" di menu voucher tak lagi minta ID user angka — sekarang
  input EMAIL pelanggan, bisa lebih dari satu (dipisah koma/spasi/Enter).
- Email tak terdaftar dilewati & dilaporkan di flash ("Email tidak ditemukan:
  x@y"); tidak ada voucher terbuang setengah. AdminLog per penerima mencatat email.
- Checkbox "Bisa diklaim pelanggan" (is_public) tetap terpisah: centang = muncul
  di rak klaim Wallet user; tanpa centang = hanya bisa didapat lewat issue personal.
- Test: VoucherIssueEmailTest baru (3 kasus); 4 test lama yang masih POST
  user_id diselaraskan ke email.

## 2026-12-05 — Voucher: picker penerima dropdown (chips) di modal Terbitkan (umpan pemilik)
- Input email teks di modal "Terbitkan" diganti picker ala modern: kotak chips
  dengan dropdown typeahead — ketik nama/email, klik hasil (atau Enter = pilih
  opsi pertama), bisa menambah beberapa pelanggan sekaligus, hapus per chip (×)
  atau Backspace saat input kosong.
- Endpoint baru GET /office/vouchers/recipients?q= (VoucherController::recipients)
  — cari user by nama/email, max 8 hasil.
- Hidden input email tetap koma-separated → controller issue() tidak berubah.
- Terverifikasi manual di browser (login admin 8011): chips terisi, submit
  menghasilkan "Voucher diterbitkan ke 2 pelanggan", kartu Sudah Diterbitkan = 2.

## 2026-12-05 — Voucher: penerima langsung di form buat, Nama dihapus, masa berlaku kalender (umpan pemilik)
- UX fix: picker penerima (chips + typeahead) sekarang juga ada di form "Buat
  Voucher Baru" sebagai field opsional — sekali isi, template jadi + langsung
  terbit ke pelanggan yang dipilih (flash gabungan). Tidak perlu lagi buka
  modal Terbitkan per baris.
- Kolom "Nama Voucher" dihapus dari form buat, dialog sunting, tabel, dan
  opsi pilih voucher di modal gift. Kode voucher + nominal dianggap cukup
  (kolom DB name tetap ada, tak dipakai).
- Masa berlaku diganti kalender: field "Berlaku Mulai" & "Berakhir" (date)
  menggantikan "Masa Berlaku (Hari)". Migrasi vouchers.valid_from + valid_until
  (nullable date). Issue & klaim: expires_at = valid_until endOfDay (tanggal
  terakhir masih bisa dipakai); voucher lama tanpa kalender tetap pakai
  valid_days. isUsable menolak voucher sebelum tanggal mulai.
- Validasi: valid_until harus >= valid_from.
- Test: VoucherAdminTest dipindah ke kalender + test tolak tanggal terbalik;
  VoucherIssueEmailTest +2 (buat+terbit langsung w/ valid_until endOfDay,
  isUsable sebelum valid_from). Full suite 1296 test hijau (1 skip wajar).

## 2026-12-05 — Polish /office/vouchers biar rata sama admin lain (impeccable polish)
- Copy ketinggalan zaman diganti (sisa model "hari"): sub judul halaman, sub kartu
  Buat Voucher Baru, dan catatan bawah tabel — semua sekarang nyebut periode
  tanggal, bukan "dihitung sejak diterbitkan".
- Badge Aktif/Nonaktif diganti gaya badge admin (pill ber-titik, tanpa ikon) —
  sama seperti halaman Pengguna; tag "Publik" buang border (tint saja).
- Dialog Sunting/Terbitkan sekarang center di layar sempit + max-width
  calc(100vw-2rem) — sebelumnya nempel ke kiri.
- Picker penerima dirapihkan: style inline dipindah ke <style> (radius 8 sesuai
  input admin, focus-within border ink, hover & chip via CSS), dan navigasi
  keyboard dropdown: ↓/↑ pilih opsi, Enter pilih yang terpilih (sebelumnya
  selalu opsi pertama; Enter di form buat voucher pun sempat mati karena JS
  nyari closest('dialog')).
- Dialog Sunting voucher lama (valid_days) kasih catatan hitungan hari legacy.

## 2026-12-05 — Voucher: distribusi = satu pilihan (radio), checkbox "Bisa diklaim" di form buat dihapus (umpan pemilik)
- Umpan pemilik: hint "kosongin kalau mau dipajang di rak klaim" + checkbox
  "Bisa diklaim pelanggan" = dua kontrol untuk satu keputusan, mubazir.
- Form Buat Voucher Baru sekarang pakai radio "Distribusi":
  pelanggan (picker muncul, wajib isi minimal 1) / pasang di rak klaim publik /
  template aja. is_public ikut pilihan; checkbox is_public hilang dari form buat
  (dialog Sunting tetap punya, konteksnya edit template).
- Pilih pelanggan tanpa penerima ditolak: "Pilih minimal satu pelanggan
  penerimanya." JS toggle picker/catatan per pilihan.
- Test: VoucherIssueEmailTest +2 (publik & template saja; pelanggan tanpa
  penerima), VoucherClaimTest pakai distribusi=publik. Full suite 1298 hijau.

## 2026-12-05 — Voucher: opsi distribusi "Template aja, nanti diterbitkan" dihapus (umpan pemilik)
- Form Buat Voucher Baru tinggal dua jalur: Terbitkan ke pelanggan / Pasang di
  rak klaim (publik). Validasi in:pelanggan,publik; POST tanpa distribusi
  dianggap pelanggan (wajib ada penerima).
- Test: VoucherAdminTest/AdminVoucherTest/UAT pakai distribusi=publik;
  VoucherIssueEmailTest ganti kasus "tanpa distribusi" jadi ditolak (email wajib).

## 2026-12-05 — Migrasi valid_from/valid_until digabung ke create_vouchers_table (permintaan pemilik)
- Kolom kalender voucher langsung dibuat di 2026_10_28_113539_create_vouchers_table;
  migrasi terpisah 2026_12_05_100000_add_valid_range dihapus. Cocok untuk
  migrate fresh — tidak ada langkah tambahan.

## 2026-12-05 — Sunting user: admin bisa konfigurasi alamat & reset password (umpan pemilik)
- Form Sunting User sebelumnya cuma Nama/Email/Password/Role — seksi Info
  Alamat dipagari @unless($user->exists) sehingga hanya tampil saat create.
- Sekarang alamat lengkap ikut di sunting: tgl lahir (opsional saat edit —
  admin/injected bisa kosong), no HP, provinsi→kota→kecamatan→kode pos
  (dropdown berantai, prefill dari data user, rantai wilayah jalan di edit
  terverifikasi di browser), alamat.
- Label Password → "Reset Password (kosongin kalau gak diganti)" biar jelas.
- UpdateUserRequest menerima field alamat (nullable, aturan sama dgn create);
  update() normalisasi no_hp + AdminLog diff mencakup alamat.
- Test baru: AdminUserTest (admin edit alamat + no_hp dinormalisasi + password
  terganti + AdminLog). User tests 32/32 hijau.
