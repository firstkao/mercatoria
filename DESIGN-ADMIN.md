---
name: Mercatoria Admin
description: Design system panel admin /office — dashboard operasional owner toko
mode: Operate
scope: Hanya panel /office. Design system permukaan pembeli ada di DESIGN.md.
colors:
  sidebar: "#1E1E2D"
  sidebarText: "#E7E7EF"
  sidebarMuted: "#9CA3AF"
  contentBg: "#F8F9FA"
  card: "#FFFFFF"
  ink: "#26222F"
  muted: "#757575"
  rule: "#DDDDDD"
  accent: "#26222F"
  success: "#167A3D"
  danger: "#9E2B25"
  warning: "#92400E"
  info: "#0C6FA6"
typography:
  body:
    fontFamily: "Roboto, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 400
  heading:
    fontFamily: "Roboto, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 700
  mono:
    fontFamily: "Roboto Mono, ui-monospace, monospace"
    fontWeight: 400
rounded:
  card: "16px"
  control: "8px"
  pill: "9999px"
elevation:
  card: "0 1px 2px rgba(16,24,40,0.04), 0 1px 3px rgba(16,24,40,0.06)"
---

## Overview

Admin `/office` adalah surface **Operate** — pemakainya satu orang (owner toko) yang menyelesaikan tugas operasional: verifikasi bayar, kelola order, kelola produk, atur sistem. Bedanya dari frontend (editorial paper serif): admin memakai **sans penuh**, latar putih bersih di atas abu terang, kartu rounded dengan shadow tipis, dan sidebar gelap charcoal. Brand hidup lewat detail presisi — angka mono, badge status, accent tajam — bukan dekorasi.

## Typography

- **Semua teks admin pakai Roboto** (keputusan pemilik 28 Nov 2026 — selaras seluruh situs; sebelumnya Schibsted Grotesk). Tidak ada serif Fraunces di admin — itu milik frontend editorial.
- **Heading** — Roboto 700, ukuran turun (h1 20px, bukan 28px) untuk data density.
- **Mono (Roboto Mono)** — hanya untuk angka, kode, nomor order, SKU, tanggal, harga, pagination — keluarga sama dengan angka statistik frontend.

## Colors

| Token | Hex | Peran |
|---|---|---|
| `sidebar` | `#1E1E2D` | Latar sidebar gelap |
| `contentBg` | `#F8F9FA` | Latar konten |
| `card` | `#FFFFFF` | Kartu & tabel |
| `ink` | `#26222F` | Teks utama, nav aktif, fokus input (selaras frontend; indigo pensiun) |
| `muted` | `#757575` | Teks sekunder |
| `rule` | `#DDDDDD` | Border & garis |
| `accent` | `#26222F` | Active nav, fokus input, `accent-color` checkbox/radio |
| `success` | `#167A3D` | Status sukses / trend naik |
| `danger` | `#9E2B25` | Status bahaya / trend turun |
| `warning` | `#92400E` | Status peringatan (pasangan tint `#FEF3C7`) |

Accent `#26222F` (ink) dipakai untuk fokus input dan `accent-color` checkbox/radio — selaras tombol utama frontend. Item nav aktif di sidebar = **pill putih** (latar #fff, teks #1E1E2D, shadow tipis) — "lembar" yang tertarik dari dunia konten; ink penuh di atas charcoal nyaris tidak kontras, sejak 1 Des 2026 diganti. Badge status memakai palet bersama `config/order_statuses` yang dipakai frontend juga (kontras ≥6,37:1) — jangan diubah terpisah per dunia.

Sebelumnya dokumen ini menulis aksen `#FFB300`. Amber tidak pernah dipakai di kode (nol kemunculan di `resources/`), jadi pada 20 November 2026 token diselaraskan ke indigo yang benar-benar dipakai `resources/views/admin/layouts/admin.blade.php`. Rujukan acuan: `DESIGN.md` di root repo.

## Layout

- Sidebar 256px kiri (collapse 68px), topbar 64px (`h-16`), wrapper konten `p-4 sm:p-6 lg:p-8`.
- Sidebar section grouping: Dashboard, Log Sistem, Produk, Toko, Transaksi, Promosi, Pengguna, Konten, Pengaturan.
- Mobile: sidebar jadi drawer (overlay + hamburger).
- Konten maksimal 1300px; tabel `overflow-x-auto` di mobile.

## Components

- **Kartu** — putih radius 16 border `#ddd` shadow tipis; ber-head **h2 16px/700** + subline 12px + chip jumlah di kanan (atau tombol aksi).
- **Stat card** — `rounded-2xl border-#ddd bg-white p-5`, label 12–13px `#757575`, angka besar `font-mono` 24px/700 + sub 12px; ikon kanan dalam kotak warna token.
- **Table** — th 11px/600 `#555` uppercase + `letter-spacing:0.08em` di baris `#F9FAFB`, baris `border-b #F9FAFB`, **row hover `#F9FAFB`**, badge status ber-titik, aksi kanan **pill kecil** (ghost/danger/success) — link underline tidak dipakai lagi kecuali hyperlink murni.
- **Form** — label 12px/500 `#757575`, input/select/textarea radius 8px (h-38px), focus border-ink; section-label dalam kartu 13px/600 `#757575`.
- **Badge** — pill 12px/600 ber-titik warna status (lihat Audit Seragam).
- **Toolbar** — filter + search + aksi bulk + reset, tombol pill; bulk-aksi sering jadi kartu terpisah di atas tabel.
- **Dialog/modal** — head + subline, tombol pill, konfirmasi lewat FORM (`data-confirm`); aksi destruktif keras minta ketik konfirmasi.
- **Empty state** — ikon bi 40px `#ddd` + teks 14px `#757575`, padding vertikal 48px.

## Skin Modern (kalibrasi Devault/Inspora/Saaspo, 30 Nov 2026)

Layout dan alur tetap WooCommerce; yang diangkat hanya kulit. Diterapkan lewat CSS sentral di `resources/views/admin/layouts/admin.blade.php` — hanya dunia `/office`, frontend tidak tersentuh.

- **Tombol = pill (9999px)** — semua tombol, a-tombol, pagination, dan label pilih-file. Implementasi: CSS sentral meng-override inline `border-radius:8px` di tombol; class `or-btn`, `ord-btn`, `rp-btn`, `lg-export`, `lg-page` di-update langsung di file masing-masing.
- **Kartu = radius 16px** — standar kartu putih (inline `border-radius:16px`, `rounded-2xl`, `ord-card`). Sub-blok di dalam kartu (alert, panel abu, frame upload) tetap 12px — hierarki radius: dalam < luar.
- **Input, tabel, dropdown = tetap 8px** — area padat data butuh kotak tenang; pill khusus elemen aksi. Jangan pill-kan input.
- **Judul halaman h1 = tracking rapat** (`letter-spacing:-0.02em`) via rule sentral `main h1`.
- **Hover kartu = bayangan menguat halus** (`0 4px 14px rgba(38,34,47,.10)`), tanpa translateY — kartu form ikut terangkat itu berisik di admin. Row hover tabel sudah ada sebelumnya.
- **Ikon aksi topbar = bulat penuh.**

## Shell (1 Des 2026)

- **Brand sidebar = mark + wordmark** — kotak putih 28px radius 8px berisi "M" ink + kata MERCATORIA 14,5px/700; saat collapse wordmark menyembunyikan diri (kelas `.nav-text`), mark tetap. Ukuran 22px/800 yang lama terlalu berisik.
- **Logout hanya di topbar** — yang di sidebar bottom dihapus (duplikat); Pengaturan Sistem tetap tersemat di bawah.
- **Breadcrumb topbar jujur** — seksi induk sebenarnya dari `$navItems` ("Produk / Developer"), bukan "Dashboard" hardcode; seksi = judul halaman tidak dibuat duplikat.
- **Font admin cukup Roboto + Roboto Mono** — Fraunces & IBM Plex Mono (milik frontend editorial) tidak lagi dimuat di layout admin.
- **Flash message token sendiri** — sukses border #A8D5B9/bg #E8F5E9/teks #167A3D, error outline merah (#F3C4C4/#FFF5F5/#9E2B25), radius 12px.
- **Scrollbar tipis bertema** (#d5d5dc, radius penuh) di seluruh admin — tabel overflow-x di mobile ikut rapi.
- **Skip link "Langsung ke konten"** ke `#main-content` (a11y keyboard).

## Penyamaan (1 Des 2026)

- **Kontrol form seragam 8px** — semua input/select/textarea/label pilih-file inline-styled memakai radius 8px (sebelumnya campur 6px di tabel edit-inline). Frame upload & chip kode tetap radius kecil.
- **Tombol bahaya = outline merah** (`border #F3C4C4`, teks `#9E2B25`) di semua halaman. Merah **solid** hanya boleh di langkah konfirmasi modal (`x-admin.confirm-modal`) — merah yang keras milik momen konfirmasi, bukan tiap baris tabel.
- **Pagination = `.admin-pager`** — view khusus `vendor/pagination/admin-pager` dipakai semua index admin lewat `$paginator->links('pagination::admin-pager')`; menimpa rule lama yang menimpa styling `links()` default (sistem itu pensiun 13 Des karena 99 halaman produk menjadikannya deretan pil identik merentang selebar layar). Teks Indonesia tetap lewat `lang/id.json` (Showing/to/of/results).
- View pagination vendor dipublish ke `resources/views/vendor/pagination` + `@source` eksplisit di `app.css` — Tailwind v4 tidak memindai `vendor/` (gitignored), tanpa ini class view pagination tidak pernah digenerate dan halaman admin dengan `links()` tampil rusak.

## Redesign Pagination (13 Des 2026)

- **Satu baris, dua ujung** — ringkasan hitungan kiri (mono 12px `#757575`, angka `600` ink), kontrol di kanan; `flex-wrap` agar layar sempit melipat ke baris kedua tanpa overflow.
- **Kontrol berjendela tersegmentasi** — `‹ 1 2 3 4 … 98 99 ›`: window ±3 halaman + ujung. Ellipsis **tanpa bingkai** (mono 12.5px `#b3b3b3`) — penanda lompatan, bukan tombol; jangan pernah dibingkai jadi pil.
- **Pil 32px** (bukan 36px) — di baris data yang padat kontrol halaman itu alat, bukan dekorasi. Chevron panah = SVG 14px stroke 1.5 (bukan unicode).
- **State**: halaman aktif = pil ink `#26222f` putih `600`; prev/next di ujung mati = `#ccc` border `#eee` + `aria-disabled`; hover = `#F9FAFB` border `#757575`; fokus keyboard = cincin `rgba(38,34,47,0.18)` via `:focus-visible`.

## Audit Seragam (3 Des 2026)

Lima ronde audit menyeluruh semua halaman `/office` (tercatat kronologis di `doc/CHANGELOG.md`). Token yang dipatenkan hasil audit:

- **Header halaman = h1 20px/700** `letter-spacing:-0.02em` + subtitle 13px `#757575` **berakhir titik**; jarak header ke konten 24px.
- **Head kartu = h2 16px/700** + subline 12px; chip jumlah di kanan.
- **Label form = 12px/500 `#757575`**; section-label dalam kartu 13px/600 `#757575`.
- **th tabel = 11px/600 `#555`** uppercase + `letter-spacing:0.08em`.
- **Badge status = ber-titik** (dot 6px `currentColor`) — Requested/Pending amber `#FEF3C7/#92400E`, hijau `#E8F5E9/#167A3D`, biru in-progress `#E8F5FA/#0C6FA6`, danger `#FFF5F5/#9E2B25`.
- **Empty state = ikon bi 40px `#ddd`** + teks 14px `#757575`.
- **Ritme jarak antar-blok = 24px** (bukan 32/40); wrapper `p-4 sm:p-6 lg:p-8` (body layout sudah `#F8F9FA`).
- **Judul dialog/modal = 15–16px/700**, tombolnya pill; konfirmasi selalu di FORM (`data-confirm`, bukan di button).
- **Halaman pesanan = list + modal detail** — tabel baris per pembayaran/refund, klik baris buka dialog berisi detail (pol modal per-item ala dialog voucher).
- **Hapus massal = tombol danger di toolbar tabel** + dialog ketik-konfirmasi ("HAPUS"), BE JSON `{deleted, skipped[]}`.
- Yang TIDAK diubah: sub-blok abu `.dv-sub` (border ikut bg — konvensi), mock invoice/packing (dunia comp sendiri), nilai stat 24px di Laporan/Dashboard.

## Dokumen Gudang (Packing List & Label Pengiriman)

Dua PDF Dompdf (A4/A5) satu dunia desain comp Official Receipt — **bukan** dunia UI admin: kertas putih radius 16 di body `#F9FAFB`, bar 3 sel (aksen → `#635EE2` → `#67CCF7`), brand kiri (logo `doc_logo_size` / fallback 26px letterspace + tagline), judul uppercase warna aksen, metadata kanan (No. Order mono, Tanggal, Platform hijau `#047857`), footer kontak (● mercatoria.id ✉ `doc_email_cs`).

- **Packing List** = checklist isi paket; **tanpa alamat pembeli** (keputusan pemilik).
- **Label Pengiriman** = alamat Dikirim Kepada adalah intinya; tanpa daftar item (merujuk ke Packing List). A5.

**Titik masuk di UI**: dokumen ini tidak tampil sebagai halaman — semuanya **unduhan PDF** dari tombol ghost di header **Detail Pesanan** (`/office/orders/{no_order}`): `Invoice PDF · Packing List · Label Pengiriman` (barisan `ord-btn ord-btn-secondary`, target invoice `_blank`, dua lainnya direct-download via Dompdf). Tiap unduhan dicatat ke AdminLog (`download_shipping_label`, dll) + event GA4. Saat menambah dokumen gudang baru, ikuti pola ini: route `office.orders.<nama-dok>`, tombol di barisan itu, render blade PDF dengan token dunia di atas.

## Do's and Don'ts

- Sans penuh di admin; mono hanya untuk angka/kode.
- Row hover di semua tabel data.
- Accent satu per tampilan; status hijau/merah/kuning fungsional.
- Jangan serif Fraunces di admin, jangan gradient biru-ungu, jangan shadow tebal, jangan glassmorphism.

## Catatan Terbaru (v4.20)
- Panjang SKU induk & varian dinaikkan dari 64 → 100 karakter
- Validasi attribute name/value diupdate max 50 karakter
- Required fields ditambahkan ke form-produk, cart-abandonments, preorder, stores
- Footer popular products dinaikkan dari 5 → 9 item
