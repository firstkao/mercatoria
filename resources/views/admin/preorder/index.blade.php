@extends('admin.layouts.admin')

@section('title', 'Halaman Pre-order')

@section('content')
    <div class="mx-auto max-w-5xl">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin:8px 0 4px;">
            <div>
                <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Halaman Pre-order</h1>
                <p class="mt-1 text-[13px] text-ink/55">Tiap banner tersimpan sendiri-sendiri — banner + bonusan + tahap minimum dalam satu paket. Di publik semuanya tampil jadi satu halaman <span class="font-mono text-ink/70">/preorder-baru</span>, diurut dari tanggal berakhir terdekat.</p>
            </div>
            <a href="{{ route('office.preorder.create') }}"
               style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:13px; font-weight:600; text-decoration:none;">
                + Tambah Banner
            </a>
        </div>

        @if (session('status'))
            <div style="margin-top:14px; background:#F0FDF4; border:1px solid #BBF7D0; color:#166534; padding:12px 16px; border-radius:12px; font-size:13px;">
                {{ session('status') }}
            </div>
        @endif

        <div style="margin-top:20px; background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden;">
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; min-width:760px;">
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
                        @forelse ($pages as $page)
                            @php($block = $page->block())
                            @php($blockStatus = $block !== null ? $page->statusOf($block) : null)
                            <tr style="border-bottom:1px solid #F1F1F3;">
                                <td style="padding:12px 20px;">
                                    @if (($block['banner'] ?? null))
                                        <img src="{{ asset('storage/'.$block['banner']) }}" alt=""
                                             style="width:120px; height:44px; object-fit:cover; border-radius:8px; border:1px solid #ddd; display:block;">
                                    @elseif ($block !== null)
                                        <div style="width:120px; height:44px; border-radius:8px; border:1px dashed #ddd; background:#F9FAFB; display:flex; align-items:center; justify-content:center; font-size:11px; color:#9A9AA8;">Tanpa banner</div>
                                    @else
                                        <div style="width:120px; height:44px; border-radius:8px; border:1px dashed #ddd; background:#F9FAFB; display:flex; align-items:center; justify-content:center; font-size:11px; color:#9A9AA8;">Konten lama</div>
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
                                    @if ($block !== null && ($block['bonus']['nominal'] ?? 0) > 0)
                                        ¥{{ number_format((int) $block['bonus']['nominal'], 0, ',', '.') }}
                                        @if (($block['bonus']['items'] ?? 0) > 0)
                                            / {{ (int) $block['bonus']['items'] }} item
                                        @endif
                                    @else
                                        <span style="color:#9A9AA8;">—</span>
                                    @endif
                                </td>
                                <td style="padding:12px 20px; white-space:nowrap;">
                                    @if ($page->status !== 'publish')
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#FEF3C7; color:#92400E; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Draf</span>
                                    @elseif ($blockStatus === 'ended')
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#F4F4F5; color:#757575; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Selesai</span>
                                    @elseif ($blockStatus === 'upcoming')
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#E0F2FE; color:#0369A1; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Dijadwalkan</span>
                                    @else
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Aktif</span>
                                    @endif
                                </td>
                                <td style="padding:12px 20px; text-align:right; white-space:nowrap;">
                                    <a href="{{ route('office.preorder.edit', $page) }}"
                                       style="display:inline-flex; align-items:center; gap:6px; border:1px solid #ddd; padding:6px 12px; border-radius:9999px; font-size:12px; font-weight:500; color:#555; background:#fff; text-decoration:none;">
                                        <i class="bi bi-pencil"></i> Sunting
                                    </a>
                                    <form method="POST" action="{{ route('office.preorder.destroy', $page) }}" style="display:inline;"
                                          onsubmit="return confirm('Hapus banner ini? Fotonya ikut dibersihkan kecuali masih dipakai banner lain.');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                style="display:inline-flex; align-items:center; gap:6px; border:1px solid #F3C4C4; padding:6px 12px; border-radius:9999px; font-size:12px; font-weight:500; color:#9E2B25; background:#FFF5F5; cursor:pointer;">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="padding:44px 20px; text-align:center; font-size:14px; color:#757575;">Belum ada banner preorder. Klik "Tambah Banner" untuk mulai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
