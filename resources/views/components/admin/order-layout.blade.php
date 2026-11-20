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

    /* ── Postbox: kotak metabox WP admin (border #c3c4c7, sudut 3px, tanpa shadow) ── */
    .ord-card {
        background: #fff;
        border: 1px solid #c3c4c7;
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
        border-bottom: 1px solid #c3c4c7;
        background: #fff;
    }
    .ord-card-header h2 {
        margin: 0;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.4;
        color: #1d2327;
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
        color: #50575e;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }
    .ord-subhead {
        margin: 12px 0 8px;
        padding-top: 10px;
        border-top: 1px solid #dcdcde;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #50575e;
    }

    .ord-field { margin-bottom: 8px; }
    .ord-field:last-child { margin-bottom: 0; }
    .ord-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: #1d2327;
        margin-bottom: 3px;
    }
    .ord-hint { margin: 4px 0 0; font-size: 11.5px; line-height: 1.45; color: #646970; font-style: italic; }
    .ord-empty { margin: 0; font-size: 12.5px; color: #646970; font-style: italic; }
    .ord-mono { font-family: 'IBM Plex Mono', ui-monospace, monospace; }
    .ord-muted { color: #646970; }

    /* ── Kontrol form padat (WP: min-height 30px, border #8c8f94, radius 3px) ── */
    .ord-inp {
        width: 100%;
        min-height: 30px;
        border: 1px solid #8c8f94;
        border-radius: 3px;
        padding: 3px 8px;
        font-size: 13px;
        line-height: 1.5;
        box-sizing: border-box;
        color: #2c3338;
        background: #fff;
    }
    .ord-inp:focus { outline: none; border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; }
    .ord-inp:disabled,
    .ord-inp[readonly] { background: #f6f7f7; color: #646970; cursor: not-allowed; }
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
    .ord-btn-primary { background: #4F46E5; border-color: #4F46E5; color: #fff; }
    .ord-btn-primary:hover { background: #4338CA; border-color: #4338CA; }
    .ord-btn-secondary { background: #f6f7f7; border-color: #8c8f94; color: #1d2327; }
    .ord-btn-secondary:hover { background: #f0f0f1; border-color: #4F46E5; color: #4F46E5; }
    .ord-btn-danger { background: #fff; border-color: #d63638; color: #d63638; }
    .ord-btn-danger:hover { background: #fcf0f1; }
    .ord-btn-block { width: 100%; }
    .ord-btn-sm { min-height: 24px; padding: 0 8px; font-size: 11.5px; }

    /* ── Tabel padat ala WP list table ── */
    .ord-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
    .ord-table thead tr { background: #f6f7f7; border-bottom: 1px solid #c3c4c7; }
    .ord-th {
        padding: 6px 8px;
        text-align: left;
        font-size: 11px;
        font-weight: 600;
        color: #2c3338;
        text-transform: uppercase;
        letter-spacing: .02em;
        white-space: nowrap;
    }
    .ord-td {
        padding: 6px 8px;
        vertical-align: top;
        border-bottom: 1px solid #dcdcde;
        font-size: 12.5px;
    }
    .ord-table tbody tr:last-child .ord-td { border-bottom: none; }
    .ord-td-num { text-align: right; font-variant-numeric: tabular-nums; }

    /* ── Ringkasan total (wc-order-totals) ── */
    .ord-totals { width: 100%; border-collapse: collapse; }
    .ord-totals td { padding: 3px 2px; font-size: 12.5px; color: #2c3338; }
    .ord-totals td.label { text-align: right; padding-right: 12px; color: #50575e; }
    .ord-totals td.val { text-align: right; font-weight: 600; color: #1d2327; width: 40%; font-variant-numeric: tabular-nums; }
    .ord-totals tr.grand-total td {
        border-top: 1px solid #c3c4c7;
        padding-top: 6px;
        font-size: 13px;
        font-weight: 700;
        color: #1d2327;
    }

    /* ── Pasangan label–nilai di sidebar ── */
    .ord-kv { display: flex; justify-content: space-between; gap: 8px; font-size: 12.5px; padding: 2px 0; }
    .ord-kv dt { color: #50575e; margin: 0; }
    .ord-kv dd { margin: 0; color: #1d2327; font-weight: 600; text-align: right; word-break: break-word; }

    .ord-divider { height: 0; margin: 8px 0; border: 0; border-top: 1px solid #dcdcde; }

    /* ── Pencarian & pill varian di baris item (nama class dipegang JS) ── */
    .inj-search-wrap { position: relative; z-index: 10; }
    .inj-search { padding-left: 26px; }
    .inj-search-icon { position: absolute; left: 8px; top: 50%; transform: translateY(-50%); font-size: 11px; color: #8c8f94; pointer-events: none; }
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
        border: 1px solid #8c8f94;
        border-radius: 3px;
        display: none;
        scrollbar-width: thin;
    }
    .inj-opt { display: flex; align-items: center; gap: 6px; width: 100%; padding: 5px 8px; background: none; border: none; text-align: left; font-size: 12px; color: #2c3338; cursor: pointer; }
    .inj-opt:hover { background: #f0f6fc; color: #2271b1; }
    .inj-opt img { width: 20px; height: 20px; border-radius: 2px; object-fit: cover; border: 1px solid #dcdcde; }
    .inj-pill { border: 1px solid #8c8f94; background: #f6f7f7; color: #2c3338; border-radius: 3px; padding: 1px 7px; font-size: 11px; font-weight: 500; cursor: pointer; }
    .inj-pill:hover { border-color: #4F46E5; }
    .inj-pill.is-active { border-color: #4F46E5; background: #EEF2FF; color: #4F46E5; font-weight: 600; }
    .inj-thumb { width: 40px; height: 40px; border-radius: 2px; border: 1px solid #dcdcde; object-fit: cover; display: none; }
    .inj-thumb-empty {
        width: 40px;
        height: 40px;
        border-radius: 2px;
        border: 1px solid #dcdcde;
        background: #f6f7f7;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #c3c4c7;
    }
</style>

<div {{ $attributes }}>
    <div class="ord-layout">
        <div>{{ $left }}</div>
        <div>{{ $right }}</div>
    </div>
</div>
