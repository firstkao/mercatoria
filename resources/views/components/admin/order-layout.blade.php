{{-- Layout 2 kolom standar halaman order (inject & show), ala WooCommerce. --}}
<style>
    .ord-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 300px;
        gap: 24px;
        align-items: start;
    }
    @media (max-width: 1100px) {
        .ord-layout { grid-template-columns: minmax(0, 1fr); }
    }

    .ord-cols-3 {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 24px;
    }
    @media (max-width: 1100px) {
        .ord-cols-3 { grid-template-columns: minmax(0, 1fr); gap: 18px; }
    }

    .ord-card {
        background: #fff;
        border: 1px solid #F3F4F6;
        border-radius: 16px;
        padding: 20px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.05);
        margin-bottom: 24px;
    }
    .ord-card:last-child { margin-bottom: 0; }

    .ord-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding-bottom: 14px;
        margin-bottom: 16px;
        border-bottom: 1px solid #F3F4F6;
    }
    .ord-card-header h2 {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: #111827;
    }

    .ord-col-title {
        margin: 0 0 14px;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: #4F46E5;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .ord-field { margin-bottom: 14px; }
    .ord-field:last-child { margin-bottom: 0; }
    .ord-label {
        display: block;
        font-size: 13px;
        font-weight: 500;
        color: #374151;
        margin-bottom: 6px;
    }

    .ord-th {
        padding: 10px 12px;
        text-align: left;
        font-size: 11px;
        font-weight: 600;
        color: #6B7280;
        text-transform: uppercase;
        letter-spacing: .02em;
    }
    .ord-td {
        padding: 10px 12px;
        vertical-align: top;
        border-bottom: 1px solid #F3F4F6;
    }

    .ord-inp {
        width: 100%;
        border: 1px solid #E5E7EB;
        border-radius: 8px;
        padding: 8px 10px;
        font-size: 13px;
        box-sizing: border-box;
        color: #111827;
        background: #fff;
    }
    .ord-inp:focus { outline: none; border-color: #4F46E5; box-shadow: 0 0 0 3px rgba(79,70,229,0.12); }
    .ord-inp:disabled { background: #F9FAFB; color: #9CA3AF; cursor: not-allowed; }

    .ord-totals { width: 100%; border-collapse: collapse; }
    .ord-totals td { padding: 6px 4px; font-size: 13.5px; color: #374151; }
    .ord-totals td.label { text-align: right; padding-right: 16px; }
    .ord-totals td.val { text-align: right; font-weight: 600; color: #111827; width: 180px; }
    .ord-totals tr.grand-total td {
        border-top: 1px solid #E5E7EB;
        padding-top: 12px;
        font-size: 16px;
        font-weight: 700;
        color: #111827;
    }

    .ord-num { text-align: right; padding: 7px 8px; }
    .ord-num::-webkit-outer-spin-button,
    .ord-num::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .ord-num { -moz-appearance: textfield; appearance: textfield; }

    /* Pencarian & pill varian di baris item (dipakai form inject; nama class dipegang JS). */
    .inj-search-wrap { position: relative; z-index: 10; }
    .inj-search { padding-left: 32px; }
    .inj-search-icon { position: absolute; left: 11px; top: 50%; transform: translateY(-50%); font-size: 12px; color: #9CA3AF; pointer-events: none; }
    .inj-results {
        position: absolute;
        left: 0;
        top: 100%;
        z-index: 9999;
        margin-top: 4px;
        width: 100%;
        min-width: 260px;
        max-height: 240px;
        overflow-y: auto;
        background: #fff;
        border: 1px solid #E5E7EB;
        border-radius: 8px;
        box-shadow: 0 12px 32px rgba(0,0,0,0.16);
        display: none;
        scrollbar-width: thin;
    }
    .inj-opt { display: flex; align-items: center; gap: 8px; width: 100%; padding: 8px 10px; background: none; border: none; text-align: left; font-size: 13px; color: #111827; cursor: pointer; }
    .inj-opt:hover { background: #F9FAFB; }
    .inj-opt img { width: 24px; height: 24px; border-radius: 4px; object-fit: cover; border: 1px solid #E5E7EB; }
    .inj-pill { border: 1px solid #E5E7EB; background: #fff; color: #374151; border-radius: 999px; padding: 4px 10px; font-size: 11px; font-weight: 500; cursor: pointer; }
    .inj-pill:hover { border-color: #C7D2FE; }
    .inj-pill.is-active { border-color: #4F46E5; background: #EEF2FF; color: #4F46E5; font-weight: 600; }
</style>

<div {{ $attributes }}>
    <div class="ord-layout">
        <div>{{ $left }}</div>
        <div>{{ $right }}</div>
    </div>
</div>
