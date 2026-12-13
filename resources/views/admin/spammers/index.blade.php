@extends('admin.layouts.admin')

@section('title', 'Spammer')

@section('content')
<style>
    .sp-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:38px; padding:0 20px;
              border-radius:9999px; font-size:14px; font-weight:600; cursor:pointer; }
    .sp-btn-primary { background:#26222f; color:#fff; border:1px solid #26222f; }
    .sp-btn-primary:hover { background:#3F3A4A; border-color:#3F3A4A; }
    .sp-btn-ghost { background:#fff; color:#555; border:1px solid #ddd; height:34px; padding:0 16px; font-size:13px; font-weight:500; }
    .sp-btn-ghost:hover { border-color:#757575; }
    .sp-btn-danger { background:#FFF5F5; color:#9E2B25; border:1px solid #F3C4C4; height:34px; padding:0 16px; font-size:13px; font-weight:500; }
    .sp-btn-danger:hover { border-color:#9E2B25; }
    .sp-sub { background:#F9FAFB; border:1px solid #F9FAFB; border-radius:12px; padding:16px 20px; }
    .sp-label { display:block; font-size:12px; font-weight:500; color:#757575; margin-bottom:6px; }
    .sp-input { border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px; box-sizing:border-box; }
</style>
@php
    $stats = [
        'blocked' => $spammers->where('status', 'blocked')->count(),
        'ips' => $ipBans->count(),
    ];
@endphp

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Spammer</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">Kelola identitas dan IP yang diblokir.</p>
        </div>
        <div style="display:flex; gap:8px;">
            <span style="background:#FFF5F5; color:#9E2B25; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['blocked'] }} Diblokir</span>
            <span style="background:#F9FAFB; color:#555; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ $stats['ips'] }} IP Terban</span>
        </div>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Tambah Spammer</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Email &amp; No HP wajib diisi.</p>
        </div>
        <form method="POST" action="{{ route('office.spammers.store') }}" style="padding:20px;">
            @csrf
            @if ($errors->any())
                <div style="background:#FFF5F5; border:1px solid #F3C4C4; color:#9E2B25; padding:12px 16px; border-radius:12px; margin-bottom:16px; font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <div class="sp-sub" style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
                <div>
                    <label class="sp-label">Email</label>
                    <input type="email" name="email" placeholder="cth: nakal@example.com" class="sp-input" style="width:220px;" required>
                </div>
                <div>
                    <label class="sp-label">No HP</label>
                    <input type="text" name="no_hp" placeholder="cth: 08xxxxxxxxxx" class="sp-input" style="width:160px;" required>
                </div>
                <div style="flex:1; min-width:200px;">
                    <label class="sp-label">Alasan</label>
                    <input type="text" name="reason" placeholder="cth: Penipuan refund berulang" class="sp-input" style="width:100%;">
                </div>
            </div>

            <div style="margin-top:16px;">
                <button type="submit" class="sp-btn sp-btn-primary">
                    <i class="bi bi-plus-lg"></i>Tambah
                </button>
            </div>
        </form>
    </div>

    {{-- Tabel Spammers --}}
    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05); margin-bottom:24px;">
        <div style="padding:16px 20px; border-bottom:1px solid #F9FAFB;">
            <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">Daftar Spammer</h2>
            <p style="margin:4px 0 0; font-size:12px; color:#757575;">Identitas yang diblokir dari belanja.</p>
        </div>
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Email</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">No HP</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Alasan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Status</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Diblokir</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($spammers as $spammer)
                        <tr style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:16px 20px; color:#26222f;">{{ $spammer->email ?? '—' }}</td>
                            <td style="padding:16px 20px; color:#555;">{{ $spammer->no_hp ?? '—' }}</td>
                            <td style="padding:16px 20px; color:#555;">{{ ['no_purchase_3x' => 'Tanpa pembelian 3x', 'manual' => 'Manual', 'auto_ban' => 'Blokir otomatis'][$spammer->reason] ?? $spammer->reason ?? '—' }}</td>
                            <td style="padding:16px 20px;">
                                @if ($spammer->status === 'blocked')
                                    <span style="background:#FFF5F5; color:#9E2B25; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">Diblokir</span>
                                @else
                                    <span style="background:#F9FAFB; color:#555; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ ucfirst($spammer->status ?? '-') }}</span>
                                @endif
                                @if ($spammer->isPermanent())
                                    <span style="background:#26222f; color:#fff; font-size:12px; font-weight:600; padding:4px 10px; border-radius:9999px; margin-left:4px;">Permanen</span>
                                @endif
                            </td>
                            <td style="padding:16px 20px; font-size:13px; color:#757575;">{{ $spammer->banned_at?->format('d/m/Y') ?? '—' }}</td>
                            <td style="padding:16px 20px; text-align:right;">
                                @if ($spammer->status === 'blocked' && ! $spammer->isPermanent())
                                    <form method="POST" action="{{ route('office.spammers.unblock', $spammer) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" class="sp-btn sp-btn-ghost">
                                            Buka Blokir
                                        </button>
                                    </form>
                                @elseif ($spammer->isPermanent() && $spammer->status === 'blocked')
                                    <span style="font-size:12px; color:#757575;">Batas unblock habis</span>
                                @endif
                                @php($spammerUser = \App\Models\User::where('email', $spammer->email)->first())
                                @if ($spammerUser && \Illuminate\Support\Facades\Route::has('office.users.forever-delete'))
                                    <button type="button" class="sp-btn sp-btn-danger" style="margin-left:8px;"
                                            onclick="document.getElementById('fdel-{{ $spammer->id }}').showModal()">
                                        Forever Delete
                                    </button>
                                    <dialog id="fdel-{{ $spammer->id }}" style="margin:auto; width:calc(100% - 2rem); max-width:400px; border:1px solid #ddd; border-radius:16px; padding:0; box-shadow:0 25px 50px rgba(0,0,0,0.15);">
                                        <form method="POST" action="{{ route('office.users.forever-delete', $spammerUser) }}" style="padding:24px;">
                                            @csrf
                                            <p style="margin:0; font-size:15px; font-weight:600; color:#26222f;">Forever Delete "{{ $spammerUser->name }}"?</p>
                                            <p style="margin:8px 0 0; font-size:13px; color:#757575;">Tidak dapat dibatalkan. Ketik email persis untuk konfirmasi.</p>
                                            <input type="text" name="confirm_email" placeholder="{{ $spammerUser->email }}" required
                                                   oninput="this.form.querySelector('[type=submit]').disabled = this.value !== '{{ $spammerUser->email }}'"
                                                   style="width:100%; border:1px solid #ddd; border-radius:8px; padding:10px 12px; font-size:14px; margin-top:12px; box-sizing:border-box;">
                                            <div style="margin-top:16px; display:flex; justify-content:flex-end; gap:8px;">
                                                <button type="button" onclick="document.getElementById('fdel-{{ $spammer->id }}').close()" class="sp-btn sp-btn-ghost">Batal</button>
                                                <button type="submit" disabled class="sp-btn sp-btn-danger">Hapus Permanen</button>
                                            </div>
                                        </form>
                                    </dialog>
                                @endif
                            </td>
                        </tr>
                        @if ($spammer->ips->isNotEmpty())
                            <tr>
                                <td colspan="6" style="padding:8px 20px 16px; background:#F9FAFB;">
                                    <div style="font-size:11px; font-weight:600; letter-spacing:0.08em; text-transform:uppercase; color:#757575; margin-bottom:6px;">IP terkait — masih ter-ban</div>
                                    <div style="display:flex; flex-wrap:wrap; gap:8px;">
                                        @forelse ($spammer->ips as $linkedIp)
                                            <span style="display:inline-flex; align-items:center; gap:8px; border:1px solid #ddd; background:#fff; border-radius:9999px; padding:4px 6px 4px 12px; font-size:13px; color:#26222f;">
                                                {{ $linkedIp->ip_address }}
                                                <span style="color:#757575; font-size:12px;">{{ $linkedIp->attempt_count }}x{{ $linkedIp->expires_at ? ' · s/d '.$linkedIp->expires_at->format('d/m') : '' }}</span>
                                                <form method="POST" action="{{ route('office.spammers.ips.destroy', $linkedIp) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Bebaskan IP ini"
                                                            style="border:1px solid #ddd; background:#fff; color:#555; border-radius:9999px; padding:2px 10px; font-size:12px; cursor:pointer;">
                                                        Bebaskan
                                                    </button>
                                                </form>
                                            </span>
                                        @empty
                                            <span style="font-size:13px; color:#757575;">Tidak ada IP aktif terkait.</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="6" style="padding:48px 20px; text-align:center; color:#757575;"><i class="bi bi-slash-circle" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>Belum ada data spammer.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- IP Terban --}}
    <div style="margin-bottom:16px;">
        <h2 style="margin:0; font-size:16px; font-weight:700; color:#26222f;">IP Terban</h2>
        <p style="margin:4px 0 0; font-size:13px; color:#757575; max-width:600px;">
            Terpisah dari identitas di atas — bebaskan satu per satu setelah pelanggan menghubungi CS.
        </p>
    </div>

    <div style="background:#fff; border:1px solid #ddd; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">IP</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Percobaan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Terakhir</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Berlaku sampai</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#555; text-transform:uppercase; letter-spacing:0.08em;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ipBans as $ban)
                        <tr style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:16px 20px; font-size:13px; color:#26222f;">{{ $ban->ip_address }}</td>
                            <td style="padding:16px 20px; color:#555;">{{ $ban->attempt_count }}x</td>
                            <td style="padding:16px 20px; font-size:13px; color:#757575;">{{ $ban->last_attempt_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td style="padding:16px 20px; font-size:13px; color:#757575;">{{ $ban->expires_at?->format('d/m/Y H:i') ?? 'Tanpa batas' }}</td>
                            <td style="padding:16px 20px; text-align:right;">
                                <form method="POST" action="{{ route('office.spammers.ips.destroy', $ban) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="sp-btn sp-btn-ghost">
                                        Bebaskan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:48px 20px; text-align:center; color:#757575;"><i class="bi bi-globe" style="font-size:40px; display:block; margin-bottom:8px; color:#ddd;"></i>Tidak ada IP terban.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:20px; margin-bottom:8px;">
        {{ $ipBans->links('pagination::admin-pager') }}
    </div>

    <div style="margin-top:20px;">
        {{ $spammers->links('pagination::admin-pager') }}
    </div>

</div>
@endsection
