@extends('admin.layouts.admin')

@section('title', 'Halaman Pre-order')

@section('content')
    <div class="p-4 sm:p-6 lg:p-8">

        {{-- Header --}}
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:16px; flex-wrap:wrap; margin-bottom:24px;">
            <div>
                <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Halaman Pre-order</h1>
                <p class="mt-1 text-[13px] text-ink/55">Tiap banner tersimpan sendiri-sendiri — banner + bonusan + tahap minimum dalam satu paket. Di publik semuanya tampil jadi satu halaman <span class="font-mono text-ink/70">/preorder-baru</span>, diurut dari tanggal berakhir terdekat.</p>
            </div>
            <a href="{{ route('office.preorder.create') }}"
               style="display:inline-flex; align-items:center; background:#26222f; color:#fff; border:1px solid #26222f; border-radius:9999px; padding:0 20px; height:38px; font-size:13px; font-weight:600; text-decoration:none;">
                + Tambah Banner
            </a>
        </div>

        {{-- Flash status dirender layout admin global — jangan digandakan di sini. --}}

        {{-- Daftar banner --}}
        <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #F9FAFB;">
                <div>
                    <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Banner Pre-order</h2>
                    <p style="margin:4px 0 0; font-size:12px; color:#757575;">Diurut dari tanggal berakhir terdekat — aktif di atas, selesai di bawah.</p>
                </div>
                <span style="background:#F9FAFB; border:1px solid #ddd; color:#555; font-size:12px; font-weight:600; padding:4px 12px; border-radius:9999px;">{{ $pages->count() }} banner</span>
            </div>

            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; min-width:760px;">
                    <thead>
                        <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB; text-align:left;">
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
                            <tr style="border-bottom:1px solid #F9FAFB;">
                                <td style="padding:16px 20px;">
                                    @if (($block['banner'] ?? null))
                                        <img src="{{ asset('storage/'.$block['banner']) }}" alt=""
                                             style="width:120px; height:auto; aspect-ratio:4/1; object-fit:contain; border-radius:8px; border:1px solid #ddd; display:block; background:#F9FAFB;">
                                    @elseif ($block !== null)
                                        <div style="width:120px; height:44px; border-radius:8px; border:1px dashed #ddd; background:#F9FAFB; display:flex; align-items:center; justify-content:center; font-size:11px; color:#757575;">Tanpa banner</div>
                                    @else
                                        <div style="width:120px; height:44px; border-radius:8px; border:1px dashed #ddd; background:#F9FAFB; display:flex; align-items:center; justify-content:center; font-size:11px; color:#757575;">Konten lama</div>
                                    @endif
                                </td>
                                <td style="padding:16px 20px; font-size:13px; color:#555; white-space:nowrap;">
                                    @if (($block['start'] ?? null) && ($block['end'] ?? null))
                                        {{ \Carbon\Carbon::createFromFormat('Y-m-d', $block['start'], 'Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}
                                        &ndash;
                                        {{ \Carbon\Carbon::createFromFormat('Y-m-d', $block['end'], 'Asia/Jakarta')->locale('id')->translatedFormat('j M Y') }}
                                    @else
                                        <span style="color:#757575;">—</span>
                                    @endif
                                </td>
                                <td style="padding:16px 20px; font-size:13px; color:#555; white-space:nowrap;">
                                    @if ($block !== null && ($block['bonus']['nominal'] ?? 0) > 0)
                                        ¥{{ number_format((int) $block['bonus']['nominal'], 0, ',', '.') }}
                                        @if (($block['bonus']['items'] ?? 0) > 0)
                                            / {{ (int) $block['bonus']['items'] }} item
                                        @endif
                                    @else
                                        <span style="color:#757575;">—</span>
                                    @endif
                                </td>
                                <td style="padding:16px 20px; white-space:nowrap;">
                                    @if ($page->status !== 'publish')
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#FEF3C7; color:#92400E; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;"><span style="width:6px; height:6px; border-radius:9999px; background:currentColor;"></span>Draf</span>
                                    @elseif ($blockStatus === 'ended')
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#F4F4F5; color:#757575; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;"><span style="width:6px; height:6px; border-radius:9999px; background:currentColor;"></span>Selesai</span>
                                    @elseif ($blockStatus === 'upcoming')
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#E8F5FA; color:#0C6FA6; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;"><span style="width:6px; height:6px; border-radius:9999px; background:currentColor;"></span>Dijadwalkan</span>
                                    @else
                                        <span style="display:inline-flex; align-items:center; gap:6px; background:#E8F5E9; color:#167A3D; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;"><span style="width:6px; height:6px; border-radius:9999px; background:currentColor;"></span>Aktif</span>
                                    @endif
                                </td>
                                <td style="padding:16px 20px; text-align:right; white-space:nowrap;">
                                    <a href="{{ route('office.preorder.edit', $page) }}"
                                       style="display:inline-flex; align-items:center; gap:6px; border:1px solid #ddd; padding:0 12px; height:30px; border-radius:9999px; font-size:12px; font-weight:500; color:#555; background:#fff; text-decoration:none;">
                                        <i class="bi bi-pencil"></i> Sunting
                                    </a>
                                    <form method="POST" action="{{ route('office.preorder.destroy', $page) }}" style="display:inline;"
                                          data-confirm="Hapus banner ini? Fotonya ikut dibersihkan kecuali masih dipakai banner lain.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                style="display:inline-flex; align-items:center; gap:6px; border:1px solid #F3C4C4; padding:0 12px; height:30px; border-radius:9999px; font-size:12px; font-weight:500; color:#9E2B25; background:#FFF5F5; cursor:pointer;">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding:48px 20px; text-align:center; color:#757575;">
                                    <i class="bi bi-images" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>
                                    Belum ada banner preorder.
                                    <p style="margin:4px 0 0; font-size:13px;">Klik "Tambah Banner" untuk mulai.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
