{{-- Layout + design system halaman order: postbox WordPress/WooCommerce admin. --}}
<style>
    .ord-layout {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(300px, 1fr);
        gap: 16px;
        align-items: start;
    }
    @media (max-width: 1200px) {
        .ord-layout { grid-template-columns: minmax(0, 1fr); }
    }

    .ord-cols-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
    @media (max-width: 1100px) {
        .ord-cols-3 { grid-template-columns: minmax(0, 1fr); gap: 10px; }
    }

    /* ── Postbox: kotak metabox WP admin (border #ddd, sudut 3px, tanpa shadow) ── */
    .ord-card {
        background: #fff;
        border: 1px solid #ddd;
        border-radius: 3px;
        margin-bottom: 12px;
    }
    .ord-card:last-child { margin-bottom: 0; }

    .ord-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 10px;
        border-bottom: 1px solid #ddd;
        background: #fff;
    }
    .ord-card-header h2 {
        margin: 0;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.4;
        color: #26222f;
    }
    .ord-card-actions { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .ord-card-body { padding: 10px 12px; }

    /* ── Blok di dalam postbox ── */
    .ord-stack { display: flex; flex-direction: column; gap: 8px; }
    .ord-stack-sm { display: flex; flex-direction: column; gap: 6px; }
    .ord-row { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }

    .ord-col-title {
        margin: 0 0 8px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #555;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .ord-subhead {
        margin: 12px 0 8px;
        padding-top: 10px;
        border-top: 1px solid #ddd;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #555;
    }

    .ord-field { margin-bottom: 8px; }
    .ord-field:last-child { margin-bottom: 0; }
    .ord-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #26222f;
        margin-bottom: 3px;
    }
    .ord-hint { margin: 4px 0 0; font-size: 11.5px; line-height: 1.45; color: #555; font-style: italic; }
    .ord-empty { margin: 0; font-size: 12.5px; color: #555; font-style: italic; }
    .ord-mono { font-family: 'IBM Plex Mono', ui-monospace, monospace; }
    .ord-muted { color: #555; }

    /* ── Kontrol form padat (WP: min-height 30px, border #757575, radius 3px) ── */
    .ord-inp {
        width: 100%;
        min-height: 30px;
        border: 1px solid #757575;
        border-radius: 3px;
        padding: 3px 8px;
        font-size: 13px;
        line-height: 1.5;
        box-sizing: border-box;
        color: #26222f;
        background: #fff;
    }
    .ord-inp:focus { outline: none; border-color: #0C6FA6; box-shadow: 0 0 0 1px #0C6FA6; }
    .ord-inp:disabled,
    .ord-inp[readonly] { background: #F9FAFB; color: #555; cursor: not-allowed; }
    .ord-inp-sm { min-height: 26px; padding: 1px 6px; font-size: 12px; }
    .ord-num { text-align: right; }
    .ord-num::-webkit-outer-spin-button,
    .ord-num::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .ord-num { -moz-appearance: textfield; appearance: textfield; }

    /* ── Tombol padat ── */
    .ord-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        min-height: 28px;
        padding: 0 10px;
        border-radius: 3px;
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.6;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        transition: background .12s, border-color .12s, color .12s;
    }
    .ord-btn-primary { background: #26222f; border-color: #26222f; color: #fff; }
    .ord-btn-primary:hover { background: #3F3A4A; border-color: #3F3A4A; }
    .ord-btn-secondary { background: #F9FAFB; border-color: #757575; color: #26222f; }
    .ord-btn-secondary:hover { background: #f0f0f1; border-color: #26222f; color: #26222f; }
    .ord-btn-danger { background: #fff; border-color: #9E2B25; color: #9E2B25; }
    .ord-btn-danger:hover { background: #fcf0f1; }
    .ord-btn-block { width: 100%; }
    .ord-btn-sm { min-height: 24px; padding: 0 8px; font-size: 11.5px; }

    /* ── Tabel padat ala WP list table ── */
    .ord-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .ord-table thead tr { background: #F9FAFB; border-bottom: 1px solid #ddd; }
    .ord-th {
        padding: 6px 8px;
        text-align: left;
        font-size: 11px;
        font-weight: 600;
        color: #26222f;
        text-transform: uppercase;
        letter-spacing: .02em;
        white-space: nowrap;
    }
    .ord-td {
        padding: 6px 8px;
        vertical-align: top;
        border-bottom: 1px solid #ddd;
        font-size: 12.5px;
    }
    .ord-table tbody tr:last-child .ord-td { border-bottom: none; }
    .ord-td-num { text-align: right; font-variant-numeric: tabular-nums; }

    /* ── Ringkasan total (wc-order-totals) ── */
    .ord-totals { width: 100%; border-collapse: collapse; }
    .ord-totals td { padding: 3px 2px; font-size: 12.5px; color: #26222f; }
    .ord-totals td.label { text-align: right; padding-right: 12px; color: #555; }
    .ord-totals td.val { text-align: right; font-weight: 600; color: #26222f; width: 40%; font-variant-numeric: tabular-nums; }
    .ord-totals tr.grand-total td {
        border-top: 1px solid #ddd;
        padding-top: 6px;
        font-size: 13px;
        font-weight: 700;
        color: #26222f;
    }

    /* ── Pasangan label–nilai di sidebar ── */
    .ord-kv { display: flex; justify-content: space-between; gap: 8px; font-size: 12.5px; padding: 2px 0; }
    .ord-kv dt { color: #555; margin: 0; }
    .ord-kv dd { margin: 0; color: #26222f; font-weight: 600; text-align: right; word-break: break-word; }

    .ord-divider { height: 0; margin: 8px 0; border: 0; border-top: 1px solid #ddd; }

    /* ── Pencarian & pill varian di baris item (nama class dipegang JS) ── */
    .inj-search-wrap { position: relative; z-index: 10; }
    .inj-search { padding-left: 26px; }
    .inj-search-icon { position: absolute; left: 8px; top: 50%; transform: translateY(-50%); font-size: 11px; color: #757575; pointer-events: none; }
    .inj-results {
        position: absolute;
        left: 0;
        top: 100%;
        z-index: 9999;
        margin-top: 2px;
        width: 100%;
        min-width: 220px;
        max-height: 200px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #757575;
        border-radius: 3px;
        display: none;
        scrollbar-width: thin;
    }
    .inj-opt { display: flex; align-items: center; gap: 6px; width: 100%; padding: 5px 8px; background: none; border: none; text-align: left; font-size: 12px; color: #26222f; cursor: pointer; }
    .inj-opt:hover { background: #f0f6fc; color: #0C6FA6; }
    .inj-opt img { width: 20px; height: 20px; border-radius: 2px; object-fit: cover; border: 1px solid #ddd; }
    .inj-pill { border: 1px solid #757575; background: #F9FAFB; color: #26222f; border-radius: 3px; padding: 1px 7px; font-size: 11px; font-weight: 500; cursor: pointer; }
    .inj-pill:hover { border-color: #26222f; }
    .inj-pill.is-active { border-color: #26222f; background: #EEF2FF; color: #26222f; font-weight: 600; }
    .inj-thumb { width: 40px; height: 40px; border-radius: 2px; border: 1px solid #ddd; object-fit: cover; display: none; }
    .inj-thumb-empty {
        width: 40px;
        height: 40px;
        border-radius: 2px;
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
