---
name: Mercatoria
description: Merchandise IP Tiongkok untuk kolektor Indonesia — showroom abu dingin di depan, meja kerja padat di belakang
colors:
  paper: "#f7f7f7"
  ink: "#26222f"
  rule: "#dddddd"
  accent-sky: "#4fc3f7"
  link: "#0c6fa6"
  danger: "#9e2b25"
  hover-ink: "#3f3a4a"
  success-frontend: "#167a3d"
  success: "#16a34a"
  warning: "#f59e0b"
  surface: "#ffffff"
  footer-bg: "#1e1e2d"
  footer-muted: "#b0b3c5"
  admin-bg: "#f8f9fa"
  admin-sidebar: "#1e1e2d"
typography:
  display:
    fontFamily: "Roboto, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 700
    letterSpacing: "-0.01em"
  heading:
    fontFamily: "Roboto, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 700
    fontSize: "20px"
  page-title:
    fontFamily: "Roboto, ui-sans-serif, system-ui, sans-serif"
    fontWeight: 700
    fontSize: "24px"
  label:
    fontFamily: "IBM Plex Mono, ui-monospace, monospace"
    fontWeight: 500
    fontSize: "11px"
    letterSpacing: "0.04em"
  body:
    fontFamily: "Roboto, ui-sans-serif, system-ui, sans-serif"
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
  2xl: "16px"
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
  button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.surface}"
    rounded: "{rounded.md}"
    height: "40px"
  button-ghost:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    height: "40px"
  badge:
    backgroundColor: "#fbfbfb"
    textColor: "#555555"
    rounded: "{rounded.none}"
    padding: "3px 10px"
  badge-ok:
    backgroundColor: "{colors.success-frontend}"
    textColor: "{colors.surface}"
    rounded: "{rounded.none}"
    padding: "3px 10px"
  pagination-item:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    size: "41px"
  account-card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.none}"
    padding: "47px 58px 80px"
  admin-card:
    backgroundColor: "{colors.surface}"
    textColor: "{colors.ink}"
    rounded: "{rounded.2xl}"
    padding: "16px"
  admin-button-primary:
    backgroundColor: "{colors.ink}"
    textColor: "{colors.surface}"
    rounded: "{rounded.md}"
---

# Mercatoria

<!-- impeccable:design-map -->
Name: Mercatoria
Colors: primary: ink #26222f; secondary: link #0c6fa6; neutral: paper #f7f7f7; secondary: danger #9e2b25; secondary: success-frontend #167a3d; secondary: accent-sky #4fc3f7; neutral: rule #dddddd (+2 more in the sidecar)
Fonts: Roboto (display, heading, page-title, body); IBM Plex Mono (label, mono)
Spacing: xs 4px, sm 8px, md 16px, lg 24px, xl 32px
Radius: none 0px, sm 4px, md 8px, xl 12px, 2xl 16px, pill 9999px
Map: resources/css/app.css
Map: resources/views/frontend/partials/_account-style.blade.php
Map: resources/views/frontend/checkout/show.blade.php
Map: resources/views/frontend/order/invoice.blade.php
Map: resources/views/frontend/partials/_footer.blade.php
Map: resources/views/admin/layouts/admin.blade.php
Map: DESIGN-ADMIN.md
Map: resources/views/layouts/app.blade.php
Full: .impeccable/design-full.md (read a section when you need its detail)

## Catatan Terbaru (v4.20)
- Panjang SKU induk & varian dinaikkan dari 64 → 100 karakter (support SKU Mandarin panjang + slug atribut)
- Validasi attribute name/value diupdate max 50 karakter
- Required fields ditambahkan ke form-produk, cart-abandonments, preorder, stores, dan form admin lainnya
- Panjang footer popular products dinaikkan dari 5 → 9 item
