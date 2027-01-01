<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Office') — Mercatoria</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    {{-- Admin = dunia sans penuh: Roboto + Roboto Mono. Fraunces/IBM Plex Mono milik frontend editorial — jangan dimuat di sini. --}}
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700&family=Roboto+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="{{ asset('js/app-modal.js') }}" defer></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        /* ── DESIGN-ADMIN.md: sans penuh (Roboto), tanpa serif editorial frontend ── */
        /* Angka/kode admin = Roboto Mono (keluarga angka statistik frontend). */
        .font-mono { font-family: 'Roboto Mono', ui-monospace, monospace !important; }
        .font-display { font-family: 'Roboto', ui-sans-serif, system-ui, sans-serif !important; letter-spacing: -0.01em; }
        /* Roboto = satu keluarga huruf seluruh situs (keputusan pemilik 28 Nov 2026). */
        body.font-sans { font-family: 'Roboto', ui-sans-serif, system-ui, sans-serif; }

        /* ── Skin modern admin (kalibrasi Devault/Inspora/Saaspo, 30 Nov 2026) ──
           Tombol pill + judul tracking rapat + hover kartu halus.
           Input, tabel & dropdown sengaja tetap radius 8px: area padat data
           butuh kotak yang tenang; pill khusus untuk elemen aksi. */
        main h1 { letter-spacing: -0.02em; }

        /* Tombol jadi pill — meng-override inline border-radius:8px/6px di semua halaman
           (8px = tombol utama, 6px = aksi kecil di baris tabel) */
        main button[style*="border-radius:8px"], main button[style*="border-radius:6px"] { border-radius: 9999px !important; }
        main a[style*="border-radius:8px"][style*="padding"],
        main a[style*="border-radius:6px"][style*="padding"] { border-radius: 9999px !important; }
        /* Label pilih-file (bukan frame upload: frame dashed tidak punya text-align:center) */
        main label[style*="border-radius:8px"][style*="text-align:center"][style*="cursor:pointer"] { border-radius: 9999px !important; }
        main button.rounded-lg, main button.rounded-md { border-radius: 9999px; }

        /* Ikon aksi di topbar jadi bulat penuh */
        header button.rounded-lg, header a.rounded-lg, header summary.rounded-lg { border-radius: 9999px; }

        /* Pagination admin (.admin-pager, vendor/pagination/admin-pager):
           ringkasan kiri, kontrol tersegmentasi kanan — pil mono 32px, gap
           halus, ellipsis gak berbingkai. Dipakai semua index admin. */
        .admin-pager {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px 16px;
        }
        .admin-pager__summary {
            font-family: 'Roboto Mono', ui-monospace, monospace;
            font-size: 12px;
            color: #757575;
        }
        .admin-pager__summary strong { font-weight: 600; color: #26222f; }
        .admin-pager__nav {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .admin-pager__btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            border: 1px solid #ddd;
            border-radius: 9999px;
            background: #fff;
            font-family: 'Roboto Mono', ui-monospace, monospace;
            font-size: 12.5px;
            line-height: 1;
            color: #555;
        }
        a.admin-pager__btn:hover {
            background: #F9FAFB;
            border-color: #757575;
            color: #26222f;
        }
        .admin-pager__btn[aria-current='page'] {
            background: #26222f;
            border-color: #26222f;
            color: #fff;
            font-weight: 600;
        }
        .admin-pager__btn[aria-disabled='true'] {
            color: #ccc;
            border-color: #eee;
            pointer-events: none;
        }
        .admin-pager__btn--icon svg { display: block; }
        .admin-pager__gap {
            min-width: 16px;
            text-align: center;
            font-family: 'Roboto Mono', ui-monospace, monospace;
            font-size: 12.5px;
            color: #b3b3b3;
        }
        a.admin-pager__btn:focus-visible {
            outline: none;
            box-shadow: 0 0 0 2px rgba(38,34,47,0.18);
        }

        /* Kartu: bayangan menguat halus saat hover (tanpa lift — kontainer form ikut
           terangkat itu berisik di area padat data) */
        main .ord-card,
        main div[class*="rounded-2xl"][class*="bg-white"],
        main div[style*="border-radius:16px"][style*="box-shadow"] {
            transition: box-shadow .18s ease;
        }
        main .ord-card:hover,
        main div[class*="rounded-2xl"][class*="bg-white"]:hover,
        main div[style*="border-radius:16px"][style*="box-shadow"]:hover {
            box-shadow: 0 4px 14px rgba(38, 34, 47, 0.10) !important;
        }

        /* Tabel data: row hover konsisten (PowerPixel) */
        table tbody tr[data-row] { transition: background-color 0.12s ease; }
        table tbody tr[data-row]:hover { background: #F9FAFB; }
        table tbody tr[data-row]:hover td { background: transparent; }
        table.data-table tbody tr:hover { background: #F9FAFB; }

        /* ── Form style global ── */
        input[type="checkbox"], input[type="radio"] { accent-color: #26222f; }
        input[type="text"], input[type="number"], input[type="email"], input[type="password"],
        input[type="date"], select, textarea {
            border-color: #ddd;
        }
        input[type="text"]:focus, input[type="number"]:focus, input[type="email"]:focus,
        input[type="password"]:focus, input[type="date"]:focus, select:focus, textarea:focus {
            border-color: #26222f;
            box-shadow: 0 0 0 2px rgba(38,34,47,0.12);
            outline: none;
        }

        /* Item aktif = "lembar" putih dari dunia konten, bukan ink di atas ink
           (dua gelap yang kontrasnya nyaris nol). */
        .nav-link-active {
            background: #fff !important;
            color: #1E1E2D !important;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(16,24,40,0.18);
        }

        /* ── Sidebar spec (final) ── */
        .nav-section-label {
            font-size: 11px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #9CA3AF;
            margin: 24px 0 8px 12px;
        }
        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 14px;
            color: #9CA3AF;
            transition: background-color 0.15s ease, color 0.15s ease;
        }
        .nav-link:hover { background: rgba(255,255,255,0.07); color: #fff; }
        .nav-link:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
        .nav-link i { font-size: 18px; flex-shrink: 0; }

        /* ── BRAND (mark + wordmark; word menyusut saat collapse via .nav-text) ── */
        .brand-mark {
            width: 28px; height: 28px; flex: 0 0 auto;
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 8px; background: #fff; color: #1E1E2D;
            font-family: 'Roboto', sans-serif; font-size: 14px; font-weight: 800; line-height: 1;
        }
        .brand-word {
            font-family: 'Roboto', sans-serif;
            font-size: 14.5px;
            font-weight: 700;
            color: #fff;
            letter-spacing: 0.07em;
            line-height: 1;
        }

        .sidebar-bottom { margin-top: auto; border-top: 1px solid #2D2D3F; padding-top: 16px; }

        /* ── Scrollbar tipis bertema (tabel overflow-x di mobile ikut rapi) ── */
        * { scrollbar-width: thin; scrollbar-color: #d5d5dc transparent; }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-thumb { background: #d5d5dc; border-radius: 9999px; }
        ::-webkit-scrollbar-track { background: transparent; }

        /* Sembunyikan scrollbar bawaan di sidebar tapi tetap bisa di-scroll */
        #sidebar-nav::-webkit-scrollbar { display: none; }
        #sidebar-nav { -ms-overflow-style: none; scrollbar-width: none; }

        /* ── SIDEBAR ── */
        #sidebar-desktop {
            width: 256px !important;
            min-width: 256px !important;
            overflow: hidden;
            transition: width 0.25s ease, min-width 0.25s ease;
        }
        #sidebar-desktop .nav-text {
            transition: opacity 0.15s ease;
            white-space: nowrap;
        }
        #sidebar-desktop .nav-section-label {
            overflow: hidden; white-space: nowrap;
        }
        #sidebar-desktop .sidebar-brand-full { display: block; }
        #sidebar-desktop .sidebar-brand-mini { display: none; }

        /* ── COLLAPSED ── */
        #sidebar-desktop.collapsed {
            width: 68px !important;
            min-width: 68px !important;
        }
        #sidebar-desktop.collapsed .nav-text { opacity: 0; width: 0; overflow: hidden; }
        #sidebar-desktop.collapsed .nav-section-label {
            opacity: 0; height: 12px; padding-top: 0; padding-bottom: 0;
        }
        #sidebar-desktop.collapsed .nav-link {
            justify-content: center;
            gap: 0 !important;
            padding-left: 0 !important; padding-right: 0 !important;
        }
        #sidebar-desktop.collapsed .nav-link i { margin: 0 !important; }
        #sidebar-desktop.collapsed .brand-mark { margin: 0 auto; }

        /* Tooltip collapsed */
        #sidebar-desktop.collapsed .nav-link { position: relative; }
        #sidebar-desktop.collapsed .nav-link:hover .nav-text {
            opacity: 1; width: auto; gap: 0;
            position: absolute; left: calc(100% + 8px); top: 50%; transform: translateY(-50%);
            background: #2A2A3D; color: #fff; padding: 5px 14px;
            border-radius: 6px; font-size: 12px; z-index: 60;
            box-shadow: 0 4px 16px rgba(0,0,0,0.25);
            pointer-events: none;
        }

        /* ── MOBILE ── */
        #sidebar-overlay { display: none; }
        #sidebar-overlay.active { display: block; }
        @media (max-width: 1023px) {
            #sidebar-desktop {
                position: fixed; left: -280px; top: 0; bottom: 0; z-index: 50;
                width: 280px !important; min-width: 280px !important;
                transition: left 0.25s ease;
                height: 100vh !important;
            }
            #sidebar-desktop.open { left: 0; }
            #sidebar-overlay.active {
                display: block; position: fixed; inset: 0;
                background: rgba(0,0,0,0.4); z-index: 40;
            }
            #sidebar-desktop .nav-text {
                opacity: 1 !important; width: auto !important;
                position: static !important; background: none !important;
                padding: 0 !important; box-shadow: none !important;
                transform: none !important;
            }
            #sidebar-desktop .nav-section-label {
                opacity: 1 !important; height: auto !important;
            }
            #sidebar-desktop .nav-link {
                justify-content: flex-start !important;
                gap: 12px !important;
                padding-left: 12px !important; padding-right: 12px !important;
            }
            #sidebar-desktop .brand-word { opacity: 1 !important; width: auto !important; }
        }
    </style>
    <x-ga4 />
</head>
<body class="min-h-screen bg-[#F8F9FA] font-sans text-[#26222f] antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-[70] focus:rounded-lg focus:bg-[#26222f] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Langsung ke konten
    </a>
    <div class="flex min-h-screen w-full">

        <div id="sidebar-overlay" onclick="toggleSidebar()"></div>

        {{-- ═══════════════════════════════════════ --}}
        {{-- SIDEBAR                                  --}}
        {{-- ═══════════════════════════════════════ --}}
        <aside id="sidebar-desktop" class="flex h-screen sticky top-0 shrink-0 flex-col text-white" style="background-color:#1E1E2D;">

            {{-- Brand: mark selalu tampil, wordmark menyusut saat collapse --}}
            <div class="px-5 flex items-center justify-between shrink-0 h-[72px] border-b border-[#2D2D3F]/50">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="brand-mark" aria-hidden="true">M</span>
                    <span class="nav-text brand-word">MERCATORIA</span>
                </div>
                <button onclick="toggleSidebar()"
                        class="shrink-0 rounded-lg p-1.5 text-white/50 hover:bg-white/10 hover:text-white lg:hidden"
                        title="Tutup">
                    <i class="bi bi-chevron-left" style="font-size:1.15rem;"></i>
                </button>
            </div>

            {{-- Nav --}}
            <nav id="sidebar-nav" class="flex-1 overflow-y-auto px-4 pb-4 mt-4">
                @php
                    $currentRoute = request()->route()?->getName() ?? '';
                    $isActive = fn($prefix) => str_starts_with($currentRoute, $prefix) ? 'nav-link-active' : '';
                @endphp

                @php $navItems = [
                        ['__SECTION__','','Dashboard'],
                        ['office.dashboard','bi-speedometer2','Dashboard','office.dashboard'],
                        ['office.reports.index','bi-bar-chart','Laporan','office.reports'],
                    
                        ['__SECTION__','','Log Sistem'],
                        ['office.activity-logs','bi-activity','Log Aktivitas','office.activity-logs'],
                        ['office.auth-logs','bi-shield-lock','Log Autentikasi','office.auth-logs'],
                        ['office.admin-logs','bi-person-gear','Log Admin','office.admin-logs'],
                    
                        ['__SECTION__','','Produk'],
                        ['office.products.index','bi-box-seam','Semua Produk','office.products'],
                        ['office.merch-categories.index','bi-grid','Kategori Merch','office.merch-categories'],
                        ['office.games.index','bi-controller','Game','office.games'],
                        ['office.developers.index','bi-buildings','Developer','office.developers'],
                        ['office.tags.index','bi-tags','Tag','office.tags'],
                    
                        ['__SECTION__','','Toko'],
                        ['office.stores.index','bi-shop','Daftar Toko','office.stores'],
                    
                        ['__SECTION__','','Transaksi'],
                        ['office.orders.index','bi-receipt','Pesanan','office.orders'],
                        ['office.progress-item.index','bi-list-check','Progress Item','office.progress-item'],
                        ['office.payments.index','bi-credit-card','Verifikasi Pembayaran','office.payments'],
                        ['office.refunds.index','bi-arrow-counterclockwise','Pengembalian Dana','office.refunds'],

                        ['__SECTION__', '', 'Promosi'],
                        ['office.vouchers.index', 'bi-ticket-perforated', 'Voucher', 'office.vouchers'],
                        ['office.cart-abandonments.index', 'bi-cart-x', 'Keranjang Ditinggalkan', 'office.cart-abandonments'],
                        ['office.crm.index', 'bi-envelope-heart', 'CRM Pelanggan', 'office.crm'],
                    
                        ['__SECTION__','','Pengguna'],
                        ['office.users.index','bi-people','Pengguna','office.users'],
                        ['office.customers.rank','bi-trophy','Peringkat Pelanggan','office.customers'],
                        ['office.reseller.index','bi-person','Reseller','office.reseller'],
                        ['office.spammers.index','bi-shield-exclamation','Spammer','office.spammers'],
                    
                        ['__SECTION__','','Konten'],
                        ['office.hero-slides.index','bi-image','Banner Slider','office.hero-slides'],
                        ['office.pages.index','bi-file-text','Halaman','office.pages'],
                        ['office.preorder.index','bi-layout-text-window-reverse','Pre-order Builder','office.preorder'],
                    
                        ['__SECTION__','','Pengaturan'],
                        ['office.email-templates.index','bi-envelope-paper','Template Email','office.email-templates'],
                        ['office.payment-methods.index','bi-wallet2','Metode Pembayaran','office.payment-methods'],
                        ['office.document-design.index','bi-palette','Desain Dokumen','office.document-design'],
                ]; @endphp

                @foreach ($navItems as $item)
                    @if ($item[0] === '__SECTION__')
                        <p class="nav-section-label">{{ $item[2] }}</p>
                    @else
                        <a href="{{ route($item[0]) }}"
                           class="nav-link {{ $isActive($item[3]) }}">
                            <i class="bi {{ $item[1] }}"></i>
                            <span class="nav-text">{{ $item[2] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>

            {{-- Bottom: Pengaturan Sistem tersemat. Logout cukup di topbar (identity cluster) --}}
            <div class="sidebar-bottom px-4 pb-4 shrink-0">
                <a href="{{ route('office.settings.index') }}" class="nav-link {{ $isActive('office.settings') }}">
                    <i class="bi bi-gear"></i>
                    <span class="nav-text">Pengaturan Sistem</span>
                </a>
            </div>
            <script>
                // Simpan & pulihkan scrollTop sidebar sebelum paint.
                (function () {
                    var nav = document.getElementById('sidebar-nav');
                    if (!nav) return;
                    var key = 'admin-sidebar-scroll';
                    try {
                        var saved = parseInt(sessionStorage.getItem(key), 10);
                        if (!isNaN(saved)) nav.scrollTop = saved;
                    } catch (e) {}

                    var active = nav.querySelector('.nav-link-active');
                    if (active) {
                        var top = active.offsetTop - nav.offsetTop;
                        var visible = top >= nav.scrollTop && (top + active.offsetHeight) <= (nav.scrollTop + nav.clientHeight);
                        if (!visible) {
                            nav.scrollTop = Math.max(0, top - (nav.clientHeight - active.offsetHeight) / 2);
                        }
                    }

                    function save() {
                        try { sessionStorage.setItem(key, String(nav.scrollTop)); } catch (e) {}
                    }
                    save();
                    nav.addEventListener('scroll', save, { passive: true });
                    window.addEventListener('pagehide', save);
                })();
            </script>
        </aside>

        {{-- ═══════════════════════════════════════ --}}
        {{-- MAIN                                     --}}
        {{-- ═══════════════════════════════════════ --}}
        <div class="flex flex-1 flex-col min-w-0">

            {{-- ═══ TOPBAR (Sticky) ═══ --}}
            <header class="sticky top-0 z-40 flex h-16 shrink-0 items-center justify-between gap-3 border-b border-[#ddd] bg-white px-4 lg:px-8">

                {{-- Left --}}
                <div class="flex items-center gap-2">
                    {{-- Mobile hamburger --}}
                    <button onclick="toggleSidebar()"
                            class="lg:hidden shrink-0 rounded-lg p-2 text-[#555] hover:bg-[#F9FAFB] hover:text-[#26222f]">
                        <i class="bi bi-list" style="font-size:1.35rem;"></i>
                    </button>

                    {{-- Desktop collapse toggle --}}
                    <button onclick="toggleSidebarDesktop()"
                            class="hidden shrink-0 rounded-lg p-2 text-[#757575] transition-colors hover:bg-[#F9FAFB] hover:text-[#26222f] lg:flex"
                            title="Buka/tutup sidebar">
                        <i class="bi bi-layout-sidebar-inset" style="font-size:1.25rem;"></i>
                    </button>

                    {{-- Breadcrumb: seksi induk sebenarnya dari $navItems (didefinisikan di sidebar) --}}
                    @php
                        $crumbTitle = trim($__env->yieldContent('title')) ?: 'Office';
                        $crumbSection = null;
                        $lastSectionLabel = null;
                        foreach ($navItems as $item) {
                            if ($item[0] === '__SECTION__') { $lastSectionLabel = $item[2]; continue; }
                            if ($crumbSection === null && str_starts_with($currentRoute, $item[3])) {
                                $crumbSection = $lastSectionLabel;
                            }
                        }
                        if ($crumbSection === null && str_starts_with($currentRoute, 'office.settings')) {
                            $crumbSection = 'Pengaturan';
                        }
                        $showCrumbSection = $crumbSection !== null
                            && mb_strtolower($crumbSection) !== mb_strtolower($crumbTitle);
                    @endphp
                    <div class="hidden items-center gap-2 text-[13px] sm:flex">
                        @if ($showCrumbSection)
                            <span class="text-[#757575]">{{ $crumbSection }}</span>
                            <span class="text-[#757575]" aria-hidden="true">/</span>
                        @endif
                        <span class="font-semibold text-[#26222f]">{{ $crumbTitle }}</span>
                    </div>

                    {{-- Search --}}
                    @if (\Illuminate\Support\Facades\Route::has('office.search'))
                        <div class="relative ml-2" id="admin-search">
                            <div class="relative">
                                <i class="bi bi-search absolute left-3 top-1/2 -translate-y-1/2 text-[#757575]" style="font-size:0.85rem;"></i>
                                       <input type="text" id="admin-search-input" placeholder="Cari produk, pesanan, pengguna…"
                                       class="w-36 rounded-lg border border-[#ddd] bg-[#F9FAFB] py-2 pl-9 pr-3 text-sm text-[#26222f] placeholder:text-[#757575] focus:bg-white focus:border-[#26222f] focus:outline-none focus:ring-2 focus:ring-[#26222f]/15 sm:w-52 lg:w-64">
                            </div>
                            <div id="admin-search-results" class="absolute left-0 top-full z-30 mt-1.5 hidden w-72 rounded-xl border border-[#ddd] bg-white shadow-lg"></div>
                        </div>
                    @endif
                </div>

                {{-- Right --}}
                <div class="flex shrink-0 items-center gap-1.5">

                    {{-- Email Kill-Switch Pill --}}
                    @php($emailPaused = !empty($customerEmailsPaused))
                    @if($emailPaused)
                        @php($emailStopReason = trim((string) setting('email_stop_reason', '')))
                        <div class="flex shrink-0 items-center gap-1.5 rounded-full border border-[#9E2B25]/30 bg-[#FFF5F5] px-2.5 py-1" @if($emailStopReason) title="{{ $emailStopReason }}" @endif>
                            <i class="bi bi-megaphone-fill text-[#9E2B25]" style="font-size:0.8rem;"></i>
                            <span class="hidden font-mono text-[9px] font-semibold uppercase tracking-[0.12em] text-[#9E2B25] sm:inline" @if($emailStopReason) title="{{ $emailStopReason }}" @endif>
                                Email Pelanggan: OFF
                            </span>
                            <span class="rounded-full bg-[#92400E] px-1.5 py-0.5 text-[8px] font-bold uppercase tracking-wider text-white">
                                Mode Testing
                            </span>
                            @if(Route::has('office.settings.update'))
                                <form method="POST" action="{{ route('office.settings.update') }}" class="inline ms-1">
                                    @csrf
                                    <input type="hidden" name="settings[pause_customer_emails]" value="0">
                                    <button type="submit"
                                            class="rounded-full bg-[#9E2B25] px-2 py-0.5 text-[9px] font-semibold text-white transition-colors hover:bg-[#C62828] whitespace-nowrap">
                                        Aktifkan Kembali
                                    </button>
                                </form>
                            @endif
                        </div>
                    @endif

                    {{-- Bell --}}
                    @if (\Illuminate\Support\Facades\Route::has('office.notifications.read-all'))
                        <details class="relative shrink-0" id="admin-bell">
                            <summary class="flex cursor-pointer list-none items-center rounded-lg p-2 text-[#555] transition-colors hover:bg-[#F9FAFB] hover:text-[#26222f]" aria-label="Notifikasi">
                                <i class="bi bi-bell" style="font-size:1.15rem;"></i>
                                @if (!empty($adminBellUnreadCount) && $adminBellUnreadCount > 0)
                                    <span class="absolute -right-0.5 -top-0.5 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-[#9E2B25] px-1 text-[9px] font-semibold text-white">
                                        {{ $adminBellUnreadCount > 99 ? '99+' : $adminBellUnreadCount }}
                                    </span>
                                @endif
                            </summary>
                            <div class="absolute right-0 top-full z-30 mt-1.5 w-80 rounded-xl border border-[#ddd] bg-white shadow-lg">
                                <div class="flex items-center justify-between border-b border-[#ddd] px-4 py-2.5">
                                    <p class="font-mono text-[10px] uppercase tracking-[0.14em] text-[#757575]">Notifikasi</p>
                                    <form method="POST" action="{{ route('office.notifications.read-all') }}">
                                        @csrf
                                        <button class="text-xs font-medium text-[#0C6FA6] hover:underline">Tandai semua dibaca</button>
                                    </form>
                                </div>
                                <ul class="max-h-72 overflow-y-auto">
                                    @forelse ($adminBellNotifications ?? [] as $notif)
                                        <li class="border-b border-[#ddd] px-4 py-2.5 text-sm transition-colors hover:bg-[#F9FAFB] {{ ($notif->is_read ?? false) ? 'opacity-60' : '' }}">
                                            @php($bellUrl = filled($notif->target_url ?? null) ? $notif->target_url : null)
                                            <p class="{{ ($notif->is_read ?? false) ? '' : 'font-semibold' }} text-[#26222f]">
                                                @if ($bellUrl)
                                                    <a href="{{ $bellUrl }}" class="hover:underline"
                                                       onclick="window.mtGa4 && mtGa4('admin_notification_clicked', { title: @js($notif->title ?? '') });"
                                                       @click="$el.closest('details')?.removeAttribute('open')">
                                                        {{ $notif->title ?? $notif->message ?? '-' }}
                                                    </a>
                                                @else
                                                    {{ $notif->title ?? $notif->message ?? '-' }}
                                                @endif
                                            </p>
                                            <p class="mt-0.5 font-mono text-[10px] uppercase tracking-[0.1em] text-[#757575]">
                                                {{ isset($notif->created_at) ? $notif->created_at->diffForHumans() : '' }}
                                            </p>
                                        </li>
                                    @empty
                                        <li class="px-4 py-6 text-center text-sm text-[#757575]">Belum ada notifikasi.</li>
                                    @endforelse
                                </ul>
                            </div>
                        </details>
                    @endif

                    {{-- Frontend --}}
                    <a href="/" class="hidden sm:inline-flex shrink-0 rounded-lg p-2 text-[#555] transition-colors hover:bg-[#F9FAFB] hover:text-[#26222f]" title="Lihat Frontend">
                        <i class="bi bi-globe2" style="font-size:1.15rem;"></i>
                    </a>

                    {{-- Divider --}}
                    <div class="mx-1 h-6 w-px bg-[#ddd]"></div>

                    {{-- User --}}
                    <div class="flex items-center gap-2.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#1E1E2D]">
                            <span class="text-xs font-bold text-white">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                        </div>

                        <div class="hidden leading-tight sm:block">
                            <p class="max-w-[130px] truncate text-[13px] font-semibold text-[#26222f]">
                                {{ auth()->user()->name ?? 'Admin' }}
                            </p>
                            <p class="text-[10px] text-[#757575]">Admin</p>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="shrink-0 ml-1">
                            @csrf
                            <button type="submit"
                                    class="flex h-8 w-8 items-center justify-center rounded-lg text-[#757575] transition-colors hover:bg-[#FFF5F5] hover:text-[#9E2B25]"
                                    title="Keluar">
                                <i class="bi bi-box-arrow-right" style="font-size:1.15rem;"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            {{-- ═══ MAIN CONTENT ═══ --}}
            <main id="main-content" class="flex-1">
                @if (session('status') || session('error'))
                    <div class="px-4 pt-4 sm:px-6 lg:px-8">
                        @if (session('status'))
                            <div class="flex items-center gap-2 rounded-xl border border-[#A8D5B9] bg-[#E8F5E9] px-4 py-3 text-sm text-[#167A3D]">
                                <i class="bi bi-check-circle" style="font-size:1rem;"></i>
                                {{ session('status') }}
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="flex items-center gap-2 rounded-xl border border-[#F3C4C4] bg-[#FFF5F5] px-4 py-3 text-sm text-[#9E2B25]">
                                <i class="bi bi-exclamation-circle" style="font-size:1rem;"></i>
                                {{ session('error') }}
                            </div>
                        @endif
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- PRD 30: modal konfirmasi global (pengganti confirm() browser) --}}
    <x-admin.confirm-modal />

    {{-- ═══ SCRIPTS ═══ --}}
    <script>
        // Mobile drawer
        function toggleSidebar() {
            document.getElementById('sidebar-desktop').classList.toggle('open');
            document.getElementById('sidebar-overlay').classList.toggle('active');
        }

        // Desktop collapse
        function toggleSidebarDesktop() {
            var el = document.getElementById('sidebar-desktop');
            if (!el) return;
            el.classList.toggle('collapsed');
            try { localStorage.setItem('sidebar-collapsed', el.classList.contains('collapsed') ? '1' : '0'); } catch(e) {}
        }

        // Restore state
        (function () {
            try {
                if (localStorage.getItem('sidebar-collapsed') === '1') {
                    document.getElementById('sidebar-desktop').classList.add('collapsed');
                }
            } catch(e) {}
        })();
    </script>

    {{-- Search JS --}}
    @if (\Illuminate\Support\Facades\Route::has('office.search'))
    <script>
        (function () {
            var input = document.getElementById('admin-search-input');
            var box = document.getElementById('admin-search-results');
            if (!input || !box) return;
            var t;
            input.addEventListener('input', function () {
                clearTimeout(t);
                var q = input.value.trim();
                if (q.length < 2) { box.classList.add('hidden'); box.innerHTML = ''; return; }
                t = setTimeout(function () {
                    fetch('{{ route("office.search") }}?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json(); })
                        .then(function (d) {
                            var html = '';
                            // Data user (name/email) dianggap untrusted: escape
                            // setiap interpolasi sebelum masuk innerHTML.
                            function escHtml(s) {
                                return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                                    return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                                });
                            }
                            function sec(label, items, render) {
                                if (!items || !items.length) return;
                                html += '<p class="px-3 py-1.5 font-mono text-[10px] uppercase tracking-[0.14em] text-[#757575]">' + label + '</p>';
                                items.forEach(function (x) { html += render(x); });
                            }
                            sec('Produk', d.products, function (x) {
                                return '<a href="' + escHtml(x.url) + '" class="block px-3 py-1.5 text-sm text-[#26222f] hover:bg-[#F9FAFB]">' + escHtml(x.title || '') + '</a>';
                            });
                            sec('Pesanan', d.orders, function (x) {
                                return '<a href="' + escHtml(x.url) + '" class="block px-3 py-1.5 text-sm text-[#26222f] hover:bg-[#F9FAFB]">' + escHtml(x.title || '') + '</a>';
                            });
                            sec('Pengguna', d.users, function (x) {
                                return '<a href="' + escHtml(x.url) + '" class="block px-3 py-1.5 text-sm text-[#26222f] hover:bg-[#F9FAFB]">' + escHtml(x.title || '') + '</a>';
                            });
                            if (!html) html = '<p class="px-3 py-4 text-center text-sm text-[#757575]">Tidak ada hasil.</p>';
                            box.innerHTML = html;
                            box.classList.remove('hidden');
                        })
                        .catch(function () { box.classList.add('hidden'); });
                }, 250);
            });
            document.addEventListener('click', function (e) {
                if (!e.target.closest('#admin-search')) box.classList.add('hidden');
            });
        })();
    </script>
    @endif

    {{-- Doherty threshold: feedback segera saat form submit --}}
    <script>
        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!form || form.tagName !== 'FORM') return;
            var btn = form.querySelector('button[type="submit"], input[type="submit"]');
            if (!btn || btn.disabled) return;
            // Jangan disable kalau form tidak valid (HTML5 validation) — biar user bisa perbaiki.
            if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;
            btn.disabled = true;
            btn.setAttribute('aria-busy', 'true');
            var origText = btn.textContent.trim();
            btn.dataset.origText = origText;
            btn.innerHTML = '<span class="inline-flex items-center gap-1.5"><svg class="animate-spin h-4 w-4" viewBox="0 0 24 24" fill="none"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> Sedang diproses...</span>';
            setTimeout(function () {
                if (btn.disabled) {
                    btn.disabled = false;
                    btn.removeAttribute('aria-busy');
                    btn.textContent = btn.dataset.origText || origText;
                }
            }, 3000);
        });
    </script>
</body>
</html>