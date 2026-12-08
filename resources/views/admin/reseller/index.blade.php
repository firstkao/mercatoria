@extends('admin.layouts.admin')

@section('title', 'Reseller — Mercatoria')

@section('content')
    <style>
        .rs-adm-btn { display:inline-flex; align-items:center; justify-content:center; padding:8px 14px; border-radius:8px; font-size:12.5px; font-weight:600; cursor:pointer; }
        .rs-adm-btn.is-acc { background:#167A3D; color:#fff; border:1px solid #167A3D; }
        .rs-adm-btn.is-suspend { background:#fff; color:#8A6A15; border:1px solid #EAD9A8; }
        .rs-adm-btn:hover { filter:brightness(.97); }
        .rs-adm-table { width:100%; border-collapse:collapse; }
        .rs-adm-table th { text-align:left; font-size:11.5px; letter-spacing:.04em; color:#757575; padding:8px 10px; border-bottom:1px solid #EFEDEF; }
        .rs-adm-table td { padding:10px; border-bottom:1px solid #F5F3F6; font-size:13px; vertical-align:middle; }
        .rs-adm-table td.is-name { line-height:1.35; }
        .rs-adm-pill { display:inline-block; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px; }
        .rs-adm-sec { margin-bottom:18px; padding:18px; background:#fff; border:1px solid #EBE9EE; border-radius:12px; }
        .rs-adm-sec h2 { margin:0 0 4px; font-size:16px; font-weight:700; color:#26222f; }
        .rs-adm-sec .lede { margin:0 0 12px; font-size:12px; color:#757575; }
        .rs-adm-empty { margin:0; font-size:13px; color:#757575; }
    </style>

    <div class="p-4 sm:p-6 lg:p-8">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; margin-bottom:18px; flex-wrap:wrap;">
            <div>
                <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Reseller</h1>
                <p style="margin:4px 0 0; font-size:13px; color:#757575;">Pantau & tangguhkan Sócio. Aktivasi otomatis setelah verifikasi email (PRD §52).</p>
            </div>
            <a href="{{ route('office.settings.index', '#grup-reseller') }}" class="rs-adm-btn" style="background:#fff; color:#26222f; border:1px solid #ddd; text-decoration:none;">Pengaturan Sócio</a>
        </div>

        {{-- Aktif --}}
        <div class="rs-adm-sec">
            <h2>Reseller Aktif ({{ $aktif->count() }})</h2>
            <p class="lede">Aktif otomatis setelah email terverifikasi — tanpa ACC manual. Tier dievaluasi dari Σ belanja reseller dalam window bergulir; purge permanen {{ $purgeDays }} hari sejak daftar bila belum pernah order.</p>
            @if ($aktif->isEmpty())
                <p class="rs-adm-empty">Belum ada reseller aktif.</p>
            @else
                <table class="rs-adm-table">
                    <tr><th>RESELLER</th><th>TIER</th><th style="text-align:right;">BELANJA WINDOW</th><th>DAFTAR SEJAK</th><th style="text-align:right;">AKSI</th></tr>
                    @foreach ($aktif as $c)
                        @php $t = $tiers[$c->user_id] ?? null; @endphp
                        <tr>
                            <td class="is-name">
                                <div style="font-weight:600; font-size:13.5px; color:#26222f;">{{ $c->user?->name ?? '(terhapus)' }}</div>
                                <div style="font-size:12px; color:#757575;">{{ $c->user?->email }}</div>
                            </td>
                            <td>
                                <span class="rs-adm-pill" style="background:{{ ['classic' => '#EAF6EE', 'silver' => '#EAF4FA', 'gold' => '#FBF3DF', 'platinum' => '#F0EAF6'][$t['tier']] ?? '#EEEEEE' }}; color:{{ ['classic' => '#167A3D', 'silver' => '#0C6FA6', 'gold' => '#8A6A15', 'platinum' => '#5B2E90'][$t['tier']] ?? '#555555' }};">
                                    {{ ['classic' => 'Sócio Classic', 'silver' => 'Sócio Silver', 'gold' => 'Sócio Gold', 'platinum' => 'Sócio Platinum'][$t['tier']] ?? 'Tanpa tier' }}
                                </span>
                            </td>
                            <td style="text-align:right; color:#26222f;" class="dv-mono">{{ format_rp((float) ($t['window'] ?? 0)) }}</td>
                            <td style="color:#555;">{{ $c->reseller_acc_at?->format('d/m/Y') ?? $c->created_at->format('d/m/Y') }}</td>
                            <td style="text-align:right;">
                                <form method="POST" action="{{ route('office.reseller.suspend', $c->user_id) }}">
                                    @csrf
                                    <button type="submit" class="rs-adm-btn is-suspend">Tangguhkan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>

        {{-- Ditangguhkan --}}
        <div class="rs-adm-sec" style="margin-bottom:0;">
            <h2>Ditangguhkan ({{ $ditangguhkan->count() }})</h2>
            <p class="lede">Aktifkan lagi = jatah purge {{ $purgeDays }} hari mulai dari nol (keputusan manual admin).</p>
            @if ($ditangguhkan->isEmpty())
                <p class="rs-adm-empty">Tidak ada.</p>
            @else
                <table class="rs-adm-table">
                    <tr><th>RESELLER</th><th style="text-align:right;">AKSI</th></tr>
                    @foreach ($ditangguhkan as $c)
                        <tr>
                            <td class="is-name">
                                <div style="font-weight:600; font-size:13.5px; color:#26222f;">{{ $c->user?->name ?? '(terhapus)' }}</div>
                                <div style="font-size:12px; color:#757575;">{{ $c->user?->email }}</div>
                            </td>
                            <td style="text-align:right;">
                                <form method="POST" action="{{ route('office.reseller.aktifkan', $c->user_id) }}">
                                    @csrf
                                    <button type="submit" class="rs-adm-btn is-acc">Aktifkan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>
    </div>
@endsection
