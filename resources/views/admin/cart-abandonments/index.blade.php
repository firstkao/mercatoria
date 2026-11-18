Berikut adalah kode `cart-abandonments/index.blade.php` yang telah disesuaikan dengan standar desain Mercatoria (menggunakan background abu-abu `#F8F9FA`, sudut membulat `rounded-2xl`, border tipis `#F3F4F6`, bayangan halus `shadow-sm`, serta tombol dan tabel yang bersih rapi tanpa kelas warna lama yang rusak):

```blade
@extends('admin.layouts.admin')

@section('title', 'Keranjang Ditinggalkan')

@section('content')
<div style="background:#F8F9FA; min-height:calc(100vh - 64px); padding:28px 32px;">
    @php
        $filters = $filters ?? [];
    @endphp

    {{-- PAGE HEADER --}}
    <div style="display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:16px; margin-bottom:24px;">
        <div>
            <p style="margin:0 0 4px; font-family:monospace; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.14em; color:#6B7280;">Transaksi</p>
            <h1 style="margin:0; font-size:24px; font-weight:700; color:#111827; line-height:1.2;">Keranjang Ditinggalkan</h1>
            <p style="margin:6px 0 0; font-size:14px; color:#6B7280;">Cart punya isi tapi gak checkout &gt; {{ $hours }} jam.</p>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <span style="display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #A7F3D0; background:#ECFDF5; padding:4px 12px; font-size:12px; font-weight:600; color:#047857;">
                {{ $summary['week'] }} minggu ini
            </span>
            <span style="display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #E5E7EB; background:#FFFFFF; padding:4px 12px; font-size:12px; font-weight:600; color:#374151; box-shadow:0 1px 2px rgba(0,0,0,0.04);">
                {{ $summary['total'] }} Total
            </span>
        </div>
    </div>

    {{-- STATS CARDS --}}
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:16px; margin-bottom:24px;">
        <div style="background:#FFFFFF; border:1px solid #E5E7EB; border-radius:16px; padding:20px 24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
            <p style="margin:0; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280;">Potensi Omzet Hilang</p>
            <p style="margin:8px 0 0; font-size:22px; font-weight:700; color:#111827;">{{ format_rp($summary['value']) }}</p>
        </div>
        <div style="background:#FFFFFF; border:1px solid #E5E7EB; border-radius:16px; padding:20px 24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
            <p style="margin:0; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280;">Cart Abandoned (Minggu Ini)</p>
            <p style="margin:8px 0 0; font-size:22px; font-weight:700; color:#111827;">{{ $summary['week'] }}</p>
        </div>
        <div style="background:#FFFFFF; border:1px solid #E5E7EB; border-radius:16px; padding:20px 24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
            <p style="margin:0; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280;">Cart Abandoned (Semua)</p>
            <p style="margin:8px 0 0; font-size:22px; font-weight:700; color:#111827;">{{ $summary['total'] }}</p>
        </div>
    </div>

    {{-- FILTER FORM --}}
    <form method="GET" action="{{ route('office.cart-abandonments.index') }}" style="background:#FFFFFF; border:1px solid #E5E7EB; border-radius:16px; padding:16px 24px; margin-bottom:24px; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
        <div style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:16px;">
            <div>
                <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#374151;">Periode</label>
                <select name="period" style="height:40px; border-radius:8px; border:1px solid #D1D5DB; background:#FFFFFF; padding:0 12px; font-size:13px; color:#111827;">
                    @foreach ([['all', 'Semua'], ['1', 'Hari ini'], ['3', '3 hari terakhir'], ['7', '7 hari terakhir']] as [$val, $label])
                        <option value="{{ $val }}" @selected(($filters['period'] ?? 'all') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#374151;">Status</label>
                <select name="status" style="height:40px; border-radius:8px; border:1px solid #D1D5DB; background:#FFFFFF; padding:0 12px; font-size:13px; color:#111827;">
                    @foreach ([['all', 'Semua'], ['abandoned', 'Abandoned'], ['followed_up', 'Follow-up']] as [$val, $label])
                        <option value="{{ $val }}" @selected(($filters['status'] ?? 'all') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div style="flex:1; min-width:200px;">
                <label style="display:block; margin-bottom:6px; font-size:12px; font-weight:600; color:#374151;">Cari</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Nama / email user"
                       style="height:40px; width:100%; border-radius:8px; border:1px solid #D1D5DB; padding:0 12px; font-size:13px; color:#111827; box-sizing:border-box;">
            </div>
            <button type="submit" style="display:inline-flex; height:40px; align-items:center; justify-content:center; border-radius:8px; background:#111827; padding:0 20px; font-size:13px; font-weight:600; color:#FFFFFF; border:none; cursor:pointer;"
                    onmouseover="this.style.background='#1F2937'" onmouseout="this.style.background='#111827'">
                Filter
            </button>
        </div>
    </form>

    {{-- TABEL DAFTAR CART --}}
    <div style="background:#FFFFFF; border:1px solid #E5E7EB; border-radius:16px; box-shadow:0 1px 3px rgba(0,0,0,0.04); overflow:hidden;">
        <div style="border-bottom:1px solid #F3F4F6; background:#F9FAFB; padding:14px 24px;">
            <h2 style="margin:0; font-family:monospace; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#4B5563;">Daftar Cart</h2>
        </div>

        @if ($rows->isEmpty())
            <div style="padding:56px 24px; text-align:center;">
                <div style="display:inline-flex; align-items:center; justify-content:center; width:48px; height:48px; border-radius:12px; background:#F3F4F6; color:#9CA3AF; margin-bottom:12px;">
                    <i class="bi bi-cart-x" style="font-size:22px;"></i>
                </div>
                <p style="margin:0; font-size:14px; font-weight:600; color:#374151;">Tidak ada keranjang yang ditinggalkan</p>
                <p style="margin:4px 0 0; font-size:13px; color:#9CA3AF;">Semua keranjang user aman atau sudah diproses.</p>
            </div>
        @else
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; text-align:left; font-size:13px;">
                    <thead>
                        <tr style="border-bottom:1px solid #E5E7EB; background:#F9FAFB;">
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280; width:220px;">User</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280; width:80px;">Item</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280; width:130px;">Total</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280; width:150px;">Terakhir</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280; width:110px;">Status</th>
                            <th style="padding:12px 20px; font-family:monospace; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.12em; color:#6B7280;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php $u = $row['user']; @endphp
                            <tr style="border-bottom:1px solid #F3F4F6;" onmouseover="this.style.background='#F9FAFB'" onmouseout="this.style.background='transparent'">
                                <td style="padding:16px 20px; vertical-align:top;">
                                    <p style="margin:0 0 2px; font-size:13px; font-weight:600; color:#111827;">{{ $u->name }}</p>
                                    <p style="margin:0 0 2px; font-size:12px; color:#6B7280;">{{ $u->email }}</p>
                                    @if ($u->no_hp)
                                        <p style="margin:0; font-size:12px; color:#9CA3AF;">{{ $u->no_hp }}</p>
                                    @endif
                                </td>
                                <td style="padding:16px 20px; vertical-align:top; color:#374151; font-weight:500;">{{ $row['item_count'] }}</td>
                                <td style="padding:16px 20px; vertical-align:top; font-weight:600; color:#111827;">{{ format_rp($row['total']) }}</td>
                                <td style="padding:16px 20px; vertical-align:top;">
                                    <p style="margin:0 0 2px; color:#374151;">{{ $row['last_updated']->diffForHumans() }}</p>
                                    <p style="margin:0; font-size:11px; color:#9CA3AF;">{{ $row['last_updated']->format('d M Y H:i') }}</p>
                                </td>
                                <td style="padding:16px 20px; vertical-align:top;">
                                    @if ($row['followed_up'])
                                        <span style="display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #BFDBFE; background:#EFF6FF; padding:2px 10px; font-size:11px; font-weight:600; color:#1D4ED8;">Follow-up</span>
                                    @else
                                        <span style="display:inline-flex; align-items:center; border-radius:9999px; border:1px solid #FDE68A; background:#FEF3C7; padding:2px 10px; font-size:11px; font-weight:600; color:#92400E;">Abandoned</span>
                                    @endif
                                </td>
                                <td style="padding:16px 20px; vertical-align:top;">
                                    <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
                                        <form method="POST" action="{{ route('office.cart-abandonments.remind', $u) }}" style="display:inline;">
                                            @csrf
                                            <button type="submit" style="border-radius:8px; border:1px solid #D1D5DB; background:#FFFFFF; padding:6px 12px; font-size:12px; font-weight:600; color:#374151; cursor:pointer;"
                                                    onmouseover="this.style.background='#F9FAFB'" onmouseout="this.style.background='#FFFFFF'">Reminder</button>
                                        </form>
                                        @if (! $row['followed_up'])
                                            <form method="POST" action="{{ route('office.cart-abandonments.follow-up', $u) }}" style="display:inline;">
                                                @csrf
                                                <button type="submit" style="border-radius:8px; border:1px solid #A7F3D0; background:#ECFDF5; padding:6px 12px; font-size:12px; font-weight:600; color:#047857; cursor:pointer;"
                                                        onmouseover="this.style.background='#D1FAE5'" onmouseout="this.style.background='#ECFDF5'">Follow-up</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('office.cart-abandonments.expire', $u) }}" style="display:inline;"
                                              onsubmit="return confirm('Hapus keranjang {{ $u->name }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" style="border-radius:8px; border:1px solid #FECACA; background:#FEF2F2; padding:6px 12px; font-size:12px; font-weight:600; color:#DC2626; cursor:pointer;"
                                                    onmouseover="this.style.background='#FEE2E2'" onmouseout="this.style.background='#FEF2F2'">Hapus</button>
                                        </form>
                                    </div>

                                    {{-- Detail Isi Cart --}}
                                    <details style="margin-top:10px;">
                                        <summary style="cursor:pointer; font-size:12px; font-weight:600; color:#4F46E5;">Lihat isi cart</summary>
                                        <div style="margin-top:8px; border-radius:8px; border:1px solid #E5E7EB; background:#F9FAFB; padding:10px 12px;">
                                            @foreach ($row['lines'] as $line)
                                                <div style="display:flex; align-items:center; justify-content:between; gap:12px; border-bottom:1px solid #E5E7EB; padding:4px 0; font-size:12px;">
                                                    <span style="color:#374151;">{{ $line->product->name }}@if ($line->variant) <span style="color:#9CA3AF;">· {{ $line->variant->name }}</span>@endif</span>
                                                    <span style="white-space:nowrap; color:#6B7280;">
                                                        {{ $line->qty }} × {{ format_rp($line->final_price) }}
                                                        <span style="color:#9CA3AF;">(sejak {{ $line->created_at->format('d/m H:i') }})</span>
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection