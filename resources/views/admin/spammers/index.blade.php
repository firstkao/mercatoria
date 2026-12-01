@extends('admin.layouts.admin')

@section('title', 'Spammer')

@section('content')
<div style="background:#F8F9FA; min-height:100vh; padding:24px;">

    {{-- Header --}}
    <div style="margin-bottom:40px;">
        <h1 style="margin:0; font-size:24px; font-weight:700; color:#26222f;">Spammer</h1>
        <p style="margin:4px 0 0; font-size:14px; color:#757575;">Kelola identitas dan IP yang diblokir</p>
    </div>

    {{-- Form Tambah --}}
    <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; padding:20px; margin-bottom:20px; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <h2 style="margin:0 0 16px; font-size:16px; font-weight:600; color:#26222f;">Tambah Spammer</h2>
        <form method="POST" action="{{ route('office.spammers.store') }}" style="display:flex; flex-wrap:wrap; align-items:flex-end; gap:12px;">
            @csrf
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Email</label>
                <input type="email" name="email" placeholder="email@example.com" 
                       style="width:220px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">No HP</label>
                <input type="text" name="no_hp" placeholder="08xxxxxxxxxx" 
                       style="width:160px; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
            </div>
            <div style="flex:1; min-width:200px;">
                <label style="display:block; font-size:13px; font-weight:500; color:#555; margin-bottom:6px;">Alasan</label>
                <input type="text" name="reason" placeholder="Alasan pemblokiran" 
                       style="width:100%; border:1px solid #ddd; border-radius:8px; padding:8px 12px; font-size:14px;">
            </div>
            <button type="submit" style="background:#26222f; color:#fff; border:none; border-radius:8px; padding:10px 20px; font-size:14px; font-weight:600; cursor:pointer;">
                + Tambah
            </button>
        </form>
    </div>

    {{-- Tabel Spammers --}}
    <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05); margin-bottom:24px;">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Email</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">No HP</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Alasan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Status</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Diblokir</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($spammers as $spammer)
                        <tr style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:16px 20px; color:#26222f;">{{ $spammer->email ?? '—' }}</td>
                            <td style="padding:16px 20px; color:#555;">{{ $spammer->no_hp ?? '—' }}</td>
                            <td style="padding:16px 20px; color:#757575;">{{ ['no_purchase_3x' => 'Tanpa pembelian 3x', 'manual' => 'Manual', 'auto_ban' => 'Blokir otomatis'][$spammer->reason] ?? $spammer->reason ?? '—' }}</td>
                            <td style="padding:16px 20px;">
                                @if ($spammer->status === 'blocked')
                                    <span style="background:#FEE2E2; color:#991B1B; font-size:11px; font-weight:600; padding:4px 10px; border-radius:9999px;">Diblokir</span>
                                @else
                                    <span style="background:#F9FAFB; color:#757575; font-size:11px; font-weight:600; padding:4px 10px; border-radius:9999px;">{{ ucfirst($spammer->status ?? '-') }}</span>
                                @endif
                                @if ($spammer->isPermanent())
                                    <span style="background:#26222f; color:#fff; font-size:11px; font-weight:600; padding:4px 10px; border-radius:9999px; margin-left:4px;">Permanen</span>
                                @endif
                            </td>
                            <td style="padding:16px 20px; font-size:13px; color:#757575;">{{ $spammer->banned_at?->format('d/m/Y') ?? '—' }}</td>
                            <td style="padding:16px 20px; text-align:right;">
                                @if ($spammer->status === 'blocked' && ! $spammer->isPermanent())
                                    <form method="POST" action="{{ route('office.spammers.unblock', $spammer) }}" style="display:inline;">
                                        @csrf
                                        <button type="submit" style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:6px 12px; font-size:13px; font-weight:500; cursor:pointer;">
                                            Buka Blokir
                                        </button>
                                    </form>
                                @elseif ($spammer->isPermanent() && $spammer->status === 'blocked')
                                    <span style="font-size:12px; color:#757575;">Batas unblock habis</span>
                                @endif
                                @php($spammerUser = \App\Models\User::where('email', $spammer->email)->first())
                                @if ($spammerUser && \Illuminate\Support\Facades\Route::has('office.users.forever-delete'))
                                    <button type="button" onclick="document.getElementById('fdel-{{ $spammer->id }}').showModal()"
                                            style="border:1px solid #F3C4C4; background:#FFF5F5; color:#9E2B25; border-radius:8px; padding:6px 12px; font-size:13px; font-weight:500; cursor:pointer; margin-left:8px;">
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
                                                <button type="button" onclick="document.getElementById('fdel-{{ $spammer->id }}').close()" 
                                                        style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:500; cursor:pointer;">Batal</button>
                                                <button type="submit" disabled style="background:#fff; color:#9E2B25; border:1px solid #F3C4C4; border-radius:8px; padding:8px 16px; font-size:13px; font-weight:600; cursor:pointer;">Hapus Permanen</button>
                                            </div>
                                        </form>
                                    </dialog>
                                @endif
                            </td>
                        </tr>
                        @if ($spammer->ips->isNotEmpty())
                            <tr>
                                <td colspan="6" style="padding:8px 20px 16px; background:#F9FAFB;">
                                    <div style="font-size:11px; font-weight:600; color:#757575; margin-bottom:6px;">IP terkait — masih ter-ban</div>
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
                            <td colspan="6" style="padding:48px 20px; text-align:center; color:#757575;">Belum ada data spammer.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- IP Terban --}}
    <div style="margin-bottom:16px;">
        <h2 style="margin:0; font-size:18px; font-weight:600; color:#26222f;">IP Terban</h2>
        <p style="margin:4px 0 0; font-size:13px; color:#757575; max-width:600px;">
            Terpisah dari identitas di atas. Bebaskan satu per satu setelah pelanggan menghubungi CS.
        </p>
    </div>

    <div style="background:#fff; border:1px solid #F9FAFB; border-radius:16px; overflow:hidden; box-shadow:0 1px 2px rgba(0,0,0,0.05);">
        <div style="overflow-x:auto;">
            <table style="width:100%; font-size:14px; border-collapse:collapse;">
                <thead>
                    <tr style="background:#F9FAFB; border-bottom:1px solid #F9FAFB;">
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">IP</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Percobaan</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Terakhir</th>
                        <th style="padding:12px 20px; text-align:left; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Berlaku sampai</th>
                        <th style="padding:12px 20px; text-align:right; font-size:11px; font-weight:600; color:#757575; text-transform:uppercase;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ipBans as $ban)
                        <tr style="border-bottom:1px solid #F9FAFB;">
                            <td style="padding:16px 20px; font-family:'Roboto Mono',monospace; font-size:13px; color:#26222f;">{{ $ban->ip_address }}</td>
                            <td style="padding:16px 20px; color:#555;">{{ $ban->attempt_count }}x</td>
                            <td style="padding:16px 20px; font-size:13px; color:#757575;">{{ $ban->last_attempt_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td style="padding:16px 20px; font-size:13px; color:#757575;">{{ $ban->expires_at?->format('d/m/Y H:i') ?? 'Tanpa batas' }}</td>
                            <td style="padding:16px 20px; text-align:right;">
                                <form method="POST" action="{{ route('office.spammers.ips.destroy', $ban) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" style="border:1px solid #ddd; background:#fff; color:#555; border-radius:8px; padding:6px 12px; font-size:13px; font-weight:500; cursor:pointer;">
                                        Bebaskan
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding:48px 20px; text-align:center; color:#757575;">Tidak ada IP terban.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top:20px; margin-bottom:8px;">
        {{ $ipBans->links() }}
    </div>

    <div style="margin-top:20px;">
        {{ $spammers->links() }}
    </div>

</div>
@endsection