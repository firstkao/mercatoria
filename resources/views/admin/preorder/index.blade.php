@extends('admin.layouts.admin')

@section('title', 'Halaman Pre-order')

@section('content')
    <div class="mx-auto max-w-5xl">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin:8px 0 4px;">
            <div>
                <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">Halaman Pre-order
                    @if ($page !== null)
                        @if ($page->status === 'publish')
                            <span style="display:inline-flex; align-items:center; background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Halaman Terbit</span>
                        @else
                            <span style="display:inline-flex; align-items:center; background:#FEF3C7; color:#92400E; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Halaman Draf — belum tampil di publik</span>
                        @endif
                    @endif
                </h1>
                <p class="mt-1 text-[13px] text-ink/55">Semua banner preorder yang pernah kamu submit — tiap banner = satu paket (banner + bonusan + tahap minimum). Diurut dari tanggal berakhir terdekat. Yang aktif tampil di <span class="font-mono text-ink/70">/preorder-baru</span>.</p>
            </div>
            <a href="{{ $page !== null ? route('office.preorder.edit', $page) : route('office.preorder.create') }}"
               style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:13px; font-weight:600; text-decoration:none;">
                + Tambah / Sunting Banner
            </a>
        </div>

        {{-- Flash status sudah dirender layout admin global — jangan digandakan di sini. --}}

        <div style="margin-top:20px; background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden;">
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; min-width:640px;">
                    <thead>
                        <tr style="border-bottom:1px solid #F1F1F3; background:#FBFBFB;">
                            <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Banner</th>
                            <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Periode</th>
                            <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Bonusan</th>
                            <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Status</th>
                            <th style="padding:12px 20px;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($blocks as $block)
                            @php($status = $page !== null ? $page->statusOf($block) : 'ended')
                            <tr style="border-bottom:1px solid #F1F1F3;">
                                <td style="padding:12px 20px;">
                                    @if (($block['banner'] ?? null))
                                        <img src="{{ asset('storage/'.$block['banner']) }}" alt=""
                                             style="width:120px; height:44px; object-fit:cover; border-radius:8px; border:1px solid #ddd; display:block;">
                                    @else
                                        <div style="width:120px; height:44px; border-radius:8px; border:1px dashed #ddd; background:#F9FAFB; display:flex; align-items:center; justify-content:center; font-size:11px; color:#9A9AA8;">Tanpa banner</div>
                                    @endif
                                </td>
                                <td style="padding:12px 20px; font-size:13px; color:#555; white-space:nowrap;">
                                    @if (($block['start'] ?? null) && ($block['end'] ?? null))
                                        {{ \Carbon\Carbon::createFromFormat('Y-m-d', $block['start'], 'Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}
                                        &ndash;
                                        {{ \Carbon\Carbon::createFromFormat('Y-m-d', $block['end'], 'Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}
                                    @else
                                        <span style="color:#9A9AA8;">—</span>
                                    @endif
                                </td>
                                <td style="padding:12px 20px; font-size:13px; color:#555; white-space:nowrap;">
                                    @if (($block['bonus']['nominal'] ?? 0) > 0)
                                        ¥{{ number_format((int) $block['bonus']['nominal'], 0, ',', '.') }}
                                        @if (($block['bonus']['items'] ?? 0) > 0)
                                            / {{ (int) $block['bonus']['items'] }} item
                                        @endif
                                    @else
                                        <span style="color:#9A9AA8;">—</span>
                                    @endif
                                </td>
                                <td style="padding:12px 20px; white-space:nowrap;">
                                    @if ($status === 'ended')
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#F4F4F5; color:#757575; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Selesai</span>
                                    @elseif ($status === 'upcoming')
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#E0F2FE; color:#0369A1; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Dijadwalkan</span>
                                    @else
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Aktif</span>
                                    @endif
                                </td>
                                <td style="padding:12px 20px; text-align:right;">
                                    <a href="{{ route('office.preorder.edit', $page) }}"
                                       style="display:inline-flex; align-items:center; gap:6px; border:1px solid #ddd; padding:6px 12px; border-radius:9999px; font-size:12px; font-weight:500; color:#555; background:#fff; text-decoration:none;">
                                        <i class="bi bi-pencil"></i> Sunting
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="padding:44px 20px; text-align:center; font-size:14px; color:#757575;">Belum ada banner preorder. Klik "Tambah / Sunting Banner" untuk mulai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
