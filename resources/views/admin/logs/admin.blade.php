@extends('admin.layouts.admin')

@section('title', 'Log Sistem')

@section('content')
    <style>
        .lg-export { display:inline-flex; align-items:center; gap:8px; height:38px; padding:0 16px; background:#4F46E5; color:#fff;
                     border:1px solid #4F46E5; border-radius:8px; font-size:14px; font-weight:600; text-decoration:none; }
        .lg-export:hover { background:#4338CA; border-color:#4338CA; }
        .lg-page { display:inline-flex; align-items:center; height:36px; padding:0 16px; border:1px solid #E5E7EB; border-radius:8px;
                   background:#fff; color:#374151; font-size:13px; font-weight:500; text-decoration:none; }
        .lg-page:hover { background:#F9FAFB; border-color:#9CA3AF; }
        .lg-page.is-disabled { color:#D1D5DB; background:#fff; pointer-events:none; }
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

    $fieldLabels = [
        'name' => 'Nama', 'email' => 'Email', 'slug' => 'Slug',
        'is_active' => 'Status', 'price' => 'Harga', 'price_rmb' => 'Harga RMB',
        'code' => 'Kode', 'subject' => 'Subjek', 'body' => 'Isi',
        'description' => 'Deskripsi', 'role' => 'Role', 'title' => 'Judul',
        'content' => 'Konten', 'image' => 'Gambar', 'image_path' => 'Gambar',
        'logo_path' => 'Logo', 'url' => 'URL', 'type' => 'Tipe',
        'fee' => 'Fee', 'instructions' => 'Instruksi', 'no_hp' => 'No. HP',
        'address' => 'Alamat', 'weight' => 'Berat', 'weight_gram' => 'Berat (g)',
        'stock' => 'Stok', 'sku' => 'SKU', 'sort_order' => 'Urutan',
        'meta_description' => 'Meta Deskripsi', 'discount_nominal' => 'Diskon (Rp)',
        'ongkir_lokal_cn' => 'Ongkir Lokal CN', 'ongkir_cn_btm' => 'Ongkir CN-BTM',
        'ongkir_btm_jkt' => 'Ongkir BTM-JKT', 'berat' => 'Berat',
        'ketersediaan' => 'Ketersediaan', 'store_id' => 'Store',
        'game_id' => 'Game', 'developer_id' => 'Developer',
        'category_id' => 'Kategori', 'product_id' => 'Produk',
        'variant_id' => 'Varian', 'user_id' => 'User', 'admin_id' => 'Admin',
        'order_id' => 'Order', 'max_purchase' => 'Maks. Beli',
        'min_purchase' => 'Min. Beli', 'min_belanja_rmb' => 'Min Belanja RMB',
        'ongkir_rmb' => 'Ongkir RMB', 'start_date' => 'Mulai',
        'end_date' => 'Berakhir', 'discount_amount' => 'Nominal Diskon',
        'discount_percent' => 'Diskon (%)', 'is_featured' => 'Unggulan',
        'notes' => 'Catatan', 'reason' => 'Alasan',
        'reject_reason' => 'Alasan Tolak',
        'description_image_path' => 'Gambar Deskripsi',
        'default_store_id' => 'Store Default',
        'payment_method_id' => 'Metode Bayar', 'no_order' => 'No. Order',
        'total' => 'Total', 'status' => 'Status',
        'customer_note' => 'Catatan Pembeli', 'admin_note' => 'Catatan Admin',
        'ongkir' => 'Ongkir', 'discount' => 'Diskon',
        'coin_used' => 'Koin Dipakai', 'voucher_code' => 'Kode Voucher',
        'spammer_id' => 'Spammer', 'ip_address' => 'IP',
        'email_attempt' => 'Email', 'value' => 'Nilai',
        'valid_days' => 'Masa Berlaku (hari)', 'nominal' => 'Nominal',
        'min_belanja' => 'Min. Belanja',
        'keywords' => 'Keyword', 'priority' => 'Prioritas',
    ];

    $actionLabels = [
        'create' => ['label' => 'Tambah', 'color' => 'green'],
        'store' => ['label' => 'Tambah', 'color' => 'green'],
        'update' => ['label' => 'Ubah', 'color' => 'amber'],
        'edit' => ['label' => 'Ubah', 'color' => 'amber'],
        'delete' => ['label' => 'Hapus', 'color' => 'red'],
        'destroy' => ['label' => 'Hapus', 'color' => 'red'],
        'bulk_update' => ['label' => 'Ubah Massal', 'color' => 'amber'],
        'bulk_delete' => ['label' => 'Hapus Massal', 'color' => 'red'],
        'login' => ['label' => 'Masuk', 'color' => 'green'],
        'login_failed' => ['label' => 'Gagal Masuk', 'color' => 'red'],
        'logout' => ['label' => 'Keluar', 'color' => 'gray'],
        'force_delete' => ['label' => 'Hapus Permanen', 'color' => 'red'],
        'issue' => ['label' => 'Terbitkan', 'color' => 'green'],
        'revoke' => ['label' => 'Cabut', 'color' => 'red'],
    ];

    $colorMap = [
        'green' => 'background:#E8F5E9;color:#2E7D32;border-color:#C8E6C9;',
        'red'   => 'background:#FDECEA;color:#9E2B25;border-color:#F5C6C2;',
        'amber' => 'background:#FFF8E1;color:#8D6E00;border-color:#F5E6A3;',
        'blue'  => 'background:#E8F0FE;color:#1A56A8;border-color:#C5D9F7;',
        'gray'  => 'background:#F5F2EC;color:#57534E;border-color:#D8D2C4;',
    ];

    $fmtVal = function ($v) {
        if (is_bool($v)) return $v ? 'Aktif' : 'Nonaktif';
        if (is_null($v)) return '—';
        if (is_array($v)) return implode(', ', array_map(fn($x) => is_scalar($x) ? (string) $x : json_encode($x), $v));
        return (string) $v;
    };

    $fmtDiff = function ($old, $new) use ($fieldLabels, $fmtVal) {
        if (is_null($old) && is_null($new)) return ['old' => '', 'new' => '', 'type' => 'none'];
        if (is_null($old)) return ['old' => '', 'new' => 'Data baru dibuat', 'type' => 'created'];
        if (is_null($new)) return ['old' => '', 'new' => 'Data dihapus', 'type' => 'deleted'];

        $oldParts = [];
        $newParts = [];
        foreach ($new as $k => $v) {
            $label = $fieldLabels[$k] ?? str_replace('_', ' ', ucwords($k, '_'));
            $newParts[] = $label . ': ' . $fmtVal($v);
            $oldVal = is_array($old) && array_key_exists($k, $old) ? $old[$k] : null;
            $oldParts[] = $label . ': ' . $fmtVal($oldVal);
        }
        return [
            'old'  => implode(' | ', $oldParts),
            'new'  => implode(' | ', $newParts),
            'type' => 'changed',
        ];
    };

    $modelLabels = [
        'Game' => 'Game', 'Developer' => 'Developer',
        'Store' => 'Store', 'Product' => 'Produk',
        'Setting' => 'Pengaturan', 'Page' => 'Halaman CMS',
        'Tag' => 'Tag', 'PaymentMethod' => 'Metode Bayar',
        'User' => 'User', 'Order' => 'Pesanan',
        'Voucher' => 'Voucher', 'MerchCategory' => 'Kategori Merch',
        'EmailTemplate' => 'Template Email', 'HeroSlide' => 'Hero Slide',
        'Spammer' => 'Spammer', 'Refund' => 'Refund',
    ];
@endphp

<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827;">Log Sistem</h1>
            <p style="margin:4px 0 0; font-size:14px; color:#6B7280;">Retensi otomatis 30 hari — Cron 03:00 WIB</p>
        </div>
        @if(Route::has('office.logs.export'))
            <a href="{{ route('office.logs.export', ['tab' => $currentTab]) }}"
               class="lg-export">
                <i class="bi bi-download"></i> Export CSV
            </a>
        @endif
    </div>

    {{-- Tabs --}}
    <div style="display:flex; gap:4px; background:#fff; border:1px solid #F3F4F6; border-radius:12px; padding:4px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        @if(Route::has('office.activity-logs'))
            <a href="{{ route('office.activity-logs') }}"
               style="flex:1; text-align:center; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:500; text-decoration:none; {{ $currentTab === 'activity-logs' ? 'background:#111827; color:#fff;' : 'color:#6B7280;' }}">
                <i class="bi bi-activity"></i> Activity Log
            </a>
        @endif
        @if(Route::has('office.auth-logs'))
            <a href="{{ route('office.auth-logs') }}"
               style="flex:1; text-align:center; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:500; text-decoration:none; {{ $currentTab === 'auth-logs' ? 'background:#111827; color:#fff;' : 'color:#6B7280;' }}">
                <i class="bi bi-shield-lock"></i> Auth Log
            </a>
        @endif
        @if(Route::has('office.admin-logs'))
            <a href="{{ route('office.admin-logs') }}"
               style="flex:1; text-align:center; padding:10px 16px; border-radius:8px; font-size:14px; font-weight:500; text-decoration:none; {{ $currentTab === 'admin-logs' ? 'background:#111827; color:#fff;' : 'color:#6B7280;' }}">
                <i class="bi bi-person-gear"></i> Admin Log
            </a>
        @endif
    </div>

    {{-- Filter --}}
    <form method="GET" action="{{ route($currentRoute) }}" style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; padding:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:12px;">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari admin / aksi / model..."
                   style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px; width:220px;">

            <select name="action" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                <option value="">Semua Aksi</option>
                @foreach ($actionLabels as $key => $a)
                    <option value="{{ $key }}" {{ request('action') === $key ? 'selected' : '' }}>{{ $a['label'] }}</option>
                @endforeach
            </select>

            <select name="date" style="border:1px solid #E5E7EB; border-radius:8px; padding:8px 12px; font-size:14px;">
                <option value="">Semua Waktu</option>
                <option value="today" {{ request('date') === 'today' ? 'selected' : '' }}>Hari Ini</option>
                <option value="week" {{ request('date') === 'week' ? 'selected' : '' }}>7 Hari</option>
                <option value="month" {{ request('date') === 'month' ? 'selected' : '' }}>30 Hari</option>
            </select>

            <button type="submit" style="background:#4F46E5; color:#fff; border:none; border-radius:8px; padding:8px 16px; font-size:14px; font-weight:600; cursor:pointer;">
                Filter
            </button>

            @if(request()->hasAny(['search', 'action', 'date']))
                <a href="{{ route($currentRoute) }}" style="border:1px solid #E5E7EB; background:#fff; color:#374151; border-radius:8px; padding:8px 16px; font-size:14px; text-decoration:none;">
                    Reset
                </a>
            @endif
        </div>
    </form>

    {{-- Tabel --}}
    <div style="background:#fff; border:1px solid #F3F4F6; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F3F4F6;">
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Waktu</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Admin</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Aksi</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Model</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Keterangan</th>
                        <th style="padding:12px 16px; text-align:left; font-size:11px; font-weight:600; color:#6B7280; text-transform:uppercase;">Perubahan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $action = $actionLabels[$log->action] ?? [
                                'label' => ucwords(str_replace(['_', '-'], ' ', $log->action)),
                                'color' => 'gray',
                            ];
                            $badgeStyle = $colorMap[$action['color']] ?? $colorMap['gray'];
                            $diff = $fmtDiff($log->old_value, $log->new_value);
                            $modelLabel = $modelLabels[$log->model] ?? $log->model;
                            $isFailed = str_contains($log->action, 'failed') || str_contains($log->description ?? '', 'gagal');
                        @endphp
                        <tr style="border-bottom:1px solid #F3F4F6; {{ $isFailed ? 'background:#FEF2F2;' : '' }}">
                            <td style="padding:12px 16px; white-space:nowrap;">
                                <div style="font-weight:500; color:#111827;">{{ $log->created_at->translatedFormat('d M Y') }}</div>
                                <div style="font-size:12px; color:#9CA3AF;">{{ $log->created_at->format('H:i') }} WIB</div>
                            </td>
                            <td style="padding:12px 16px;">
                                @if($log->admin ?? null)
                                    <div style="font-weight:500; color:#111827;">{{ $log->admin->name }}</div>
                                    <div style="font-size:12px; color:#9CA3AF;">{{ $log->admin->email }}</div>
                                @else
                                    <span style="font-size:12px; color:#9CA3AF;">—</span>
                                @endif
                            </td>
                            <td style="padding:12px 16px;">
                                <span style="display:inline-flex; align-items:center; border:1px solid; border-radius:9999px; padding:4px 10px; font-size:12px; font-weight:500; {{ $badgeStyle }}">
                                    {{ $action['label'] }}
                                </span>
                            </td>
                            <td style="padding:12px 16px; white-space:nowrap;">
                                <span style="color:#111827;">{{ $modelLabel }}</span>
                                @if($log->model_id)
                                    <span style="margin-left:4px; font-size:12px; color:#9CA3AF;">#{{ $log->model_id }}</span>
                                @endif
                            </td>
                            <td style="padding:12px 16px; color:#4B5563; max-width:220px;">
                                {{ $log->description ?? '—' }}
                            </td>
                            <td style="padding:12px 16px; max-width:320px;">
                                @if ($diff['type'] === 'created')
                                    <span style="color:#166534; font-size:12px; font-weight:500;">+ Data baru dibuat</span>
                                @elseif ($diff['type'] === 'deleted')
                                    <span style="color:#991B1B; font-size:12px; font-weight:500;">− Data dihapus</span>
                                @elseif ($diff['type'] === 'changed')
                                    <div style="font-size:11px; line-height:1.4;">
                                        <div style="color:#991B1B; background:#FEF2F2; padding:2px 6px; border-radius:4px; display:inline-block; margin-bottom:4px; max-width:100%; overflow:hidden; text-overflow:ellipsis;">
                                            {{ \Illuminate\Support\Str::limit($diff['old'], 80) }}
                                        </div>
                                        <div style="color:#166534; background:#F0FDF4; padding:2px 6px; border-radius:4px; display:inline-block; max-width:100%; overflow:hidden; text-overflow:ellipsis;">
                                            {{ \Illuminate\Support\Str::limit($diff['new'], 80) }}
                                        </div>
                                    </div>
                                @else
                                    <span style="color:#D1D5DB;">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="padding:48px 16px; text-align:center; color:#9CA3AF;">
                                <i class="bi bi-journal-text" style="font-size:40px; display:block; margin-bottom:8px;"></i>
                                Belum ada log tercatat.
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
                    <span style="font-size:13px; color:#6B7280;">
                        {{ $logs->firstItem() }}&ndash;{{ $logs->lastItem() }} dari {{ $logs->total() }} baris
                    </span>
                    <div style="display:flex; gap:8px;">
                        @if ($logs->onFirstPage())
                            <span class="lg-page is-disabled">Previous</span>
                        @else
                            <a href="{{ $logs->previousPageUrl() }}" class="lg-page">Previous</a>
                        @endif
                        @if ($logs->hasMorePages())
                            <a href="{{ $logs->nextPageUrl() }}" class="lg-page">Next</a>
                        @else
                            <span class="lg-page is-disabled">Next</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    @endif

</div>
@endsection