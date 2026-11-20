---
name: Mercatoria Admin
description: Design system panel admin /office — dashboard operasional owner toko
mode: Operate
scope: Hanya panel /office. Design system permukaan pembeli ada di DESIGN.md.
colors:
  sidebar: "#1E1E2D"
  sidebarText: "#E7E7EF"
  contentBg: "#F8F9FA"
  card: "#FFFFFF"
  ink: "#141B22"
  muted: "#6B7280"
  rule: "#D8D2C4"
  accent: "#4F46E5"
  success: "#16A34A"
  danger: "#E53935"
  warning: "#F59E0B"
  info: "#2563EB"
typography:
  body:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 400
  heading:
    fontFamily: "Schibsted Grotesk, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 700
  mono:
    fontFamily: "IBM Plex Mono, ui-monospace, monospace"
    fontWeight: 400
rounded:
  card: "12px"
  control: "8px"
  pill: "9999px"
elevation:
  card: "0 1px 2px rgba(16,24,40,0.04), 0 1px 3px rgba(16,24,40,0.06)"
---

## Overview

Admin `/office` adalah surface **Operate** — pemakainya satu orang (owner toko) yang menyelesaikan tugas operasional: verifikasi bayar, kelola order, kelola produk, atur sistem. Bedanya dari frontend (editorial paper serif): admin memakai **sans penuh**, latar putih bersih di atas abu terang, kartu rounded dengan shadow tipis, dan sidebar gelap charcoal. Brand hidup lewat detail presisi — angka mono, badge status, accent tajam — bukan dekorasi.

## Typography

- **Semua teks admin pakai Schibsted Grotesk** (sans). Tidak ada serif Fraunces di admin — itu milik frontend editorial.
- **Heading** — Schibsted Grotesk 700, ukuran turun (h1 20px, bukan 28px) untuk data density.
- **Mono (IBM Plex Mono)** — hanya untuk angka, kode, nomor order, SKU, tanggal, harga, pagination.

## Colors

| Token | Hex | Peran |
|---|---|---|
| `sidebar` | `#1E1E2D` | Latar sidebar gelap |
| `contentBg` | `#F8F9FA` | Latar konten |
| `card` | `#FFFFFF` | Kartu & tabel |
| `ink` | `#141B22` | Teks utama |
| `muted` | `#6B7280` | Teks sekunder |
| `rule` | `#D8D2C4` | Border & garis |
| `accent` | `#4F46E5` | Active nav, fokus input, `accent-color` checkbox/radio |
| `success` | `#16A34A` | Status sukses / trend naik |
| `danger` | `#E53935` | Status bahaya / trend turun |
| `warning` | `#F59E0B` | Status peringatan |

Accent `#4F46E5` dipakai **satu tempat** per tampilan: item nav aktif (latar penuh), fokus input, dan `accent-color` checkbox/radio. Tombol CTA utama memakai `bg-ink`, bukan warna aksen. Status (hijau/merah/kuning) adalah bahasa warna kedua yang fungsional.

Sebelumnya dokumen ini menulis aksen `#FFB300`. Amber tidak pernah dipakai di kode (nol kemunculan di `resources/`), jadi pada 20 November 2026 token diselaraskan ke indigo yang benar-benar dipakai `resources/views/admin/layouts/admin.blade.php`. Rujukan acuan: `DESIGN.md` di root repo.

## Layout

- Sidebar 256px kiri (collapse 68px), topbar 60px, konten `p-4 lg:p-6`.
- Sidebar section grouping: Dashboard, Log Sistem, Produk, Toko, Transaksi, Promosi, Pengguna, Konten, Pengaturan.
- Mobile: sidebar jadi drawer (overlay + hamburger).
- Konten maksimal 1300px; tabel `overflow-x-auto` di mobile.

## Components

- **Stat card** — `rounded-xl bg-white p-4 shadow-sm`, angka besar (24px semibold) + label mono uppercase + trend indicator (ikon caret + persentase, hijau naik / merah turun).
- **Table** — header mono uppercase 10px `text-ink/55`, baris `border-b border-rule/50`, **row hover `bg-paper/40`**, badge status, aksi kanan (link underline atau tombol kecil).
- **Form** — label mono uppercase 10px, input `rounded-lg border-rule px-3 py-2 text-sm`, focus `border-ink ring-accent/45`.
- **Badge** — pill `rounded-full px-2.5 py-0.5 text-[10px] font-semibold`, warna sesuai status.
- **Toolbar** — filter + search + aksi bulk + reset, satu baris `flex flex-wrap items-end gap-2`.

## Do's and Don'ts

- Sans penuh di admin; mono hanya untuk angka/kode.
- Row hover di semua tabel data.
- Accent satu per tampilan; status hijau/merah/kuning fungsional.
- Jangan serif Fraunces di admin, jangan gradient biru-ungu, jangan shadow tebal, jangan glassmorphism.
