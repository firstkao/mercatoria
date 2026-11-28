{{-- Layout + design system halaman order — selaras bahasa visual admin (kartu radius 12px, input 8px, mono Roboto Mono). --}}
<style>
    .ord-layout {
        display: grid;
        /* Kolom kiri (form) makan sisa lebar; kartu aksi kanan cukup 300-360px —
           proporsional dengan isi kartunya (keputusan pemilik 29 Nov). */
        grid-template-columns: minmax(0, 1fr) minmax(300px, 360px);
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 1200px) {
        .ord-layout { grid-template-columns: minmax(0, 1fr); }
    }

    .ord-cols-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
    }
    @media (max-width: 1100px) {
        .ord-cols-3 { grid-template-columns: minmax(0, 1fr); gap: 12px; }
    }

    .ord-cols-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    @media (max-width: 900px) {
        .ord-cols-2 { grid-template-columns: minmax(0, 1fr); gap: 12px; }
    }

    /* ── Kartu: selaras halaman admin lain (radius 12px, shadow halus) ── */
    .ord-card {
        background: #fff;
        border: 1px solid #F0F0F0;
        border-radius: 12px;
        box-shadow: 0 1px 2px rgba(38, 34, 47, 0.06);
        margin-bottom: 16px;
    }
    .ord-card:last-child { margin-bottom: 0; }

    .ord-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 12px 16px;
        border-bottom: 1px solid #F0F0F0;
        background: #fff;
    }
    .ord-card-header h2 {
        margin: 0;
        font-size: 14px;
        font-weight: 600;
        line-height: 1.4;
        color: #26222f;
    }
    .ord-card-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .ord-card-body { padding: 16px; }

    /* ── Blok di dalam kartu ── */
    .ord-stack { display: flex; flex-direction: column; gap: 12px; }
    .ord-stack-sm { display: flex; flex-direction: column; gap: 8px; }
    .ord-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .ord-col-title {
        margin: 0 0 8px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #757575;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .ord-subhead {
        margin: 14px 0 10px;
        padding-top: 12px;
        border-top: 1px solid #F0F0F0;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        color: #757575;
    }

    .ord-field { margin-bottom: 10px; }
    .ord-field:last-child { margin-bottom: 0; }
    .ord-label {
        display: block;
        font-size: 13px;
        font-weight: 500;
        color: #555;
        margin-bottom: 6px;
    }
    .ord-hint { margin: 4px 0 0; font-size: 11.5px; line-height: 1.45; color: #757575; font-style: italic; }
    .ord-empty { margin: 0; font-size: 12.5px; color: #757575; font-style: italic; }
    .ord-mono { font-family: 'Roboto Mono', ui-monospace, monospace; }
    .ord-muted { color: #757575; }

    /* ── Kontrol form (radius 8px, border #ddd — selaras input halaman lain) ── */
    .ord-inp {
        width: 100%;
        min-height: 36px;
        border: 1px solid #ddd;
        border-radius: 8px;
        padding: 6px 12px;
        font-size: 13px;
        line-height: 1.5;
        box-sizing: border-box;
        color: #26222f;
        background: #fff;
    }
    .ord-inp:focus { outline: none; border-color: #26222f; box-shadow: 0 0 0 1px #26222f; }
    .ord-inp:disabled,
    .ord-inp[readonly] { background: #F9FAFB; color: #757575; cursor: not-allowed; }
    .ord-inp-sm { min-height: 30px; padding: 3px 10px; font-size: 12px; }
    .ord-num { text-align: right; }
    .ord-num::-webkit-outer-spin-button,
    .ord-num::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .ord-num { -moz-appearance: textfield; appearance: textfield; }

    /* ── Tombol (radius 8px, keluarga ink) ── */
    .ord-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        min-height: 32px;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.6;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        transition: background .12s, border-color .12s, color .12s;
    }
    .ord-btn-primary { background: #26222f; border-color: #26222f; color: #fff; }
    .ord-btn-primary:hover { background: #3F3A4A; border-color: #3F3A4A; }
    .ord-btn-secondary { background: #fff; border-color: #ddd; color: #555; }
    .ord-btn-secondary:hover { background: #F9FAFB; border-color: #26222f; color: #26222f; }
    .ord-btn-danger { background: #fff; border-color: #F3C4C4; color: #9E2B25; }
    .ord-btn-danger:hover { background: #FFF5F5; border-color: #9E2B25; }
    .ord-btn-block { width: 100%; }
    .ord-btn-sm { min-height: 28px; padding: 0 10px; font-size: 12px; }

    /* ── Tabel (header muted uppercase, baris divider halus) ── */
    .ord-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .ord-table thead tr { background: #F9FAFB; border-bottom: 1px solid #F0F0F0; }
    .ord-th {
        padding: 10px 12px;
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        color: #757575;
        text-transform: uppercase;
        letter-spacing: .06em;
        white-space: nowrap;
    }
    .ord-td {
        padding: 10px 12px;
        vertical-align: top;
        border-bottom: 1px solid #F0F0F0;
        font-size: 13px;
        color: #555;
    }
    .ord-table tbody tr:last-child .ord-td { border-bottom: none; }
    .ord-td-num { text-align: right; font-variant-numeric: tabular-nums; }

    /* ── Ringkasan total ── */
    .ord-totals { width: 100%; border-collapse: collapse; }
    .ord-totals td { padding: 4px 2px; font-size: 13px; color: #555; }
    .ord-totals td.label { text-align: right; padding-right: 12px; color: #555; }
    .ord-totals td.val { text-align: right; font-weight: 600; color: #26222f; width: 40%; font-variant-numeric: tabular-nums; }
    .ord-totals tr.grand-total td {
        border-top: 1px solid #ddd;
        padding-top: 8px;
        font-size: 14px;
        font-weight: 700;
        color: #26222f;
    }

    /* ── Pasangan label–nilai di sidebar ── */
    .ord-kv { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; padding: 3px 0; }
    .ord-kv dt { color: #757575; margin: 0; }
    .ord-kv dd { margin: 0; color: #26222f; font-weight: 600; text-align: right; word-break: break-word; }

    .ord-divider { height: 0; margin: 10px 0; border: 0; border-top: 1px solid #F0F0F0; }

    /* ── Pencarian & pill varian di baris item (nama class dipegang JS) ── */
    .inj-search-wrap { position: relative; z-index: 10; }
    .inj-search { padding-left: 26px; }
    .inj-search-icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 11px; color: #757575; pointer-events: none; }
    .inj-results {
        position: absolute;
        left: 0;
        top: 100%;
        z-index: 9999;
        margin-top: 4px;
        width: 100%;
        min-width: 220px;
        max-height: 200px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 8px;
        display: none;
        scrollbar-width: thin;
    }
    .inj-opt { display: flex; align-items: center; gap: 6px; width: 100%; padding: 6px 10px; background: none; border: none; text-align: left; font-size: 12px; color: #26222f; cursor: pointer; }
    .inj-opt:hover { background: #F5F8FB; color: #0C6FA6; }
    .inj-opt img { width: 20px; height: 20px; border-radius: 4px; object-fit: cover; border: 1px solid #ddd; }
    .inj-pill { border: 1px solid #ddd; background: #F9FAFB; color: #555; border-radius: 9999px; padding: 2px 10px; font-size: 11px; font-weight: 500; cursor: pointer; }
    .inj-pill:hover { border-color: #26222f; color: #26222f; }
    .inj-pill.is-active { border-color: #26222f; background: #E8F0FE; color: #26222f; font-weight: 600; }
    .inj-thumb { width: 40px; height: 40px; border-radius: 4px; border: 1px solid #ddd; object-fit: cover; display: none; }
    .inj-thumb-empty {
        width: 40px;
        height: 40px;
        border-radius: 4px;
        border: 1px solid #ddd;
        background: #F9FAFB;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #ddd;
    }
</style>

<div {{ $attributes }}>
    <div class="ord-layout">
        <div>{{ $left }}</div>
        <div>{{ $right }}</div>
    </div>
</div>
