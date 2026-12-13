@extends('admin.layouts.admin')

@section('title', 'CRM Pelanggan Pasif')

@section('content')
<div class="w-full min-h-screen bg-[#F8F9FA] p-4 sm:p-6 lg:p-8">

    {{-- ─── HEADER ─── --}}
    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-[-0.02em] text-[#26222f]">CRM Pelanggan Pasif</h1>
        <p class="mt-1 text-[13px] text-[#757575]">Pelanggan yang tidak berbelanja lebih dari {{ $days }} hari. Email win-back terkirim otomatis tiap hari pukul 09.20 WIB — atau kirim manual di bawah.</p>
    </div>

    {{-- ─── KARTU STAT ─── --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="flex flex-col rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Pelanggan Pasif</p>
                <div class="flex h-9 w-9 items-center justify-center rounded-lg text-[#92400E]" style="background:#FEF3C7"><i class="bi bi-person-walking"></i></div>
            </div>
            <h3 class="mt-4 text-2xl font-bold text-[#26222f]">{{ $passive->count() }}</h3>
            <p class="mt-1 text-xs text-[#757575]">Tidak berbelanja lebih dari {{ $days }} hari — aturan di Pengaturan (winback_days)</p>
        </div>
        <div class="flex flex-col rounded-2xl border border-[#ddd] bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-[#757575]">Belum Diemail</p>
                <div class="flex h-9 w-9 items-center justify-center rounded-lg text-[#0C6FA6]" style="background:#E8F5FA"><i class="bi bi-envelope-exclamation"></i></div>
            </div>
            <h3 class="mt-4 text-2xl font-bold text-[#26222f]">{{ $belum }}</h3>
            <p class="mt-1 text-xs text-[#757575]">Belum pernah menerima email win-back</p>
        </div>
    </div>

    {{-- ─── DAFTAR ─── --}}
    <div class="rounded-2xl border border-[#ddd] bg-white shadow-sm overflow-hidden">
        @if ($passive->isEmpty())
            <div class="p-10 text-center">
                <i class="bi bi-heart text-3xl text-[#757575]"></i>
                <p class="mt-3 text-sm font-medium text-[#26222f]">Tidak ada pelanggan pasif.</p>
                <p class="mt-1 text-xs text-[#757575]">Semua pelanggan masih "hangat" — terakhir berbelanja kurang dari {{ $days }} hari.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-[#eee] text-left text-[11px] uppercase tracking-[0.1em] text-[#757575]">
                            <th class="px-5 py-3 font-semibold">Pelanggan</th>
                            <th class="px-5 py-3 font-semibold">Tier</th>
                            <th class="px-5 py-3 font-semibold">Pesanan</th>
                            <th class="px-5 py-3 font-semibold">Terakhir Belanja</th>
                            <th class="px-5 py-3 font-semibold">Email Win-Back</th>
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($passive as $row)
                            <tr class="border-b border-[#F9FAFB] hover:bg-[#F9FAFB]/60">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-[#26222f]">{{ $row->name }}</p>
                                    <p class="text-xs text-[#757575]">{{ $row->email }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-semibold uppercase tracking-wide {{ $row->tier === 'platinum' ? 'bg-[#F1F0F4] text-[#26222f]' : ($row->tier === 'gold' ? 'bg-[#FEF3C7] text-[#92400E]' : ($row->tier === 'silver' ? 'bg-[#E8F5FA] text-[#0C6FA6]' : 'bg-[#F9FAFB] text-[#757575]')) }}">{{ $row->tier ?? 'classic' }}</span>
                                </td>
                                <td class="px-5 py-3 text-[#555]">{{ $row->orders_count }}×<span class="text-[#757575]"> · {{ format_rp((float) ($row->total_belanja ?? 0)) }}</span></td>
                                <td class="px-5 py-3 text-[#555]">
                                    {{ \Carbon\Carbon::parse($row->last_order_at)->translatedFormat('d M Y') }}
                                    <span class="text-xs text-[#757575]">· {{ \Carbon\Carbon::parse($row->last_order_at)->diffInDays(now()) }} hari lalu</span>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($row->last_winback_at)
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#EAF7EE] px-2.5 py-1 text-[11px] font-medium text-[#1E6B3A]"><i class="bi bi-check2"></i> {{ \Carbon\Carbon::parse($row->last_winback_at)->translatedFormat('d M Y, H:i') }}</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-[#FEF3C7] px-2.5 py-1 text-[11px] font-medium text-[#92400E]">Belum diemail</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <form method="POST" action="{{ route('office.crm.winback', $row->id) }}" class="inline" onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').textContent='Mengirim…';">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-full border border-[#26222f] bg-[#26222f] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#3d3847] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#26222f] focus-visible:ring-offset-2">
                                            <i class="bi bi-envelope-heart"></i> Kirim Sekarang
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="border-t border-[#F9FAFB] px-5 py-4">
            <p class="m-0 text-xs text-[#757575]">Pengirim otomatis: <code>crm:winback</code> tiap hari 09.20 WIB. Aturan pasif &amp; anti-spam diubah di <a href="{{ route('office.settings.index') }}" class="font-medium text-[#26222f] underline decoration-[#ddd] underline-offset-2">Pengaturan</a> (winback_days, winback_repeat_days). Kiriman tercatat otomatis di Log Email.</p>
        </div>
    </div>
</div>
@endsection
