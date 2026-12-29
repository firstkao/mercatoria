{{--
    Gaya navigasi ponsel (<1024px): bilah atas, laci menu, sheet akun, tab bar.
    Dikumpulkan di satu partial supaya aturan yang saling mengunci (offset tab
    bar vs bottom sheet vs tombol mengapung) tinggal di satu tempat.

    Prinsip yang dipakai:
    · Sasaran sentuh >=44px — bukan 40px, karena ibu jari tidak seakurat kursor.
    · Semua aksi utama di bagian bawah layar (jangkauan ibu jari), bukan di atas.
    · safe-area iPhone dihormati lewat env(safe-area-inset-*); viewport memakai
      viewport-fit=cover supaya env() benar-benar berisi.
    · Token warna tetap milik DESIGN.md (tinta #26222f, rule #dddddd, danger
      #9e2b25, link #0c6fa6) — tidak ada warna baru.
--}}
<style>
    :root { --mnav-h: 56px; --mtb-h: 62px; }

    /* ═══ Bilah atas ═══ */
    .mnav-bar {
        display: none;
        align-items: center;
        gap: 4px;
        min-height: calc(var(--mnav-h) + env(safe-area-inset-top, 0px));
        padding: env(safe-area-inset-top, 0px) 8px 0;
    }
    /* Logo tampil 32px, tapi kotak sentuhnya 44px: ia tautan ke beranda dan
       berdempet dengan tombol menu, jadi tanpa tinggi penuh ibu jari sering
       mendarat di celah mati. Tinggi bilah (56px) sudah lebih dari cukup. */
    .mnav-logo { flex: 1; display: flex; align-items: center; justify-content: center; min-height: 44px; }
    .mnav-logo img { height: 32px; width: auto; }
    .mnav-bar__end { display: flex; align-items: center; gap: 2px; }

    .mnav-hit {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 44px;
        height: 44px;
        border: 0;
        background: none;
        color: #26222f;
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
    }
    .mnav-hit.is-on { color: #26222f; font-weight: 700; }
    .mnav-hit.is-on::after { content: ''; position: absolute; bottom: 6px; left: 50%; transform: translateX(-50%); width: 16px; height: 2px; background: #26222f; border-radius: 2px; }
    .mnav-hit--quiet { color: #757575; }
    .mnav-login {
        display: inline-flex;
        align-items: center;
        height: 44px;
        padding: 0 14px;
        margin-right: 4px;
        border: 1px solid #26222f;
        border-radius: 8px;
        font: 600 13px/1 'Roboto', system-ui, sans-serif;
        color: #26222f;
        text-decoration: none;
    }
    .mnav-dot {
        position: absolute;
        top: 6px;
        right: 5px;
        min-width: 15px;
        height: 15px;
        padding: 0 4px;
        border-radius: 9999px;
        background: #9e2b25;
        color: #fff;
        font: 600 9px/15px 'Roboto', system-ui, sans-serif;
        text-align: center;
    }
    .mnav-dot[hidden] { display: none; }

    /* ═══ Sticky header mobile ═══ */
    @media (max-width: 1023px) {
        .mnav-header {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #fff;
        }
    }

    /* ═══ Tab bar bawah ═══ */
    .mtb {
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 60;
        display: none;
        align-items: stretch;
        height: calc(var(--mtb-h) + env(safe-area-inset-bottom, 0px));
        padding: 0 2px env(safe-area-inset-bottom, 0px);
        background: #fff;
        border-top: 1px solid #dddddd;
    }
    .mtb-item {
        position: relative;
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        min-height: 44px;
        border: 0;
        background: none;
        padding: 0;
        font-family: inherit;
        color: #757575;
        text-decoration: none;
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
        transition: color .15s ease;
    }
    .mtb-ico { position: relative; display: flex; transition: transform .12s ease; }
    .mtb-label { font: 500 10.5px/1 'Roboto', system-ui, sans-serif; letter-spacing: .01em; }
    .mtb-item.is-on { color: #26222f; }
    .mtb-item.is-on .mtb-label { font-weight: 700; }
    .mtb-item.is-on::before {
        content: '';
        position: absolute;
        top: 0;
        left: 50%;
        width: 22px;
        height: 2px;
        margin-left: -11px;
        background: #26222f;
        border-radius: 0 0 2px 2px;
    }
    .mtb-item:active .mtb-ico { transform: scale(.92); }
    .mtb-badge {
        position: absolute;
        top: -5px;
        right: -8px;
        min-width: 16px;
        height: 16px;
        padding: 0 4px;
        border-radius: 9999px;
        background: #9e2b25;
        color: #fff;
        font: 700 9px/16px 'Roboto', system-ui, sans-serif;
        text-align: center;
    }
    .mtb-badge--dot {
        top: 1px;
        right: -1px;
        min-width: 7px;
        width: 7px;
        height: 7px;
        padding: 0;
        border: 1.5px solid #fff;
    }

    /* ═══ Laci menu & sheet akun ═══ */
    .mnav-scrim {
        position: fixed;
        inset: 0;
        z-index: 70;
        background: rgba(38, 34, 47, .42);
        opacity: 0;
        transition: opacity .18s ease;
    }
    .mnav-sheet {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        z-index: 71;
        width: min(85vw, 340px);
        height: 100%;
        display: flex;
        flex-direction: column;
        background: #fff;
        border-radius: 0 16px 16px 0;
        box-shadow: 8px 0 30px rgba(38, 34, 47, .16);
        transform: translateX(-100%);
        transition: transform .22s cubic-bezier(.2, .8, .2, 1);
        overscroll-behavior: contain;
    }
    .mnav-open .mnav-scrim { opacity: 1; }
    .mnav-open .mnav-sheet { transform: translateX(0); }
    .mnav-sheet::before {
        content: '';
        width: 36px;
        height: 4px;
        margin: 8px auto 0;
        border-radius: 9999px;
        background: #dddddd;
        flex: none;
    }
    .mnav-sheet__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 8px 8px 8px 18px;
        border-bottom: 1px solid #eeeeee;
        flex: none;
    }
    .mnav-sheet__title { margin: 0; font: 700 15px/1.3 'Roboto', system-ui, sans-serif; color: #26222f; }
    .mnav-account-mail { margin: 2px 0 0; font: 400 12px/1.3 'Roboto', system-ui, sans-serif; color: #757575; word-break: break-all; }
    .mnav-sheet__body {
        padding: 4px 0 calc(20px + env(safe-area-inset-bottom, 0px));
        overflow-y: auto;
        -webkit-overflow-scrolling: touch;
        flex: 1 1 auto;
        min-height: 0;
    }
    .mnav-group { padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
    .mnav-group:last-child { border-bottom: 0; }
    .mnav-group--end { margin-top: 4px; }
    .mnav-eyebrow {
        margin: 0 0 6px;
        padding: 0 18px;
        font: 500 10.5px/1.4 'IBM Plex Mono', ui-monospace, monospace;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #6b6779;
    }
    .mnav-row {
        position: relative;
        display: flex;
        align-items: center;
        gap: 10px;
        min-height: 44px;
        padding: 10px 18px;
        width: 100%;
        border: 0;
        background: none;
        font: 400 14.5px/1.4 'Roboto', system-ui, sans-serif;
        font-family: inherit;
        color: #26222f;
        text-align: left;
        text-decoration: none;
        cursor: pointer;
        -webkit-tap-highlight-color: transparent;
    }
    .mnav-row--icon:hover, .mnav-row--icon:active { background: #f7f7f7; }
    .mnav-row.is-on { font-weight: 600; color: #0c6fa6; }
    .mnav-row.is-on::before {
        content: '';
        position: absolute;
        left: 0;
        width: 2px;
        height: 20px;
        background: #0c6fa6;
    }
    .mnav-row__hint, .mnav-row__count {
        margin-left: auto;
        font: 400 12px/1 'Roboto', system-ui, sans-serif;
        color: #757575;
    }
    .mnav-row__count {
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        border-radius: 9999px;
        background: #f2f2f2;
        color: #26222f;
        font-weight: 600;
        text-align: center;
        line-height: 20px;
    }
    .mnav-row--danger { color: #9e2b25; }
    .mnav-signout { margin: 0; }
    .mnav-empty { margin: 0; padding: 6px 18px; font-size: 13px; color: #6b6779; }
    .mnav-note {
        margin: 0 18px 12px;
        font: 400 13px/1.55 'Roboto', system-ui, sans-serif;
        color: #26222f;
    }
    .mnav-auth { display: flex; gap: 8px; padding: 0 18px; }
    .mnav-auth__btn {
        flex: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 44px;
        border: 1px solid #dddddd;
        border-radius: 8px;
        font: 600 14px/1 'Roboto', system-ui, sans-serif;
        color: #26222f;
        text-decoration: none;
    }
    .mnav-auth__btn.is-primary { background: #26222f; border-color: #26222f; color: #fff; }
    .mnav-search {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 10px 18px 4px;
        padding: 0 6px 0 12px;
        height: 44px;
        border: 1px solid #dddddd;
        border-radius: 8px;
        color: #757575;
    }
    .mnav-search input {
        flex: 1;
        min-width: 0;
        height: 100%;
        border: 0;
        background: none;
        font: 400 15px/1 'Roboto', system-ui, sans-serif;
        color: #26222f;
        outline: none;
    }
    .mnav-search button {
        height: 34px;
        padding: 0 14px;
        border: 0;
        border-radius: 6px;
        background: #26222f;
        color: #fff;
        font: 600 13px/1 'Roboto', system-ui, sans-serif;
        cursor: pointer;
    }

    /* ═══ Titik pindah ═══ */
    @media (max-width: 1023px) {
        .mnav-bar { display: flex; }
        .mtb { display: flex; }
        .has-mnav { padding-bottom: calc(var(--mtb-h) + env(safe-area-inset-bottom, 0px)); }
        /* Tombol mengapung naik supaya tidak menutup tab terakhir. */
        .has-mnav .floatstack { bottom: calc(var(--mtb-h) + env(safe-area-inset-bottom, 0px) + 16px); }
        /* Laci harus sisa ruang di atas tab bar, bukan menutupinya. */
        .mnav-sheet { padding-bottom: calc(var(--mtb-h) + env(safe-area-inset-bottom, 0px)); }
        .mnav-sheet--account { padding-bottom: 0; }
        /* Fokus keyboard tetap terlihat di semua kontrol sentuh ini. */
        .mtb-item:focus-visible,
        .mnav-hit:focus-visible,
        .mnav-row:focus-visible,
        .mnav-auth__btn:focus-visible,
        .mnav-login:focus-visible {
            outline: 2px solid #0c6fa6;
            outline-offset: -2px;
        }
    }
    @media (min-width: 1024px) {
        .mnav-bar, .mtb, .mnav-scrim, .mnav-sheet { display: none !important; }
    }
    /* Sheet tidak boleh menganimasikan transform saat pengguna minta gerak minim. */
    @media (prefers-reduced-motion: reduce) {
        .mnav-sheet { transition: none; }
        .mnav-scrim { transition: none; }
        .mtb-ico { transition: none; }
    }
    /* Kunci gulir halaman saat sheet terbuka. */
    body.mnav-lock { overflow: hidden; }
</style>
