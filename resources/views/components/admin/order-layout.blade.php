{{-- Layout + design system halaman order (inject & show), ala WooCommerce. --}}
<style>
    .ord-layout {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(320px, 1fr);
        gap: 16px;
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

    /* Kartu: satu-satunya permukaan putih di halaman. */
    .ord-card {
        background: #fff;
        border: 1px solid #F3F4F6;
        border-radius: 16px;
        padding: 16px 18px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        margin-bottom: 16px;
    }
    .ord-card:last-child { margin-bottom: 0; }

    .ord-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 10px;
        margin-bottom: 12px;
        border-bottom: 1px solid #F3F4F6;
    }
    .ord-card-header h2 {
        margin: 0;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: .01em;
        color: #111827;
    }

    /* Blok vertikal di dalam kartu. */
    .ord-stack { display: flex; flex-direction: column; gap: 12px; }
    .ord-stack-sm { display: flex; flex-direction: column; gap: 8px; }
    .ord-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }

    .ord-col-title {
        margin: 0 0 10px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #4F46E5;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }
    .ord-subhead {
        margin: 16px 0 10px;
        padding-top: 12px;
        border-top: 1px solid #F3F4F6;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .05em;
        color: #4F46E5;
    }

    .ord-field { margin-bottom: 10px; }
    .ord-field:last-child { margin-bottom: 0; }
    .ord-label {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: #374151;
        margin-bottom: 4px;
    }
    .ord-hint { margin: 6px 0 0; font-size: 11.5px; line-height: 1.5; color: #9CA3AF; }
    .ord-empty { margin: 0; font-size: 12.5px; color: #9CA3AF; }
    .ord-mono { font-family: 'IBM Plex Mono', ui-monospace, monospace; }
    .ord-muted { color: #6B7280; }

    /* Kontrol form. */
    .ord-inp {
        width: 100%;
        border: 1px solid #E5E7EB;
        border-radius: 8px;
        padding: 7px 10px;
        font-size: 13px;
        line-height: 1.4;
        box-sizing: border-box;
        color: #111827;
        background: #fff;
    }
    .ord-inp:focus { outline: none; border-color: #4F46E5; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12); }
    .ord-inp:disabled,
    .ord-inp[readonly] { background: #F9FAFB; color: #6B7280; cursor: not-allowed; }
    .ord-inp-sm { padding: 5px 8px; font-size: 12px; }
    .ord-num { text-align: right; }
    .ord-num::-webkit-outer-spin-button,
    .ord-num::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .ord-num { -moz-appearance: textfield; appearance: textfield; }

    /* Tombol. */
    .ord-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        height: 36px;
        padding: 0 14px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        border: 1px solid transparent;
        cursor: pointer;
        text-decoration: none;
        transition: background .15s, border-color .15s, color .15s;
    }
    .ord-btn-primary { background: #4F46E5; border-color: #4F46E5; color: #fff; }
    .ord-btn-primary:hover { background: #4338CA; border-color: #4338CA; }
    .ord-btn-secondary { background: #fff; border-color: #E5E7EB; color: #374151; }
    .ord-btn-secondary:hover { border-color: #4F46E5; color: #4F46E5; }
    .ord-btn-danger { background: #FEF2F2; border-color: #FCA5A5; color: #DC2626; }
    .ord-btn-danger:hover { background: #FEE2E2; }
    .ord-btn-block { width: 100%; }
    .ord-btn-sm { height: 30px; padding: 0 10px; font-size: 12px; }

    /* Tabel. */
    .ord-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .ord-table thead tr { background: #F9FAFB; border-bottom: 1px solid #F3F4F6; }
    .ord-th {
        padding: 9px 10px;
        text-align: left;
        font-size: 10px;
        font-weight: 600;
        color: #6B7280;
        text-transform: uppercase;
        letter-spacing: .04em;
        white-space: nowrap;
    }
    .ord-td {
        padding: 9px 10px;
        vertical-align: top;
        border-bottom: 1px solid #F3F4F6;
    }
    .ord-table tbody tr:last-child .ord-td { border-bottom: none; }
    .ord-td-num { text-align: right; font-variant-numeric: tabular-nums; }

    /* Ringkasan total. */
    .ord-totals { width: 100%; border-collapse: collapse; }
    .ord-totals td { padding: 4px 2px; font-size: 13px; color: #374151; }
    .ord-totals td.label { text-align: right; padding-right: 14px; color: #6B7280; }
    .ord-totals td.val { text-align: right; font-weight: 600; color: #111827; width: 40%; font-variant-numeric: tabular-nums; }
    .ord-totals tr.grand-total td {
        border-top: 1px solid #E5E7EB;
        padding-top: 8px;
        font-size: 14px;
        font-weight: 700;
        color: #111827;
    }

    /* Pasangan label–nilai (sidebar). */
    .ord-kv { display: flex; justify-content: space-between; gap: 10px; font-size: 12.5px; padding: 3px 0; }
    .ord-kv dt { color: #6B7280; margin: 0; }
    .ord-kv dd { margin: 0; color: #111827; font-weight: 600; text-align: right; word-break: break-word; }

    .ord-divider { height: 0; margin: 12px 0; border: 0; border-top: 1px solid #F3F4F6; }

    /* Pencarian & pill varian di baris item (nama class dipegang JS). */
    .inj-search-wrap { position: relative; z-index: 10; }
    .inj-search { padding-left: 30px; }
    .inj-search-icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); font-size: 12px; color: #9CA3AF; pointer-events: none; }
    .inj-results {
        position: absolute;
        left: 0;
        top: 100%;
        z-index: 9999;
        margin-top: 4px;
        width: 100%;
        min-width: 240px;
        max-height: 220px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #E5E7EB;
        border-radius: 8px;
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.16);
        display: none;
        scrollbar-width: thin;
    }
    .inj-opt { display: flex; align-items: center; gap: 8px; width: 100%; padding: 7px 9px; background: none; border: none; text-align: left; font-size: 12.5px; color: #111827; cursor: pointer; }
    .inj-opt:hover { background: #F9FAFB; }
    .inj-opt img { width: 22px; height: 22px; border-radius: 4px; object-fit: cover; border: 1px solid #E5E7EB; }
    .inj-pill { border: 1px solid #E5E7EB; background: #fff; color: #374151; border-radius: 999px; padding: 3px 9px; font-size: 11px; font-weight: 500; cursor: pointer; }
    .inj-pill:hover { border-color: #C7D2FE; }
    .inj-pill.is-active { border-color: #4F46E5; background: #EEF2FF; color: #4F46E5; font-weight: 600; }
    .inj-thumb { width: 44px; height: 44px; border-radius: 6px; border: 1px solid #E5E7EB; object-fit: cover; display: none; }
    .inj-thumb-empty {
        width: 44px;
        height: 44px;
        border-radius: 6px;
        border: 1px solid #E5E7EB;
        background: #F9FAFB;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #D1D5DB;
    }
</style>

<div {{ $attributes }}>
    <div class="ord-layout">
        <div>{{ $left }}</div>
        <div>{{ $right }}</div>
    </div>
</div>
