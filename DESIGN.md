---
name: Mercatoria
description: Merchandise IP Tiongkok untuk kolektor Indonesia — kertas editorial di depan, meja kerja padat di belakang
colors:
  paper: "#f2efe8"
  ink: "#141b22"
  rule: "#d8d2c4"
  accent-sky: "#4fc3f7"
  link: "#0c6fa6"
  danger: "#9e2b25"
  surface: "#ffffff"
  admin-sidebar: "#1e1e2d"
  admin-bg: "#f8f9fa"
  admin-accent: "#4f46e5"
  success: "#16a34a"
  warning: "#f59e0b"
typography:
  display:
    fontFamily: "Fraunces, ui-serif, Georgia, serif"
    fontWeight: 700
    letterSpacing: "-0.01em"
  heading:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 700
    fontSize: "20px"
    letterSpacing: "-0.01em"
  page-title:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 600
    fontSize: "24px"
    letterSpacing: "-0.01em"
  label:
    fontFamily: "IBM Plex Mono, ui-monospace, monospace"
    fontWeight: 400
    fontSize: "10px"
    letterSpacing: "0.14em"
  body:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 400
    fontSize: "14px"
    lineHeight: 1.6
  mono:
    fontFamily: "IBM Plex Mono, ui-monospace, monospace"
    fontWeight: 400
    fontSize: "12px"
rounded:
  none: "0px"
  sm: "4px"
  md: "8px"
  xl: "12px"
  pill: "9999px"
spacing:
  xs: "4px"
  sm: "8px"
  md: "16px"
  lg: "24px"
  xl: "32px"
components:
  product-card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
  badge:
    rounded: "{rounded.sm}"
    padding: "2px 6px"
  pagination-item:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    size: "36px"
  admin-card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.xl}"
    padding: "16px"
  admin-button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.surface}"
    rounded: "{rounded.md}"
  admin-sidebar-active:
    backgroundColor: "{colors.admin-accent}"
    textColor: "{colors.surface}"
---

# Mercatoria

## Overview

Produk ini punya **dua permukaan yang sengaja tidak serupa**, dan itu bukan inkonsistensi:

**Permukaan pembeli** terasa seperti katalog cetak yang diambil dari rak: kertas gading dengan tekstur noise halus, judul serif Fraunces, kartu produk bersudut tegas tanpa radius, garis tipis sebagai pembatas, dan aksen biru langit yang hanya muncul sebagai tanda interaksi. Ruang kosong dipakai untuk memberi barang ruang bernapas. Kesannya editorial, bukan toko diskon.

**Permukaan admin (`/office`)** adalah meja kerja satu orang: sans penuh, latar abu terang di atas putih, kartu beradius 12px dengan bayangan tipis, sidebar charcoal gelap, dan angka selalu mono. Kesannya padat dan cepat — kebalikan dari kesan katalog di depan.

Aturan pengikatnya: **huruf serif tidak pernah masuk admin, dan angka tidak pernah ditulis dengan sans di admin.** Yang menyatukan kedua permukaan adalah trio font yang sama, palet netral yang sama, dan disiplin aksen: satu warna penekan per tampilan.

## Colors

Palet depan seluruhnya berasal dari `resources/css/app.css` (`@theme` Tailwind 4), jadi ubah di sana, bukan di view.

- **`paper` #f2efe8** — latar seluruh halaman pembeli. Body juga memasang tekstur SVG `fractalNoise` 5% dengan `background-attachment: fixed`. Tekstur itu bagian dari identitas; jangan diganti gradient.
- **`ink` #141b22** — tinta utama, judul, garis hover kartu, dan latar tombol utama admin.
- **`rule` #d8d2c4** — semua garis, border, dan pemisah. Satu-satunya warna garis di permukaan depan.
- **`accent-sky` #4fc3f7** — aksen interaksi. Dipakai hemat: seleksi teks (35% alpha), penanda aktif. Bukan warna tombol massal.
- **`link` #0c6fa6** — tautan teks. Lebih gelap dari aksen supaya terbaca di atas kertas.
- **`danger` #9e2b25** — peringatan dan status gagal di permukaan depan. Bukan merah menyala.
- **`surface` #ffffff** — latar kartu produk, panel, dan seluruh isi admin.
- **`admin-sidebar` #1e1e2d** — charcoal sidebar admin.
- **`admin-bg` #f8f9fa** — latar konten admin.
- **`admin-accent` #4f46e5** — indigo untuk fokus input, `accent-color` checkbox/radio, dan latar item nav yang aktif.
- **`success` #16a34a**, **`warning` #f59e0b** — badge status di admin.

**Warna status adalah bahasa kedua, bukan dekorasi.** Hijau/merah/kuning/indigo hanya boleh muncul sebagai makna status atau aksen interaksi, tidak pernah sebagai hiasan bagian.

**Catatan konflik yang belum diselesaikan:** `DESIGN-ADMIN.md` menetapkan aksen admin `#FFB300` (amber), tetapi amber tidak muncul sama sekali di kode; yang dipakai adalah indigo `#4f46e5` di `resources/views/admin/layouts/admin.blade.php`. Dokumen itu juga mencantumkan `#4FC3F7` sebagai aksen panel admin, padahal itu aksen permukaan pembeli. Anggap kode sebagai kebenaran sampai pemilik memutuskan; jangan menambahkan amber tanpa keputusan.

## Typography

Tiga font, satu tugas masing-masing, dimuat dari Google Fonts di kedua layout:

- **Fraunces** (`--font-display`, 600–700) — hanya judul di permukaan pembeli. Memberi kesan katalog cetak. Tidak dipakai di admin.
- **Schibsted Grotesk** (`--font-sans`, 400–700) — seluruh teks isi dan seluruh permukaan admin. Di admin, heading 700 dengan ukuran turun (h1 20px, bukan 28px) supaya kepadatan data naik.
- **IBM Plex Mono** (`--font-mono`, 400–600) — hanya untuk angka dan kode: harga, nomor order, SKU, tanggal, pagination, label kolom tabel admin. Jangan pakai mono untuk kalimat.

Skala yang dipakai: label mikro 10px mono untuk badge dan header tabel, isi 14px, judul kartu 20px, judul halaman 24px. Jangan membuat lebih dari tiga ukuran dalam satu kartu.

## Layout

- **Kontainer** `max-w-[1300px]`, padding horizontal `px-4`. Navbar, main, dan footer memakai batas yang sama; kalau salah satu menyimpang, halaman akan terlihat melar ke tepi.
- **Navbar depan** tinggi minimum 72px di desktop, 64px di mobile, dengan grid 3 kolom di `lg`.
- **Main** `py-8`.
- **Grid katalog** mengikuti lebar: desktop 6 kolom, tablet 4, mobile 2; pagination 30 item per halaman.
- **Admin**: sidebar 256px (collapse 68px), topbar 64px, konten `p-4 lg:p-8`, lebar konten maksimal 1300px. Tabel lebar memakai `overflow-x-auto`, bukan memaksa kolom mengecil.
- **Densitas berbeda menurut permukaan**: depan boleh lega, admin harus padat. Jangan menyeragamkan keduanya.

## Elevation & Depth

Permukaan depan hampir datar: kartu putih di atas kertas gading, dipisahkan garis 1px `#e1e1e1`, dan hover mengubah garis menjadi `ink` — bukan menambah bayangan. Ini disengaja; bayangan di katalog akan merusak kesan cetak.

Bayangan hanya milik admin, dan hanya sebagai penanda elevasi: kartu `0 1px 2px rgba(16,24,40,.04)` + `0 1px 3px rgba(16,24,40,.06)`, dropdown `shadow-lg`. Glassmorphism, glow, dan gradient tidak dipakai di mana pun.

## Shapes

- **Kartu produk: radius 0.** Sudut tegas adalah bagian identitas editorial. Jangan membulatkannya.
- **Badge** radius 4px, teks 10px semibold, padding 2px 6px.
- **Kontrol admin dan pagination** radius 8px; kartu admin 12px; pill 9999px hanya untuk chip status.
- **Garis** selalu 1px. Tidak ada border tebal kecuali indikator aktif sidebar (3px di kiri).

## Components

- **Kartu produk** — putih, border 1px `#e1e1e1`, radius 0, gambar di atas, harga dan judul di bawah, hover border `#000`. Ada di `resources/views/components/product-card.blade.php`.
- **Badge** — `resources/views/components/user-badge.blade.php` (peran/state/tier) dan `order-status-badge.blade.php` (status order). Warna dari sumber tunggal `config/order_statuses`.
- **Pagination** — mono 12px, kotak 36px, radius 8px, border `rule`, hover border `ink`. Gaya diatur global di `app.css`.
- **Kartu admin** — putih, radius 12px, bayangan tipis, padding 16px, judul 20px/700. Grid kartu yang rapat, bukan hero.
- **Input admin** — border `rule`, radius 8px, padding `px-3 py-2`; fokus border indigo + ring `rgba(79,70,229,.15)`. Checkbox/radio memakai `accent-color` indigo.
- **Item nav aktif** — latar indigo penuh, teks putih.
- **Tombol depan** — belum ada komponen bersama; setiap view menulis kelasnya sendiri. Saat mengerjakan UI depan, tiru tombol di view yang sama, jangan menciptakan gaya baru. Menjadikannya komponen bersama adalah pekerjaan yang belum dilakukan.
- **Timeline order** — `order-timeline-row.blade.php`, titik status + label + waktu, terbaru di bawah.

## Do's and Don'ts

**Lakukan**

- Ubah warna, radius, dan font di `resources/css/app.css` atau di layout, bukan tersebar di view.
- Pakai `rule` untuk semua garis dan `ink` untuk semua teks utama di permukaan depan.
- Pakai mono untuk setiap angka yang bisa dibaca ulang manusia: harga, nomor order, tanggal, jumlah.
- Pertahankan kontras tinggi `ink` di atas `paper`; jangan menurunkan opasitas teks isi di bawah ~70%.
- Di admin, rapatkan dan urutkan; di depan, beri ruang.
- Ikuti pola yang sudah ada di view sekitar sebelum mengarang yang baru.

**Jangan**

- Jangan memakai Fraunces atau serif apa pun di `/office`.
- Jangan membulatkan kartu produk, dan jangan menambah bayangan di permukaan depan.
- Jangan memakai amber `#FFB300` (warisan dokumen) atau gradient biru-ungu sebagai aksen.
- Jangan memakai glow, glassmorphism, atau bayangan tebal di mana pun.
- Jangan mencampur aksen: `accent-sky` milik pembeli, `admin-accent` milik admin. Jangan menukarnya.
- Jangan menampilkan testimoni, angka bisnis, atau logo yang tidak ada di repo.
