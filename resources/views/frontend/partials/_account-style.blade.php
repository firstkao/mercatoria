{{-- Style bersama area akun (dashboard, koin, voucher, undang teman, notifikasi,
     edit profil, lengkapi profil, pesanan saya). Redesign "Bento Kerja" (lock
     2026-12, surface brief .impeccable/surfaces/): ground #f7f7f7 + petak putih
     radius 0 ber-garis 1px, hierarki petak Tagihan > Koin > Tier > Pesanan.
     Kontrak kelas ac-* dipertahankan — halaman lain menyesuaikan otomatis. --}}
@include('frontend.partials._auth-style')

<style>
    /* ── Wadah: transparan di atas ground, petak yang berwarna ── */
    .ac-box { width: 100%; margin: 4px 0 56px; font-family: 'Roboto', system-ui, sans-serif; color: #26222f; }
    .ac-box, .ac-box *, .ac-box *::before, .ac-box *::after { box-sizing: border-box; }
    .ac-box.is-narrow { max-width: 640px; margin-left: auto; margin-right: auto; }
    .ac-box a { text-decoration: none; color: inherit; }

    /* ── Kepala halaman ── */
    .ac-head { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 16px; margin: 18px 0 4px; }
    .ac-title { margin: 0; font-size: 28px; line-height: 34px; font-weight: 700; letter-spacing: -.01em; color: #26222f; }
    .ac-lead { margin: 6px 0 0; font-size: 15px; line-height: 22px; color: #555; }
    .ac-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 12px; font-size: 13px; line-height: 20px; color: #555; }

    /* ── Strip ukur (ledger): 4 sel dipisah garis, tanpa kartu ── */
    .ac-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-top: 14px; border-top: 1px solid #ddd; border-bottom: 1px solid #ddd; }
    .ac-stats.is-1 { grid-template-columns: minmax(0, 1fr); }
    .ac-stats.is-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ac-stats.is-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .ac-stat { padding: 16px 22px 18px; border-right: 1px solid #ebebeb; }
    .ac-stat:first-child { padding-left: 2px; }
    .ac-stat:last-child { border-right: 0; }
    .ac-stat-l { margin: 0; font-size: 10px; line-height: 14px; font-weight: 500; letter-spacing: .14em; text-transform: uppercase; color: #757575; }
    .ac-stat-v { margin: 6px 0 0; font-size: 24px; line-height: 30px; font-weight: 700; letter-spacing: -.01em; color: #26222f; font-variant-numeric: tabular-nums; }
    .ac-stat-v.is-xl { font-size: 40px; line-height: 48px; }
    .ac-stat-v.is-sm { font-size: 17px; line-height: 26px; }
    .ac-stat-d { margin: 4px 0 0; font-size: 12px; line-height: 18px; color: #555; }

    /* ── Bento: petak kerja di dashboard ── */
    .ac-bento { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin-top: 14px; }
    .ac-tile { background: #fff; border: 1px solid #ddd; padding: 18px 22px 22px; display: flex; flex-direction: column; gap: 12px; min-width: 0; }
    .ac-tile.is-w2 { grid-column: span 2; }
    .ac-tile.is-w3 { grid-column: 1 / -1; }
    .ac-tile-h { display: flex; align-items: baseline; justify-content: space-between; gap: 12px; margin: 0 0 2px; }
    .ac-tile-h h2, .ac-tile-h .ac-tile-t { margin: 0; font-size: 12px; line-height: 18px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #26222f; }
    .ac-tile-h h2 em, .ac-tile-h .ac-tile-t em { font-style: normal; font-weight: 500; letter-spacing: .02em; text-transform: none; color: #757575; }
    .ac-tile-h a { font-size: 12px; line-height: 18px; color: #0C6FA6; white-space: nowrap; }
    .ac-tile-h a:hover { text-decoration: underline; }

    /* ── Notice: petak penuh border, bukan bar samping ── */
    .ac-note { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 14px; padding: 14px 20px; border: 1px solid #ddd; background: #fff; font-size: 15px; line-height: 22px; }
    .ac-note.is-warn { border-color: rgba(158,43,37,.4); background: #FFF5F5; }
    .ac-note b { font-weight: 700; color: #26222f; }

    /* ── Progress tier (dipakai dashboard & halaman lain) ── */
    .ac-progress { margin-top: 14px; background: #fff; border: 1px solid #ddd; padding: 16px 22px; }
    .ac-progress-top { display: flex; justify-content: space-between; gap: 12px; font-size: 13px; line-height: 20px; color: #555; }
    .ac-progress-top b { color: #26222f; font-weight: 600; }
    .ac-progress-track { margin-top: 10px; height: 8px; background: #ececec; overflow: hidden; }
    .ac-progress-fill { height: 100%; background: #26222f; transition: width .3s ease; }
    .ac-progress-note { margin: 8px 0 0; font-size: 13px; line-height: 18px; color: #555; }

    /* ── Section standar (halaman akun lain): jadi petak putih ── */
    .ac-sec { margin-top: 14px; border: 1px solid #ddd; background: #fff; }
    .ac-sec-h { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 50px; padding: 12px 22px; border-bottom: 1px solid #ebebeb; }
    .ac-sec-h h2 { margin: 0; font-size: 12px; line-height: 18px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #26222f; }
    .ac-sec-h h2 span, .ac-sec-h h2 em { font-weight: 500; letter-spacing: .02em; text-transform: none; color: #757575; }
    .ac-sec-h > a { font-size: 13px; color: #0C6FA6; white-space: nowrap; }
    .ac-sec-h > a:hover { text-decoration: underline; }
    .ac-body { padding: 20px 22px; }
    .ac-body .au-form { margin-top: 0; }
    .ac-empty { padding: 44px 22px; text-align: center; font-size: 15px; line-height: 22px; color: #555; }
    .ac-empty.is-cta { padding-bottom: 0; }
    .ac-empty-cta { padding: 14px 20px 40px; text-align: center; }
    .ac-box .ac-link { color: #0C6FA6; font-size: 14px; }
    .ac-box .ac-link:hover { text-decoration: underline; }

    /* ── Baris daftar (tagihan, pesanan) ── */
    .ac-rows { margin: 0; padding: 0; list-style: none; }
    .ac-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 22px; border-bottom: 1px solid #ebebeb; }
    .ac-row:last-child { border-bottom: 0; }
    .ac-row-t { margin: 0; font-weight: 600; color: #26222f; font-variant-numeric: tabular-nums; }
    .ac-row-s { margin: 2px 0 0; font-size: 13px; line-height: 18px; color: #757575; }
    .ac-row-end { display: flex; align-items: center; gap: 14px; }
    .ac-row-amt { font-size: 16px; line-height: 22px; font-weight: 700; color: #26222f; font-variant-numeric: tabular-nums; }
    .ac-row-due { margin: 2px 0 0; font-size: 12px; line-height: 16px; font-weight: 600; color: #9E2B25; text-align: right; }

    /* ── Baris tagihan bento ── */
    .ac-bill { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; padding: 12px 0; border-bottom: 1px solid #ebebeb; }
    .ac-bill:last-child { border-bottom: 0; padding-bottom: 2px; }
    .ac-bill-main { flex: 1 1 240px; min-width: 0; }
    .ac-bill-amt { flex: none; text-align: right; }
    .ac-bill .ac-btn { flex: none; }

    /* ── Chip filter ── */
    .ac-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 14px 22px; border-bottom: 1px solid #ebebeb; }
    .ac-chip { height: 36px; padding: 0 14px; border: 1px solid #ddd; border-radius: 0; background: #fff; font: 400 14px/34px 'Roboto', system-ui, sans-serif; color: #555; cursor: pointer; transition: border-color .15s; }
    .ac-chip:hover { border-color: #26222f; }
    .ac-chip.is-on { border-color: #26222f; color: #26222f; font-weight: 500; box-shadow: inset 0 0 0 1px #26222f; }

    /* ── Toolbar & bulk (notifikasi) ── */
    .ac-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 14px 22px; border-bottom: 1px solid #ebebeb; }
    .ac-search { position: relative; flex: 1 1 220px; min-width: 200px; }
    .ac-search svg { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #757575; pointer-events: none; }
    .ac-input { display: block; width: 100%; height: 40px; padding: 0 14px; border: 1px solid #ddd; border-radius: 0; background: #fff; font: 400 14px/20px 'Roboto', system-ui, sans-serif; color: #26222f; outline: 0; transition: border-color .15s; }
    .ac-input.has-icon { padding-left: 38px; }
    .ac-input:focus { border-color: #26222f; }
    .ac-input::placeholder { color: #757575; }
    select.ac-input { width: auto; cursor: pointer; }
    .ac-bulk { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 12px 22px; border-bottom: 1px solid #ebebeb; font-size: 14px; }
    .ac-check { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; }
    .ac-check input, .ac-row input[type="checkbox"] { width: 16px; height: 16px; margin: 0; accent-color: #26222f; }
    .ac-row.is-read { opacity: .6; }
    .ac-row-main { display: flex; align-items: flex-start; gap: 14px; flex: 1 1 0; min-width: 0; }
    .ac-row-main input { margin-top: 4px; flex: none; }
    .ac-row-t.is-unread { font-weight: 700; }

    /* ── Tabel ── */
    .ac-table-wrap { overflow-x: auto; }
    .ac-table { width: 100%; min-width: 560px; border-collapse: collapse; }
    .ac-table th { padding: 12px 22px 12px 0; border-bottom: 1px solid #ebebeb; text-align: left; font-size: 12px; line-height: 18px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #757575; }
    .ac-table td { padding: 14px 22px 14px 0; border-bottom: 1px solid #ebebeb; font-size: 15px; line-height: 22px; color: #555; }
    .ac-table tbody tr:last-child td { border-bottom: 0; }
    .ac-pos { color: #167A3D; font-weight: 500; }
    .ac-neg { color: #9E2B25; font-weight: 500; }

    /* ── Badge ── */
    .ac-badge { display: inline-block; padding: 3px 10px; border: 1px solid #ddd; background: #fbfbfb; border-radius: 9999px; font-size: 10px; line-height: 16px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #555; white-space: nowrap; }
    .ac-badge.is-ok { background: #167A3D; border-color: #167A3D; color: #fff; }
    .ac-badge.is-bad { background: #9E2B25; border-color: #9E2B25; color: #fff; }
    .ac-badge.is-wait { background: #FFF3E0; border-color: #FFF3E0; color: #725426; }

    /* ── Tombol ── */
    .ac-box .ac-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 40px; padding: 0 22px; border: 1px solid #26222f; border-radius: 8px; background: #26222f; color: #fff;
                      font: 500 13px/38px 'Roboto', system-ui, sans-serif; letter-spacing: .02em; cursor: pointer; transition: background .15s, border-color .15s, color .15s; }
    .ac-box .ac-btn:hover { background: #3f3a4a; border-color: #3f3a4a; }
    .ac-box .ac-btn.is-ghost { background: #fff; color: #26222f; border-color: #ddd; }
    .ac-box .ac-btn.is-ghost:hover { border-color: #26222f; background: #fff; }
    .ac-box .ac-btn.is-danger { background: #fff; color: #9E2B25; border-color: rgba(158,43,37,.4); }
    .ac-box .ac-btn.is-danger:hover { border-color: #9E2B25; background: #FFF5F5; }
    .ac-box .ac-btn.is-sm { height: 34px; padding: 0 16px; font-size: 12px; line-height: 32px; }
    .ac-box .ac-btn.is-wa { background: #167A3D; border-color: #167A3D; }
    .ac-box .ac-btn.is-wa:hover { background: #146C36; border-color: #146C36; }
    .ac-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }

    /* ── Kode undangan ── */
    .ac-code { margin: 6px 0 0; font-size: 28px; line-height: 36px; font-weight: 500; letter-spacing: .16em; color: #26222f; }
    .ac-codelink { margin: 8px 0 0; font-size: 14px; line-height: 20px; color: #555; word-break: break-all; }

    /* ── Form (memakai .au-* dari _auth-style, disamakan dengan checkout) ── */
    .ac-box .au-label { font-size: 14px; line-height: 20px; font-weight: 500; letter-spacing: 0; text-transform: none; color: #26222f; margin-bottom: 8px; }
    .ac-box .au-label small { font-size: 12px; color: #757575; }
    .ac-box .au-input { height: 42px; margin-top: 0; font-size: 15px; }
    .ac-box textarea.au-input { height: auto; }
    .is-dim { opacity: .5; }
    .ac-grid3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }

    /* ── Modal tour ── */
    .ac-modal { width: calc(100% - 32px); max-width: 560px; margin: auto; padding: 0; border: 0; background: #fff; max-height: 90vh; overflow-y: auto; }
    .ac-modal::backdrop { background: rgba(0,0,0,.5); }
    .ac-modal-body { padding: 32px; }
    .ac-modal-title { margin: 0; font-size: 22px; line-height: 28px; font-weight: 700; letter-spacing: -.01em; color: #26222f; }
    .ac-ol { margin: 18px 0 0; padding: 0; list-style: none; }
    .ac-ol li { display: flex; gap: 10px; margin-bottom: 12px; font-size: 15px; line-height: 22px; color: #555; }
    .ac-ol b { color: #26222f; font-weight: 500; }
    .ac-num { color: #555; font-weight: 700; }
    .ac-modal-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 12px; margin-top: 24px; }

    /* ── Paginasi ── */
    .ac-pager { margin-top: 24px; }
    {{-- .cgp-* pindah ke app.css (dipakai lintas halaman: katalog & search) --}}

    @media (max-width: 900px) {
        .ac-bento { grid-template-columns: minmax(0, 1fr); }
        .ac-tile.is-w2 { grid-column: auto; }
        .ac-stats, .ac-stats.is-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ac-stat:nth-child(2n) { border-right: 0; }
        .ac-stat:nth-child(-n+2) { border-bottom: 1px solid #ebebeb; }
        .ac-grid3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 767px) {
        .ac-title { font-size: 24px; line-height: 30px; }
        .ac-tabs { gap: 0 20px; }
    }
    @media (max-width: 560px) {
        .ac-stats:not(.is-1), .ac-stats.is-2, .ac-stats.is-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .ac-stat { padding: 12px 14px 14px; }
        .ac-stat:nth-child(2n) { border-right: 0; }
        .ac-stat-v { font-size: 20px; line-height: 26px; }
        .ac-stat-v.is-xl { font-size: 28px; line-height: 34px; }
        .ac-sec-h { padding: 10px 14px; gap: 8px; }
        .ac-sec-h h2 { flex: 1 1 auto; white-space: nowrap; }
        .ac-sec-h > a { flex: none; white-space: nowrap; }
        .ac-row, .ac-bill { padding-left: 14px; padding-right: 14px; }
        .ac-bill .ac-btn { width: 100%; }
        .ac-chip { height: 44px; line-height: 42px; }
        .ac-input { height: 44px; }
        .ac-box .ac-btn.is-sm { height: 44px; line-height: 42px; }
        .ac-grid3 { grid-template-columns: 1fr; }
        .ac-modal-body { padding: 24px 18px; }
        .ac-code { font-size: 20px; letter-spacing: .1em; }
    }
</style>
