{{-- Style bersama halaman akun (dashboard, notifikasi, koin, voucher, undang teman, edit profil, lengkapi profil).
     Simpan di: resources/views/frontend/partials/_account-style.blade.php
     Turunan dari keranjang/checkout: box putih 1300px, judul 28px, section dengan header #fbfbfb. --}}
@include('frontend.partials._auth-style')

<style>
    body { background: #f7f7f7; }

    .ac-box, .ac-box *, .ac-box *::before, .ac-box *::after { box-sizing: border-box; }
    .ac-box {
        position: relative; left: 50%; transform: translateX(-50%);
        width: min(1300px, calc(100vw - 48px)); margin: 28px 0 28px;
        padding: 47px 58px 80px; background: #fff;
        font-family: 'Roboto', system-ui, sans-serif; font-size: 16px; line-height: 24px; color: #26222f; -webkit-font-smoothing: antialiased;
    }
    .ac-box.is-narrow { width: min(640px, calc(100vw - 48px)); }
    .ac-box a { text-decoration: none; color: inherit; }

    /* Fokus keyboard bertema (konsisten .ac-input:focus) */
    .ac-box a:focus-visible, .ac-box button:focus-visible, .ac-box .ac-chip:focus-visible { outline: 2px solid #26222f; outline-offset: 2px; }
    .ac-box .ac-tab:focus-visible { color: #26222f; }
    .ac-box .ac-btn:focus-visible, .ac-box .ac-chip.is-on:focus-visible { outline-color: #26222f; }

    /* Kepala halaman */
    .ac-head { display: flex; flex-wrap: nowrap; align-items: flex-start; justify-content: flex-start; gap: 12px; }
    .ac-head > div { flex: 1 1 auto; min-width: 0; }
    .ac-back { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 8px; background: #f7f7f7; color: #26222f; text-decoration: none; flex: none; }
    .ac-back i { font-size: 18px; }
    /* Judul rata dengan garis konten: dulu ditarik -8px supaya optical-align,
       hasilnya justru menggantung keluar dari semua blok di bawahnya. */
    .ac-title { margin: 0; font-size: 28px; line-height: 34px; font-weight: 500; color: #26222f; }
    .ac-lead { margin: 6px 0 0; font-size: 15px; line-height: 22px; color: #555; }
    .ac-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 12px; font-size: 13px; line-height: 20px; color: #555; }

    /* Navigasi tab akun */
    .ac-tabs { display: flex; flex-wrap: wrap; gap: 0 30px; margin-top: 28px; border-bottom: 1px solid #ddd; }

    /* Coins: mobile cards */
    .ac-coin-mobile { display: none; }
    .ac-coin-table { display: block; }
    @media (max-width: 720px) {
        .ac-coin-mobile { display: block; }
        .ac-coin-table { display: none; }
    }
    .ac-coin-mcard { border: 1px solid #e5e5e5; border-radius: 10px; padding: 12px; margin-bottom: 10px; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
    .ac-coin-mcard__head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px; }
    .ac-coin-mcard__date { font-size: 12px; line-height: 16px; color: #757575; }
    .ac-coin-mcard__body { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 8px 0; border-top: 1px solid #f0f0f0; border-bottom: 1px solid #f0f0f0; }
    .ac-coin-mcard__src { font-size: 13px; line-height: 18px; color: #555; }
    .ac-coin-mcard__amt { font-size: 15px; line-height: 20px; font-weight: 700; }
    .ac-coin-mcard__foot { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 8px; font-size: 12px; line-height: 16px; color: #757575; }
    .ac-coin-mcard__foot b { color: #26222f; }

    /* Mobile: tabel koin jadi kartu */
    @media (max-width: 720px) {
        .ac-table-wrap { border: 0; overflow-x: visible; }
        .ac-table, .ac-table tbody, .ac-table tr, .ac-table td { display: block; width: 100%; }
        .ac-table thead { display: none; }
        .ac-table tr { border: 1px solid #e5e5e5; border-radius: 10px; margin-bottom: 10px; padding: 12px; background: #fff; }
        .ac-table td { padding: 4px 0; border: 0; height: auto; font-size: 13px; line-height: 18px; }
        .ac-table td::before { content: attr(data-label); display: block; font-size: 11px; line-height: 14px; font-weight: 600; color: #757575; margin-bottom: 2px; text-transform: uppercase; letter-spacing: .04em; }
    }
    @media (max-width: 720px) { .ac-logout-desktop { display: none; } }
    @media (max-width: 720px) { .ac-tabs { display: none; } }

    /* Quick grid (mobile: pengganti tab akun) */
    .ac-quickgrid { display: none; }
    @media (max-width: 720px) {
        .ac-quickgrid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 8px; margin: 16px 0; }
        .ac-quickgrid__item { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; padding: 14px 8px; background: #fff; border: 1px solid #ddd; border-radius: 10px; text-decoration: none; color: #26222f; font-size: 12px; line-height: 16px; font-weight: 500; }
        .ac-quickgrid__item i { font-size: 20px; color: #26222f; }
        .ac-quickgrid__item:active { background: #f7f7f7; }
    }
    .ac-box .ac-tab { padding: 12px 0; margin-bottom: -1px; border-bottom: 2px solid transparent; font-size: 15px; line-height: 24px; color: #555; transition: color .15s; }
    .ac-box .ac-tab:hover { color: #26222f; }
    .ac-box .ac-tab.is-on { color: #26222f; font-weight: 500; border-bottom-color: #26222f; }

    /* Notice (sama dengan keranjang/checkout) */
    .ac-note { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 24px; padding: 14px 23px; border-top: 3px solid #26222f; background: #f7f6f7; font-size: 15px; line-height: 22px; }
    .ac-note b { font-weight: 700; }
    /* Strip kuota view di dashboard: dua datum di kiri, aksi di kanan. Tanpa ini
       seluruh isi menumpuk di tepi kiri bar 1184px dan tombol WA menempel
       ke teks — di layar sempit keduanya berdesakan. */
    .ac-note.is-quota { justify-content: space-between; }
    .ac-quota-meta { display: flex; flex-wrap: wrap; align-items: baseline; gap: 4px 18px; }
    .ac-quota-meta > span { white-space: nowrap; }
    /* Keterangan kuota sudah direset bulan ini — netral, bukan ajakan chat. */
    .ac-note-quiet { font-size: 13px; color: #757575; }

    /* Banner ulang tahun — satu-satunya blok gelap selebar baris, momen rayakan (reward via user:birthday-bonus). */
    .ac-bday { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; margin-top: 20px; padding: 20px 24px; border-radius: 12px; background: #26222f; color: #fff; }
    .ac-bday-copy { flex: 1 1 320px; }
    .ac-bday-title { margin: 0; font-size: 18px; line-height: 28px; font-weight: 700; }
    .ac-bday-sub { margin: 6px 0 0; font-size: 14px; line-height: 21px; color: rgba(255, 255, 255, 0.75); }
    .ac-bday-sub b { color: #fff; font-weight: 700; }
    .ac-box .ac-bday-btn { flex-shrink: 0; background: #fff; color: #26222f; border-radius: 9999px; padding: 10px 20px; font-size: 14px; line-height: 20px; font-weight: 600; transition: opacity .15s; }
    .ac-bday-btn:hover { opacity: 0.85; }

    /* Progress tier */
    .ac-progress { margin-top: 20px; }
    .ac-progress-top { display: flex; justify-content: space-between; align-items: center; gap: 12px; font-size: 13px; line-height: 20px; color: #555; }
    .ac-progress-label { font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; font-size: 12px; color: #757575; }
    .ac-progress-tiers { display: inline-flex; align-items: center; gap: 6px; }
    .ac-progress-tiers .bi { color: #757575; font-size: 14px; }
    .ac-tier { display: inline-flex; align-items: center; border-radius: 9999px; padding: 3px 10px; font-size: 12px; line-height: 16px; font-weight: 600; }
    .ac-tier.is-now { background: #F1F0F4; color: #555; }
    .ac-tier.is-next { color: #26222f; }
    .ac-progress-track { margin-top: 8px; height: 10px; border-radius: 9999px; background: #eee; overflow: hidden; }
    .ac-progress-fill { height: 100%; border-radius: 9999px; background: #26222f; transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1); }
    /* Rail tier absolut: node pada posisi ambang tier (gold/platinum relatif platinum).
       Node tercapai = bulatan ink; node berikutnya = bulatan hollow; tier saat ini
       diberi halo lembut sebagai penanda posisi. */
    /* Padding samping selebar setengah node: node di 0%/100% digeser -50%,
       jadi tanpa ruang ini bulatan ujung menembus container dan memicu
       scroll horizontal di dalam .ac-progress. */
    .ac-rail { margin-top: 16px; padding: 3px 7px; }
    .ac-rail-track { position: relative; height: 8px; border-radius: 9999px; background: #e8e8ec; }
    .ac-rail-fill { position: absolute; inset: 0 auto 0 0; border-radius: 9999px; background: #26222f; transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1); }
    .ac-rail-node { position: absolute; top: 50%; width: 13px; height: 13px; border-radius: 9999px; background: #fff; border: 2px solid #c9c9d1; transform: translate(-50%, -50%); }
    .ac-rail-node.is-reached { background: #26222f; border-color: #26222f; }
    .ac-rail-node.is-now { box-shadow: 0 0 0 3px rgba(38, 34, 47, 0.16); }
    .ac-rail-labels { position: relative; margin-top: 7px; height: 16px; font-size: 11px; line-height: 16px; font-weight: 600; color: #757575; }
    .ac-rail-label { position: absolute; transform: translateX(-50%); white-space: nowrap; }
    .ac-rail-label:first-child { transform: none; }
    .ac-rail-label:last-child { transform: translateX(-100%); }
    .ac-rail-label.is-now { color: #26222f; }
    .ac-progress-note { margin: 8px 0 0; font-size: 13px; line-height: 18px; color: #555; }

    /* Papan harga Sócio (v4.21) — tangga jenjang r1–r3, satu strip tabel:
       kolom jenjang yang sedang aktif dibalik ke ink, sisanya hairline putih.
       Angka memakai Plex Mono supaya kolom persen & rupiah rata rapi. */
    .soc { margin-top: 24px; border: 1px solid #ddd; }
    .soc-head { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 6px 24px; padding: 16px 20px; border-bottom: 1px solid #ddd; background: #fbfbfb; }
    .soc-head h2 { margin: 0; font-size: 19px; line-height: 26px; font-weight: 400; color: #26222f; }
    .soc-head p { margin: 0; max-width: 60ch; font-size: 13px; line-height: 19px; color: #555; }

    .soc-board { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin: 0; padding: 0; list-style: none; }
    .soc-rung { position: relative; padding: 18px 20px 20px; border-right: 1px solid #ddd; }
    .soc-rung:last-child { border-right: 0; }
    .soc-rung-k { margin: 0; font-size: 12px; line-height: 16px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #757575; }
    .soc-rung-v { display: flex; align-items: baseline; gap: 2px; margin: 12px 0 0; color: #26222f; }
    .soc-n { font-family: 'IBM Plex Mono', ui-monospace, monospace; font-variant-numeric: tabular-nums; }
    .soc-rung-v .soc-n { font-size: 38px; line-height: 42px; font-weight: 500; letter-spacing: -.03em; }
    .soc-u { font-family: 'IBM Plex Mono', ui-monospace, monospace; font-size: 17px; line-height: 24px; font-weight: 500; }
    .soc-rung-m { margin: 10px 0 0; font-size: 13px; line-height: 19px; color: #555; }
    .soc-rung-m .soc-n { font-size: 12px; }

    .soc-rung.is-now { background: #26222f; }
    .soc-rung.is-now .soc-rung-k { color: rgba(255, 255, 255, .74); }
    .soc-rung.is-now .soc-rung-v { color: #fff; }
    .soc-rung.is-now .soc-rung-m { color: rgba(255, 255, 255, .74); }
    .soc-rung.is-now .soc-rung-m .soc-n { color: #fff; }
    .soc-tag { position: absolute; top: 16px; right: 16px; padding: 3px 8px 4px; border: 1px solid rgba(255, 255, 255, .42); font-size: 10px; line-height: 14px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #fff; }

    .soc-meter { padding: 16px 20px 20px; border-top: 1px solid #ddd; }
    .soc-meter-top { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 16px; font-size: 13px; line-height: 19px; color: #555; }
    .soc-meter-top .soc-n { font-size: 14px; font-weight: 500; color: #26222f; }
    .soc-of { color: #757575; font-weight: 400; }
    .soc-track { position: relative; height: 6px; margin-top: 10px; background: #ececf1; overflow: hidden; }
    .soc-fill { display: block; height: 100%; background: #26222f; animation: soc-grow .7s cubic-bezier(.16, 1, .3, 1) both; }
    @keyframes soc-grow { from { width: 0; } }
    .soc-note { margin: 12px 0 0; font-size: 13.5px; line-height: 20px; color: #555; }
    .soc-note b { color: #26222f; font-weight: 700; }
    @media (prefers-reduced-motion: reduce) { .soc-fill { animation: none; } }

    @media (max-width: 720px) {
        .soc-board { grid-template-columns: minmax(0, 1fr); }
        .soc-rung { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 2px 16px; padding: 15px 20px 16px; border-right: 0; border-bottom: 1px solid #ddd; }
        .soc-rung:last-child { border-bottom: 0; }
        .soc-rung-v { margin: 0; }
        .soc-rung-v .soc-n { font-size: 26px; line-height: 32px; }
        .soc-rung-m { flex-basis: 100%; margin: 2px 0 0; padding-right: 96px; }
        /* Tag aktif pindah ke kanan-bawah supaya tidak menabrak angka persen. */
        .soc-tag { top: auto; bottom: 14px; right: 20px; }
    }


    /* Kartu statistik */
    .ac-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; margin-top: 28px; }
    .ac-stats.is-1 { grid-template-columns: minmax(0, 1fr); }
    .ac-stats.is-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ac-stats.is-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    /* Dashboard Sócio: tiga kartu (pesanan, belanja 12 bulan, selesai) —
       tetap tiga kolom sampai tablet, lalu satu kolom di ponsel. */
    .ac-stats.is-socio { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    @media (max-width: 720px) { .ac-box .ac-stats.is-socio { grid-template-columns: minmax(0, 1fr); } }
    .ac-stat { padding: 18px 20px 20px; border: 1px solid #ddd; }
    .ac-stat-l { margin: 0; font-size: 13px; line-height: 18px; color: #555; }
    .ac-stat-v { margin: 6px 0 0; font-size: 22px; line-height: 30px; font-weight: 600; color: #26222f; font-variant-numeric: tabular-nums; }
    .ac-stat-v.is-xl { font-size: 40px; line-height: 48px; }
    .ac-stat-v.is-sm { font-size: 17px; line-height: 26px; }
    .ac-stat-d { margin: 6px 0 0; font-size: 13px; line-height: 19px; color: #555; }

    /* Section (header bar #fbfbfb) */
    .ac-sec { margin-top: 24px; border: 1px solid #ddd; }
    /* Tinggi dari padding, bukan angka mati: line-height 52px di dalam header
       53px membuat judul menempel ke garis atas & bawah. */
    .ac-sec-h { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 56px; padding: 14px 20px; border-bottom: 1px solid #ddd; background: #fbfbfb; }
    .ac-sec-h h2 { margin: 0; font-size: 19px; line-height: 26px; font-weight: 400; color: #26222f; }
    .ac-body { padding: 20px; }
    .ac-body .au-form { margin-top: 0; }
    .ac-empty { padding: 44px 20px; text-align: center; font-size: 15px; color: #555; }
    .ac-empty.is-cta { padding-bottom: 0; }
    .ac-empty-cta { padding: 12px 20px 44px; text-align: center; }
    .ac-box .ac-link { color: #0C6FA6; font-size: 14px; }
    .ac-box .ac-link:hover { text-decoration: underline; }

    /* Baris daftar */
    .ac-rows { margin: 0; padding: 0; list-style: none; }
    .ac-row { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 20px; border-bottom: 1px solid #ddd; }
    @media (max-width: 720px) {
        .ac-row { border: 1px solid #e5e5e5; border-radius: 10px; margin-bottom: 10px; padding: 12px; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.04); border-bottom: 0; }
        .ac-row-end { width: 100%; justify-content: flex-end; }
    }
    .ac-row:last-child { border-bottom: 0; }
    .ac-row-t { margin: 0; font-weight: 500; color: #26222f; }
    .ac-row-s { margin: 2px 0 0; font-size: 14px; line-height: 20px; color: #555; }
    .ac-row-end { display: flex; align-items: center; gap: 14px; }

    /* Chip filter */
    .ac-chips { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 16px 20px; border-bottom: 1px solid #ddd; position: relative; }
    .ac-chip { height: 36px; padding: 0 14px; border: 1px solid #ddd; border-radius: 0; background: #fff; font: 400 14px/34px 'Roboto', system-ui, sans-serif; color: #555; cursor: pointer; transition: border-color .15s, transform .2s ease, box-shadow .2s ease; }
    .ac-chip:hover { border-color: #26222f; }
    .ac-chip.is-on { border-color: #26222f; color: #26222f; font-weight: 500; box-shadow: inset 0 0 0 1px #26222f; }
    .ac-chip:active { transform: scale(0.97); }
    .ac-chip.is-on { animation: chip-pop .25s ease; }
    @keyframes chip-pop { 0% { transform: scale(1); } 50% { transform: scale(1.04); } 100% { transform: scale(1); } }

    /* Toolbar & bulk (notifikasi) */
    .ac-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 16px 20px; border-bottom: 1px solid #ddd; }
    .ac-search { position: relative; flex: 1 1 220px; min-width: 200px; }
    .ac-search svg { position: absolute; left: 13px; top: 50%; transform: translateY(-50%); color: #757575; pointer-events: none; }
    .ac-input { display: block; width: 100%; height: 40px; padding: 0 14px; border: 1px solid #ddd; border-radius: 0; background: #fff; font: 400 14px/20px 'Roboto', system-ui, sans-serif; color: #26222f; outline: 0; transition: border-color .15s; }
    .ac-input.has-icon { padding-left: 38px; }
    .ac-input:focus { border-color: #26222f; }
    .ac-input::placeholder { color: #757575; }
    select.ac-input { width: auto; cursor: pointer; }
    .ac-bulk { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 12px 20px; border-bottom: 1px solid #ddd; font-size: 14px; }
    .ac-check { display: inline-flex; align-items: center; gap: 8px; cursor: pointer; }
    .ac-check input, .ac-row input[type="checkbox"] { width: 16px; height: 16px; margin: 0; accent-color: #26222f; }
    /* Terbaca: redupkan lewat warna penuh yang lolos AA (bukan opacity —
       opacity .6 menjatuhkan kontras ke 2.85:1). Hierarki tetap dari weight. */
    .ac-row.is-read .ac-row-t { color: #757575; font-weight: 400; }
    .ac-row.is-read .ac-row-s { color: #757575; }
    .ac-row-main { display: flex; align-items: flex-start; gap: 14px; flex: 1 1 0; min-width: 0; }
    .ac-row-main input { margin-top: 4px; flex: none; }
    .ac-row-t.is-unread { font-weight: 700; }

    /* Tabel */
    .ac-table-wrap { overflow-x: auto; }
    .ac-table { width: 100%; min-width: 560px; border-collapse: collapse; }
    .ac-table th { padding: 12px 20px 12px 0; border-bottom: 1px solid #ddd; text-align: left; font-size: 14px; line-height: 20px; font-weight: 500; color: #26222f; }
    .ac-table td { padding: 14px 20px 14px 0; border-bottom: 1px solid #ddd; font-size: 15px; line-height: 22px; color: #555; }
    .ac-table th:first-child, .ac-table td:first-child { padding-left: 20px; }
    .ac-table tbody tr:last-child td { border-bottom: 0; }
    .ac-pos { color: #167A3D; font-weight: 500; }
    .ac-neg { color: #9E2B25; font-weight: 500; }

    /* Badge */
    .ac-badge { display: inline-block; padding: 3px 10px; border: 1px solid #ddd; background: #fbfbfb; font-size: 11px; line-height: 16px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #555; white-space: nowrap; }
    .ac-badge.is-ok { background: #167A3D; border-color: #167A3D; color: #fff; }
    .ac-badge.is-bad { background: #9E2B25; border-color: #9E2B25; color: #fff; }
    .ac-badge.is-wait { background: #FFF3E0; border-color: #FFF3E0; color: #725426; }

    /* Tombol */
    .ac-box .ac-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 40px; padding: 0 22px; border: 1px solid #26222f; border-radius: 8px; background: #26222f; color: #fff;
                      font: 500 14px/38px 'Roboto', system-ui, sans-serif; letter-spacing: .02em; text-transform: uppercase; cursor: pointer; transition: background .15s, border-color .15s; }
    .ac-box .ac-btn:hover { background: #3f3a4a; border-color: #3f3a4a; }
    .ac-box .ac-btn.is-ghost { background: #fff; color: #26222f; border-color: #ddd; }
    .ac-box .ac-btn.is-ghost:hover { border-color: #26222f; background: #fff; }
    /* Keadaan tidak aktif: paritas dengan gaya :disabled dunia au- input & ck-go. */
    .ac-box .ac-btn:disabled { opacity: .55; cursor: not-allowed; }
    .ac-box .ac-btn.is-danger { color: #9E2B25; border-color: rgba(158,43,37,.4); }
    .ac-box .ac-btn.is-danger:hover { border-color: #9E2B25; }
    .ac-box .ac-btn.is-sm { height: 34px; padding: 0 16px; font-size: 12px; line-height: 32px; }
    .ac-box .ac-btn.is-wa { background: #167A3D; border-color: #167A3D; }
    .ac-box .ac-btn.is-wa:hover { background: #146C36; border-color: #146C36; }
    .ac-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 18px; }
    .ac-actions.is-center { justify-content: center; }

    /* Keranjang: memakai shell akun, tapi tanpa tab akun. */
    .ac-cart-alert { margin-top: 20px; padding: 14px 18px; border: 1px solid #f3c4c4; background: #fff5f5; color: #9E2B25; font-size: 14px; line-height: 20px; }
    .ac-cart-empty { margin-top: 28px; padding: 44px 20px; border: 1px solid #ddd; }
    .ac-cart-empty .x-empty-action { display: inline-flex; align-items: center; justify-content: center; min-height: 40px; margin-top: 14px; padding: 0 18px; border: 1px solid #ddd; border-radius: 8px; background: #fff; color: #26222f; font-size: 14px; text-decoration: none; }
    .ac-cart-empty .x-empty-action:hover { border-color: #26222f; }
    .ac-cart-coin { min-height: 58px; margin-top: 24px; }
    .ac-cart-coin svg { flex: none; }
    .ac-cart-bulk { margin-top: 18px; border: 1px solid #ddd; border-bottom: 0; }
    .ac-cart-table-wrap { border: 1px solid #ddd; overflow-x: auto; }
    .ac-cart-table { width: 100%; min-width: 760px; table-layout: fixed; }

    /* Desktop: sembunyikan kartu mobile; Mobile: sembunyikan tabel */
    .ac-cart-mobile { display: none; }
    @media (max-width: 720px) {
        .ac-cart-table-wrap { display: none; }
        .ac-cart-mobile { display: block; }
    }

    /* Mobile: tabel order jadi kartu per item */
    @media (max-width: 720px) {
        .ac-od-items { border: 0; padding: 0; }
        .ac-od-table, .ac-od-table tbody, .ac-od-table tr, .ac-od-table td { display: block; width: 100%; }
        .ac-od-table thead { display: none; }
        .ac-od-table tr { border: 1px solid #e5e5e5; border-radius: 10px; margin-bottom: 12px; padding: 12px; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
        .ac-od-table td { padding: 4px 0; border: 0; height: auto; font-size: 13px; line-height: 18px; }
        .ac-od-table td::before { content: attr(data-label); display: block; font-size: 11px; line-height: 14px; font-weight: 600; color: #757575; margin-bottom: 2px; text-transform: uppercase; letter-spacing: .04em; }
        .ac-od-table td:first-child { padding: 0 0 8px; margin-bottom: 8px; border-bottom: 1px solid #f0f0f0; }
        .ac-od-thumb { width: 48px; height: 48px; }
        .ac-od-name { font-size: 14px; line-height: 20px; margin: 0 0 2px; }
        .ac-od-sub { font-size: 12px; line-height: 16px; margin: 0; }
    }

    /* Mobile: tabel keranjang jadi kartu per item */
    @media (max-width: 720px) {
        .ac-cart-table-wrap { border: 0; overflow-x: visible; }
        .ac-cart-table, .ac-cart-table tbody, .ac-cart-table tr, .ac-cart-table td { display: block; width: 100%; }
        .ac-cart-table thead { display: none; }
        .ac-cart-table tr { border: 1px solid #e5e5e5; border-radius: 10px; margin-bottom: 12px; padding: 12px; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.04); }
        .ac-cart-table td { padding: 4px 0; border: 0; height: auto; }
        .ac-cart-table .c-check { position: absolute; top: 12px; right: 12px; width: auto; padding: 0; }
        .ac-cart-table tr { position: relative; }
        .ac-cart-table td[data-label]::before { content: attr(data-label); display: block; font-size: 11px; line-height: 14px; font-weight: 600; color: #757575; margin-bottom: 2px; text-transform: uppercase; letter-spacing: .04em; }
        .ac-cart-thumb { width: 72px; height: 72px; border-radius: 6px; }
        .ac-cart-table td:nth-child(2), .ac-cart-table td:nth-child(3) { display: inline-block; vertical-align: top; width: auto; }
        .ac-cart-table td:nth-child(2) { width: 72px; margin-right: 10px; }
        .ac-cart-table td:nth-child(3) { width: calc(100% - 86px); }
        .ac-cart-table td:nth-child(4), .ac-cart-table td:nth-child(5), .ac-cart-table td:nth-child(6) { display: inline-block; vertical-align: middle; width: 33.33%; }
        .ac-cart-table tr::after { content: ''; display: block; clear: both; }
        .ac-cart-qty { width: 100%; max-width: 120px; }
        .ac-cart-sub { white-space: normal; }
        .ac-cart-lower { flex-direction: column; align-items: stretch; }
        .ac-cart-total { width: 100%; }
    }
    .ac-cart-table th { height: 50px; padding: 0 12px; background: #fbfbfb; }
    .ac-cart-table td { height: 93px; padding: 12px; vertical-align: middle; }
    .ac-cart-table .c-check { width: 44px; padding-left: 16px; }
    .ac-cart-thumb { display: block; width: 70px; height: 70px; background: #f1f1f1; }
    /* Kuota view habis: thumbnail & nama tetap tampil, tapi bukan tautan. */
    .ac-cart-thumb.is-locked, .ac-cart-name.is-locked { cursor: not-allowed; }
    .ac-cart-thumb.is-locked { opacity: .65; }
    .ac-cart-thumb img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .ac-cart-name { display: block; font-weight: 500; color: #26222f; text-decoration: none; }
    .ac-cart-name:hover { color: #0C6FA6; }
    .ac-cart-variant { margin: 2px 0 0; font-size: 14px; line-height: 20px; color: #555; }
    .ac-cart-bundle { margin: 2px 0 0; font-size: 12px; line-height: 16px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #0277BD; }
    .ac-cart-check { width: 18px; height: 18px; margin: 0; accent-color: #26222f; cursor: pointer; }
    .ac-cart-qty { display: flex; width: 118px; height: 36px; border: 1px solid #ddd; }
    .ac-cart-qty > * { height: 34px; margin: 0; padding: 0; border: 0; background: #fff; font: 400 15px/34px 'Roboto', system-ui, sans-serif; color: #26222f; text-align: center; }
    .ac-cart-qty button { width: 37px; cursor: pointer; }
    .ac-cart-qty button:hover { background: #f7f7f7; }
    .ac-cart-qty button:focus-visible, .ac-cart-qty input:focus-visible { position: relative; z-index: 1; outline: 2px solid #26222f; outline-offset: 2px; }
    .ac-cart-qty input { width: 42px; border-left: 1px solid #ddd; border-right: 1px solid #ddd; color: #555; -moz-appearance: textfield; }
    .ac-cart-qty input::-webkit-outer-spin-button, .ac-cart-qty input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
    .ac-cart-qty.is-saving { opacity: .55; }
    .ac-cart-qty.is-static { display: flex; align-items: center; justify-content: center; color: #555; }
    .ac-cart-sub { display: flex; align-items: center; justify-content: space-between; gap: 8px; white-space: nowrap; color: #555; }
    .ac-box .ac-cart-remove { display: inline-flex; flex: none; width: 32px; height: 32px; padding: 0; border: 0; border-radius: 0; background: transparent; color: #757575; cursor: pointer; }
    .ac-cart-remove:hover { color: #9E2B25; }
    .ac-cart-lower { display: flex; justify-content: flex-end; margin-top: 28px; }
    @media (max-width: 720px) {
        .ac-cart-lower { position: sticky; bottom: 0; background: #fff; padding: 12px; margin: 0 -12px; border-top: 1px solid #ddd; box-shadow: 0 -2px 8px rgba(0,0,0,.06); z-index: 10; }
        .ac-cart-total { width: 100%; }
    }

    /* Mobile card (Shopee-style) */
    .ac-cart-mcard { border: 1px solid #e5e5e5; border-radius: 10px; padding: 12px; margin-bottom: 12px; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.04); position: relative; }
    .ac-cart-mcard__check { flex: none; display: flex; align-items: flex-start; padding-top: 4px; }
    .ac-cart-mcard__head { display: flex; gap: 10px; margin-bottom: 10px; align-items: flex-start; }
    .ac-cart-mcard__head .ac-cart-thumb { width: 72px; height: 72px; flex: none; border-radius: 6px; overflow: hidden; }
    .ac-cart-mcard__info { flex: 1; min-width: 0; }
    .ac-cart-mcard__info .ac-cart-name { font-size: 14px; line-height: 20px; color: #26222f; font-weight: 500; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-bottom: 4px; }
    .ac-cart-mcard__info .ac-cart-variant { margin: 2px 0 0; font-size: 12px; line-height: 16px; color: #757575; margin-bottom: 4px; }
    .ac-cart-mcard__info .ac-cart-bundle { margin: 2px 0 0; font-size: 12px; line-height: 16px; color: #9E2B25; }
    .ac-cart-mcard__price { margin-top: 8px; font-size: 14px; line-height: 20px; font-weight: 700; color: #26222f; }
    .ac-cart-mcard__price-label { font-size: 11px; font-weight: 600; color: #757575; text-transform: uppercase; letter-spacing: .04em; margin-right: 6px; }
    .ac-cart-mcard__mid { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-top: 8px; border-top: 1px solid #f0f0f0; }
    .ac-cart-mcard__qty .ac-cart-qty { max-width: 120px; margin-top: 8px; }
    .ac-cart-mcard__foot { display: flex; align-items: center; justify-content: space-between; padding-top: 8px; margin-top: 8px; }
    .ac-cart-mcard__foot b { font-size: 15px; line-height: 20px; color: #26222f; }

    /* Detail pesanan (/profile/orders/{no_order}): tabel item + ringkasan + timeline. */
    .ac-od-items { padding: 6px 20px 16px; }
    .ac-od-sumbody { padding-top: 6px; }
    .ac-od-tlbody { padding-top: 8px; }
    .ac-od-name { margin: 0; font-weight: 600; color: #26222f; }
    .ac-od-sub { margin: 2px 0 0; font-size: 12px; line-height: 18px; color: #555; }
    .ac-od-thumb { display: block; width: 52px; height: 52px; object-fit: cover; border: 1px solid #ddd; background: #fff; }
    .ac-od-nofoto { display: flex; align-items: center; justify-content: center; width: 52px; height: 52px; border: 1px solid #ddd; background: #f7f7f7; color: #757575; font-size: 10px; }
    .ac-od-refund-del { margin-left: 3px; color: #9E2B25; }
    .ac-od-refund { margin: 2px 0 0; font-size: 12px; line-height: 18px; color: #9E2B25; }
    .ac-od-refund-old { margin: 0; font-size: 12px; line-height: 18px; color: #757575; text-decoration: line-through; }
    .ac-cart-total { width: min(520px, 100%); margin-top: 0; }
    .ac-cart-total .ac-body { padding-bottom: 24px; }
    .ac-cart-tr { display: flex; gap: 16px; padding: 14px 0; border-bottom: 1px solid #ddd; }
    .ac-cart-tr > b { flex: 0 0 34%; font-weight: 500; color: #26222f; }
    .ac-cart-tr > div { flex: 1; min-width: 0; color: #555; }
    .ac-cart-tr.is-ship p { margin: 0; }
    .ac-cart-tr.is-ship p + p { margin-top: 8px; }
    .ac-cart-tr.is-ship p.is-link { margin-top: 14px; }
    .ac-cart-tr.is-ship p strong { color: #26222f; }
    .ac-cart-tr.is-ship p.is-link a { color: #0C6FA6; }
    .ac-cart-total .ac-btn { width: 100%; margin-top: 10px; }

    /* Pratinjau bukti transfer (halaman bayar) */
    .ac-fileprev { display: flex; flex-direction: column; align-items: center; gap: 6px; margin: 12px 0 0; }
    .ac-fileprev img { max-width: 100%; max-height: 180px; border: 1px solid #ddd; border-radius: 8px; display: block; }
    .ac-fileprev .ac-filename { font-size: 12px; line-height: 18px; color: #555; max-width: 100%; overflow-wrap: anywhere; }

    /* Error & hint — kosakata ac (dahulu au-err/pay-hint) */
    .ac-err { margin: 6px 0 0; font-size: 13px; line-height: 18px; color: #9E2B25; }
    .ac-hint { margin: 6px 0 0; font-size: 12px; line-height: 18px; color: #555; }

    /* Halaman bayar */
    .ac-total { margin: 8px 0 0; font-size: 20px; line-height: 26px; font-weight: 700; color: #26222f; }
    .ac-filepick { display: flex; align-items: center; justify-content: center; gap: 8px; cursor: pointer; font-size: 15px; padding: 11px 16px; border: 1px dashed #0C6FA6; color: #0C6FA6; width: 100%; margin: 0 0 6px; background: #fff; border-radius: 8px; }
    .ac-filepick:focus-within { outline: 2px solid #26222f; outline-offset: 2px; }
    /* Input file tetap fokus-able keyboard: tersembunyi via clip, bukan display:none */
    .ac-filepick input { position: absolute; width: 1px; height: 1px; margin: 0; overflow: hidden; clip-path: inset(50%); white-space: nowrap; }
    #file-name { margin: 0 0 10px; text-align: center; font-size: 13px; color: #0C6FA6; font-weight: 500; }
    .ac-qr { width: 220px; height: 220px; object-fit: contain; border: 1px solid #ddd; background: #fff; }
    .ac-box .ac-btn.is-block { display: block; width: 100%; height: 46px; padding: 0; font-size: 15px; line-height: 44px; font-weight: 700; }
    .ac-box .ac-btn.is-loading { background: #3f3a4a; border-color: #3f3a4a; cursor: default; }
    .ac-spin { display: none; width: 15px; height: 15px; border: 2px solid rgba(255,255,255,.35); border-top-color: #fff; border-radius: 50%; animation: ac-spin .7s linear infinite; }
    .ac-btn.is-loading .ac-spin { display: inline-block; }
    @keyframes ac-spin { to { transform: rotate(360deg); } }

    /* Kode undangan */
    .ac-code { margin: 6px 0 0; font-size: 28px; line-height: 36px; font-weight: 500; letter-spacing: .16em; color: #26222f; }
    .ac-codelink { margin: 8px 0 0; font-size: 14px; line-height: 20px; color: #555; word-break: break-all; }

    /* Form (memakai .au-* dari _auth-style, disamakan dengan checkout) */
    .ac-box .au-label { font-size: 14px; line-height: 20px; font-weight: 500; letter-spacing: 0; text-transform: none; color: #26222f; margin-bottom: 8px; }
    .ac-box .au-label small { font-size: 12px; color: #757575; }
    .ac-box .au-input { height: 42px; margin-top: 0; font-size: 15px; }
    .ac-box textarea.au-input { height: auto; }
    .is-dim { opacity: .5; }
    /* Field yang masih kurang untuk gerbang profil (User::profileGaps). */
    .ac-box .au-input.is-gap { border-color: #9E2B25; box-shadow: 0 0 0 3px rgba(158,43,37,.12); }
    .ac-grid3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }

    /* Modal tour */
    .ac-modal { width: calc(100% - 32px); max-width: 560px; margin: auto; padding: 0; border: 0; background: #fff; max-height: 90vh; overflow-y: auto; }
    .ac-modal::backdrop { background: rgba(0,0,0,.5); }
    .ac-modal-body { padding: 32px; }
    .ac-modal-title { margin: 0; font-size: 22px; line-height: 28px; font-weight: 500; color: #26222f; }
    .ac-ol { margin: 18px 0 0; padding: 0; list-style: none; }
    .ac-ol li { display: flex; gap: 10px; margin-bottom: 12px; font-size: 15px; line-height: 22px; color: #555; }
    .ac-ol b { color: #26222f; font-weight: 500; }
    .ac-num { color: #555; font-weight: 700; }
    .ac-modal-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 12px; margin-top: 24px; }

    /* Paginasi */
    .ac-pager { margin-top: 24px; }
    {{-- .cgp-* pindah ke app.css (dipakai lintas halaman: katalog & search) --}}

    @media (max-width: 900px) { .ac-stats, .ac-stats.is-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ac-grid3 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 767px) {
        .ac-cart-table-wrap { overflow: visible; border: 0; }
        .ac-cart-table { min-width: 0; table-layout: auto; border-collapse: separate; border-spacing: 0 12px; }
        .ac-cart-table thead { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        .ac-cart-table tbody tr { display: grid; grid-template-columns: 28px 64px minmax(0,1fr) minmax(0,1fr); gap: 4px 10px; padding: 14px 12px; border: 1px solid #ddd; }
        .ac-cart-table td { display: block; height: auto; min-width: 0; padding: 0; border: 0; font-size: 14px; line-height: 20px; }
        .ac-cart-table td:first-child { grid-column: 1; grid-row: 1 / span 2; align-self: center; padding: 0; }
        .ac-cart-table td:nth-child(2) { grid-column: 2; grid-row: 1 / span 2; }
        .ac-cart-table td:nth-child(3) { grid-column: 3 / -1; grid-row: 1; align-self: center; padding: 0; }
        .ac-cart-table td:nth-child(4), .ac-cart-table td:nth-child(5), .ac-cart-table td:nth-child(6) { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 6px 0 0; }
        .ac-cart-table td:nth-child(4) { grid-column: 1 / 3; grid-row: 3; }
        .ac-cart-table td:nth-child(5) { grid-column: 3 / -1; grid-row: 3; }
        .ac-cart-table td:nth-child(6) { grid-column: 1 / -1; grid-row: 4; border-top: 1px solid #eee; }
        .ac-cart-table td:nth-child(4)::before, .ac-cart-table td:nth-child(5)::before, .ac-cart-table td:nth-child(6)::before { content: attr(data-label); color: #555; font-size: 12px; }
        .ac-cart-thumb { width: 64px; height: 64px; }
        .ac-cart-qty { width: 96px; height: 32px; }
        .ac-cart-qty > * { height: 30px; line-height: 30px; }
        .ac-cart-qty button { width: 31px; }
        .ac-cart-qty input { width: 32px; }
        .ac-cart-sub { flex: 1; }
        .ac-cart-lower { margin-top: 16px; }
        .ac-cart-coin { align-items: flex-start; padding: 14px 16px; height: auto; }
    }
    @media (max-width: 767px) {
        .ac-box { padding: 28px 18px 48px; }
        .ac-tabs { gap: 0 20px; }
        .ac-title { font-size: 24px; line-height: 30px; }
    }
    @media (max-width: 767px) {
        /* Tabel item detail pesanan: tumpuk jadi kartu (ala tabel cart). */
        .ac-od-items { padding: 0 12px 16px; }
        .ac-od-table { min-width: 0; border-collapse: separate; border-spacing: 0; }
        .ac-od-table thead { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
        .ac-od-table tbody tr { display: grid; grid-template-columns: 56px minmax(0,1fr) minmax(0,1fr); gap: 4px 10px; padding: 14px 0; border-bottom: 1px solid #ddd; }
        .ac-od-table tbody tr:last-child { border-bottom: 0; }
        .ac-od-table td { display: block; min-width: 0; padding: 0; border: 0; font-size: 14px; line-height: 20px; }
        .ac-od-table td:first-child { grid-column: 1; grid-row: 1; }
        .ac-od-table td:nth-child(2) { grid-column: 2 / -1; grid-row: 1; }
        .ac-od-table td:nth-child(3), .ac-od-table td:nth-child(4), .ac-od-table td:nth-child(5), .ac-od-table td:nth-child(6) { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
        .ac-od-table td:nth-child(3) { grid-column: 1 / -1; grid-row: 2; padding: 4px 0 0; }
        .ac-od-table td:nth-child(4) { grid-column: 1 / -1; grid-row: 3; }
        .ac-od-table td:nth-child(5) { grid-column: 1 / -1; grid-row: 4; margin-top: 8px; padding: 10px 0 0; border-top: 1px solid #eee; }
        .ac-od-table td:nth-child(6) { grid-column: 1 / -1; grid-row: 5; margin-top: 8px; padding: 10px 0 0; border-top: 1px solid #eee; }
        .ac-od-table td:nth-child(3)::before, .ac-od-table td:nth-child(4)::before, .ac-od-table td:nth-child(5)::before, .ac-od-table td:nth-child(6)::before { content: attr(data-label); color: #555; font-size: 12px; }
    }
    @media (max-width: 560px) {
        .ac-stats:not(.is-1), .ac-stats.is-2, .ac-stats.is-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .ac-stat { padding: 14px 12px 16px; }
        .ac-stat-v { font-size: 20px; line-height: 26px; }
        .ac-stat-v.is-xl { font-size: 28px; line-height: 34px; }
        .ac-bday { padding: 16px 18px; }
        .ac-sec-h { min-height: 52px; padding: 14px 14px; gap: 8px; }
        .ac-sec-h h2 { flex: 1 1 auto; font-size: 16px; line-height: 22px; white-space: nowrap; }
        /* 7 chip di 360px sempat tinggal 27px — huruf "H1" menempel border.
           Gap dirapatkan supaya tiap chip tetap punya ruang dalam. */
        .ci-track { gap: 5px; }
        .ci-day { padding: 10px 0; }
        .ac-sec-h > a { flex: none; white-space: nowrap; }
        /* Mobile ala WooCommerce: toolbar akun tidak boleh makan layar —
           tab nav & chip filter jadi SATU baris scroll horizontal, bukan
           lipatan 3 baris sepanjang 150px sebelum isi. Scrollbar disembunyi
           (sinyal scroll datang dari potongan baris di tepi). */
        .ac-tabs { flex-wrap: nowrap; gap: 0 18px; overflow-x: auto; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
        .ac-tabs::-webkit-scrollbar { display: none; }
        .ac-box .ac-tab { flex: none; white-space: nowrap; padding: 10px 0; font-size: 14px; line-height: 22px; }
        .ac-chips { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
        .ac-chips::-webkit-scrollbar { display: none; }
        .ac-chip { flex: none; height: 38px; line-height: 36px; padding: 0 13px; font-size: 13px; }
        .ac-tools { flex-wrap: nowrap; gap: 8px; padding: 12px 16px; }
        .ac-search { flex: 1 1 auto; min-width: 0; }
        .ac-tools select.ac-input { flex: none; width: auto; }
        .ac-input { height: 44px; }
        .ac-bulk { gap: 8px; padding: 10px 16px; }
        .ac-box .ac-btn.is-sm { height: 38px; line-height: 36px; padding: 0 12px; font-size: 13px; }
        .ac-grid3 { grid-template-columns: 1fr; }
        .ac-modal-body { padding: 24px 18px; }
        .ac-code { font-size: 20px; letter-spacing: .1em; }
        .ac-cart { padding: 28px 18px 48px; }
        .ac-cart-bulk { padding: 12px; margin-bottom: 8px; border-radius: 10px 10px 0 0; }
        .ac-cart-mobile .ac-cart-mcard:first-child { border-radius: 0 0 10px 10px; margin-top: 0; }
        .ac-cart-mobile .ac-cart-mcard { margin-bottom: 8px; }
        .ac-cart-tr { gap: 10px; }
        .ac-cart-tr > b { flex-basis: 32%; }
    }
</style>
