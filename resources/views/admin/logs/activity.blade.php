@extends('admin.layouts.admin')

@section('title', 'Log Sistem')

@section('content')
    <style>
        .lg-export { display:inline-flex; align-items:center; gap:8px; height:38px; padding:0 16px; background:#26222f; color:#fff;
                     border:1px solid #26222f; border-radius: 9999px; font-size:14px; font-weight:600; text-decoration:none; }
        .lg-export:hover { background:#3F3A4A; border-color:#3F3A4A; }
        .lg-page { display:inline-flex; align-items:center; height:36px; padding:0 16px; border:1px solid #ddd; border-radius: 9999px;
                   background:#fff; color:#555; font-size:13px; font-weight:500; text-decoration:none; }
        .lg-page:hover { background:#F9FAFB; border-color:#757575; }
        .lg-page.is-disabled { color:#ddd; background:#fff; pointer-events:none; }
    </style>
@php
    $routeName = request()->route()->getName();
    $currentTab = match(true) {
        str_contains($routeName, 'activity') => 'activity-logs',
        str_contains($routeName, 'auth')     => 'auth-logs',
        default                              => 'admin-logs',
    };
    $tabRoutes = [
        'activity-logs' => 'office.activity-logs',
        'auth-logs'     => 'office.auth-logs',
        'admin-logs'    => 'office.admin-logs',
    ];
    $currentRoute = $tabRoutes[$currentTab] ?? 'office.admin-logs';

    $actionLabels = [
        'view_home' => ['label' => 'Lihat Beranda', 'icon' => 'house', 'color' => 'blue'],
        'view_page' => ['label' => 'Lihat Halaman', 'icon' => 'file-text', 'color' => 'blue'],
        'view_catalog' => ['label' => 'Lihat Katalog', 'icon' => 'grid', 'color' => 'blue'],
        'view_product' => ['label' => 'Lihat Produk', 'icon' => 'eye', 'color' => 'blue'],
        'search' => ['label' => 'Pencarian', 'icon' => 'search', 'color' => 'green'],
        'filter' => ['label' => 'Filter Produk', 'icon' => 'funnel', 'color' => 'green'],
        'add_to_cart' => ['label' => 'Tambah ke Keranjang', 'icon' => 'cart-plus', 'color' => 'blue'],
        'remove_from_cart' => ['label' => 'Hapus dari Keranjang', 'icon' => 'cart-dash', 'color' => 'gray'],
        'begin_checkout' => ['label' => 'Mulai Checkout', 'icon' => 'wallet2', 'color' => 'blue'],
        'freeze_price' => ['label' => 'Bekukan Harga', 'icon' => 'snow', 'color' => 'blue'],
        'order_created' => ['label' => 'Buat Pesanan', 'icon' => 'bag-check', 'color' => 'green'],
        'use_coin' => ['label' => 'Pakai Koin', 'icon' => 'coin', 'color' => 'amber'],
        'use_voucher' => ['label' => 'Pakai Voucher', 'icon' => 'ticket-perforated', 'color' => 'amber'],
        'share_product' => ['label' => 'Bagikan Produk', 'icon' => 'share', 'color' => 'blue'],
        'click_referral' => ['label' => 'Klik Link Referral', 'icon' => 'link-45deg', 'color' => 'blue'],
        'view_wallet' => ['label' => 'Lihat Dompet', 'icon' => 'wallet', 'color' => 'blue'],
        'view_koin' => ['label' => 'Lihat Koin', 'icon' => 'coin', 'color' => 'blue'],
        'view_undang' => ['label' => 'Lihat Undang Teman', 'icon' => 'person-plus', 'color' => 'blue'],
        'edit_profile' => ['label' => 'Ubah Profil', 'icon' => 'person-gear', 'color' => 'blue'],
        'change_password' => ['label' => 'Ganti Kata Sandi', 'icon' => 'key', 'color' => 'blue'],
        'upload_payment_proof' => ['label' => 'Unggah Bukti Bayar', 'icon' => 'upload', 'color' => 'blue'],
        'download_invoice' => ['label' => 'Unduh Invoice', 'icon' => 'download', 'color' => 'gray'],
        'receive_note' => ['label' => 'Terima Catatan', 'icon' => 'chat-left-text', 'color' => 'blue'],
        'state_changed' => ['label' => 'Status Berubah', 'icon' => 'arrow-repeat', 'color' => 'amber'],
        'unblocked' => ['label' => 'Kunci Dibuka', 'icon' => 'unlock', 'color' => 'green'],
        'view_counter_reset' => ['label' => 'Kuota Direset', 'icon' => 'arrow-counterclockwise', 'color' => 'amber'],
        'snapshot_created' => ['label' => 'Snapshot Dibuat', 'icon' => 'camera', 'color' => 'blue'],
        'spammer_blocked' => ['label' => 'Spammer Diblokir', 'icon' => 'shield-exclamation', 'color' => 'red'],
        'bot_crawler' => ['label' => 'Bot Terdeteksi', 'icon' => 'robot', 'color' => 'amber'],
    ];

    $colorMap = [
        'green' => 'background:#E8F5E9;color:#167A3D;',
        'red'   => 'background:#FFF5F5;color:#9E2B25;',
        'amber' => 'background:#FEF3C7;color:#92400E;',
        'blue'  => 'background:#E8F5FA;color:#0C6FA6;',
        'gray'  => 'background:#F9FAFB;color:#555;',
    ];
@endphp

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Log Sistem</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Retensi otomatis 30 hari — Cron 03:00 WIB.</p>
        </div>
        @if(Route::has('office.logs.export'))
            <a href="{{ route('office.logs.export', ['tab' => $currentTab]) }}"
               class="lg-export">
                <i class="bi bi-download"></i>Ekspor CSV
            </a>
        @endif
    </div>

    {{-- Tabs --}}
    <div style="display:flex; gap:4px; background:#fff; border:1px solid #ddd; border-radius:12px; padding:4px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        @if(Route::has('office.activity-logs'))
            <a href="{{ route('office.activity-logs') }}"
               style="flex:1; text-align:center; padding:10px 16px; border-radius:9999px; font-size:14px; font-weight:500; text-decoration:none; {{ $currentTab === 'activity-logs' ? 'background:#26222f; color:#fff;' : 'color:#757575;' }}">
                <i class="bi bi-activity"></i> Log Aktivitas
            </a>
        @endif
        @if(Route::has('office.auth-logs'))
            <a href="{{ route('office.auth-logs') }}"
               style="flex:1; text-align:center; padding:10px 16px; border-radius:9999px; font-size:14px; font-weight:500; text-decoration:none; {{ $currentTab === 'auth-logs' ? 'background:#26222f; color:#fff;' : 'color:#757575;' }}">
                <i class="bi bi-shield-lock"></i> Log Autentikasi
            </a>
        @endif
        @if(Route::has('office.admin-logs'))
            <a href="{{ route('office.admin-logs') }}"
               style="flex:1; text-align:center; padding:10px 16px; border-radius:9999px; font-size:14px; font-weight:500; text-decoration:none; {{ $currentTab === 'admin-logs' ? 'background:#26222f; color:#fff;' : 'color:#757575;' }}">
                <i class="bi bi-person-gear"></i> Log Admin
            </a>
        @endif
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route($currentRoute) }}" style="background:#fff; border:1px solid #ddd; border-radius:16px; padding:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari user / IP / aksi..."
                   style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; width:220px;">

            <select name="action" style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                <option value="">Semua Aksi</option>
                @foreach ($actionLabels as $key => $a)
                    <option value="{{ $key }}" {{ request('action') === $key ? 'selected' : '' }}>{{ $a['label'] }}</option>
                @endforeach
            </select>

            <select name="date" style="border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
                <option value="">Semua Waktu</option>
                <option value="today" {{ request('date') === 'today' ? 'selected' : '' }}>Hari Ini</option>
                <option value="week" {{ request('date') === 'week' ? 'selected' : '' }}>7 Hari</option>
                <option value="month" {{ request('date') === 'month' ? 'selected' : '' }}>30 Hari</option>
            </select>

            <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:9999px; height:38px; padding:0 20px; display:inline-flex; align-items:center; justify-content:center; font-size:14px; font-weight:600; cursor:pointer;">
                Filter
            </button>

            @if(request()->hasAny(['search', 'action', 'date']))
                <a href="{{ route($currentRoute) }}" style="display:inline-flex; align-items:center; justify-content:center; border:1px solid #ddd; background:#fff; color:#555; border-radius:9999px; height:38px; padding:0 16px; font-size:14px; font-weight:500; text-decoration:none;">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Waktu</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Pengguna</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Aksi</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Keterangan</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">IP</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">URL</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $action = $actionLabels[$log->action] ?? [
                                'label' => ucwords(str_replace(['_', '-'], ' ', $log->action)),
                                'icon'  => 'dot',
                                'color' => 'gray',
                            ];
                            $badgeStyle = $colorMap[$action['color']] ?? $colorMap['gray'];
                            $isFailed = str_contains($log->action, 'failed') || str_contains($log->description ?? '', 'gagal');
                        @endphp
                        <tr style="border-bottom:1px solid #F9FAFB; {{ $isFailed ? 'background:#FFF5F5;' : '' }}">
                            <td style="padding:12px 16px; white-space:nowrap;">
                                <div style="font-weight:500; color:#26222f;">{{ $log->created_at->translatedFormat('d M Y') }}</div>
                                <div style="font-size:12px; color:#757575;">{{ $log->created_at->format('H:i') }} WIB</div>
                            </td>
                            <td style="padding:12px 16px;">
                                @if($log->user ?? null)
                                    <div style="font-weight:500; color:#26222f;">{{ $log->user->name }}</div>
                                    <div style="font-size:12px; color:#757575;">{{ $log->user->email }}</div>
                                @else
                                    <span style="font-size:12px; color:#757575;">Tamu</span>
                                @endif
                            </td>
                            <td style="padding:12px 16px;">
                                <span style="display:inline-flex; align-items:center; gap:6px; border-radius:9999px; padding:4px 10px; font-size:12px; font-weight:500; {{ $badgeStyle }}">
                                    <i class="bi bi-{{ $action['icon'] }}"></i>
                                    {{ $action['label'] }}
                                </span>
                            </td>
                            <td style="padding:12px 16px; color:#555; max-width:280px;">
                                {{ $log->description ?? '—' }}
                            </td>
                            <td style="padding:12px 16px;">
                                <code class="font-mono" style="background:#F9FAFB; padding:2px 6px; border-radius:4px; font-size:12px; color:#555;">{{ $log->ip_address ?? '—' }}</code>
                            </td>
                            <td style="padding:12px 16px;">
                                @if($log->url)
                                    <code title="{{ $log->url }}" style="background:#F9FAFB; padding:2px 6px; border-radius:4px; font-size:12px; color:#555;">{{ \Illuminate\Support\Str::limit($log->url, 40) }}</code>
                                @else
                                    <span style="color:#ddd;">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding:48px 16px; text-align:center; color:#757575;">
                                <i class="bi bi-journal-text" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                                Belum ada aktivitas tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Pagination --}}
    @if($logs->hasPages())
        <div style="margin-top:20px;">
                        @if ($logs->hasPages())
                <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-top:16px; flex-wrap:wrap;">
                    <span style="font-size:13px; color:#757575;">
                        {{ $logs->firstItem() }}&ndash;{{ $logs->lastItem() }} dari {{ $logs->total() }} baris
                    </span>
                    <div style="display:flex; gap:8px;">
                        @if ($logs->onFirstPage())
                            <span class="lg-page is-disabled">Sebelumnya</span>
                        @else
                            <a href="{{ $logs->previousPageUrl() }}" class="lg-page">Sebelumnya</a>
                        @endif
                        @if ($logs->hasMorePages())
                            <a href="{{ $logs->nextPageUrl() }}" class="lg-page">Selanjutnya</a>
                        @else
                            <span class="lg-page is-disabled">Selanjutnya</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

</div>
@endsection