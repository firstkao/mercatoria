@extends('admin.layouts.admin')

@section('title', 'Spammers')

@section('content')
    <p class="font-mono text-[10px] uppercase tracking-[0.22em] text-ink/45">Keamanan</p>
    <h1 class="mt-2 font-display text-[1.5rem] font-semibold text-ink">Spammers</h1>

    <form method="POST" action="{{ route('office.spammers.store') }}" class="mt-4 flex flex-wrap items-end gap-2 rounded-xl border border-rule bg-white p-4">
        @csrf
        <input type="email" name="email" placeholder="Email" class="w-56 rounded-lg border border-rule px-5 py-4 text-sm text-ink">
        <input type="text" name="no_hp" placeholder="No HP" class="w-40 rounded-lg border border-rule px-5 py-4 text-sm text-ink">
        <input type="text" name="reason" placeholder="Alasan" class="flex-1 rounded-lg border border-rule px-5 py-4 text-sm text-ink">
        <button class="rounded-lg bg-black px-4 py-2 text-sm font-semibold tracking-[0.12em] text-white transition-colors hover:bg-ink">+ Tambah</button>
    </form>

    <div class="mt-4 overflow-x-auto rounded-xl border border-rule bg-white">
        <table class="w-full text-sm">
            <thead class="border-b border-rule text-left">
                <tr>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Email</th>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">No HP</th>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Alasan</th>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Status</th>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Diblokir</th>
                    <th class="px-5 py-4"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($spammers as $spammer)
                    <tr class="border-b border-rule/50">
                        <td class="px-5 py-4 text-ink">{{ $spammer->email ?? '—' }}</td>
                        <td class="px-5 py-4 text-ink/80">{{ $spammer->no_hp ?? '—' }}</td>
                        <td class="px-5 py-4 text-ink/70">{{ $spammer->reason ?? '—' }}</td>
                        <td class="px-5 py-4">
                            <span class="rounded px-2 py-0.5 text-[10px] font-semibold {{ $spammer->status === 'blocked' ? 'bg-[#E53935] text-white' : 'bg-paper text-ink/60' }}">
                                {{ ucfirst($spammer->status ?? '-') }}
                            </span>
                            @if ($spammer->isPermanent())
                                <span class="ml-1 rounded bg-ink px-2 py-0.5 text-[10px] font-semibold text-white">Permanen</span>
                            @endif
                        </td>
                        <td class="px-5 py-4 font-mono text-xs text-ink/55">{{ $spammer->banned_at?->format('d/m/Y') ?? '—' }}</td>
                        <td class="px-5 py-4 text-right">
                            @if ($spammer->status === 'blocked' && ! $spammer->isPermanent())
                                <form method="POST" action="{{ route('office.spammers.unblock', $spammer) }}" class="inline">
                                    @csrf
                                    <button class="text-sm font-medium text-link underline decoration-link/35 underline-offset-4"
                                            data-confirm="Unblock identitas ini?" data-confirm-title="Unblock" data-confirm-text="Unblock">
                                        Unblock
                                    </button>
                                </form>
                            @elseif ($spammer->isPermanent() && $spammer->status === 'blocked')
                                <span class="text-xs text-ink/45">Batas unblock habis</span>
                            @endif
                            @php($spammerUser = \App\Models\User::where('email', $spammer->email)->first())
                            @if ($spammerUser && \Illuminate\Support\Facades\Route::has('office.users.forever-delete'))
                                <button type="button" class="ml-2 text-sm font-semibold text-danger hover:underline"
                                        onclick="document.getElementById('fdel-{{ $spammer->id }}').showModal()">
                                    Forever Delete
                                </button>
                                <dialog id="fdel-{{ $spammer->id }}" class="m-auto w-[calc(100%-2rem)] max-w-md max-h-[90vh] overflow-y-auto rounded-2xl border border-rule p-0 shadow-2xl backdrop:bg-black/50">
                                    <form method="POST" action="{{ route('office.users.forever-delete', $spammerUser) }}" class="p-6">
                                        @csrf
                                        <p class="text-sm font-semibold text-ink">Forever Delete &ldquo;{{ $spammerUser->name }}&rdquo;?</p>
                                        <p class="mt-1 text-xs text-ink/60">Tidak dapat dibatalkan. Ketik email persis untuk konfirmasi.</p>
                                        <input type="text" name="confirm_email" placeholder="{{ $spammerUser->email }}" required
                                               oninput="this.form.querySelector('[type=submit]').disabled = this.value !== '{{ $spammerUser->email }}'"
                                               class="mt-2 w-full rounded-lg border border-rule px-5 py-4 text-sm text-ink">
                                        <div class="mt-3 flex justify-end gap-2">
                                            <button type="button" class="rounded-lg border border-rule px-3 py-1.5 text-xs font-semibold text-ink" onclick="document.getElementById('fdel-{{ $spammer->id }}').close()">Batal</button>
                                            <button type="submit" disabled class="rounded-lg bg-[#E53935] px-3 py-1.5 text-xs font-semibold text-white">Hapus Permanen</button>
                                        </div>
                                    </form>
                                </dialog>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-sm text-ink/45">Belum ada data spammer.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">
        <h2 class="font-display text-xl font-semibold text-ink">IP terban</h2>
        <p class="mt-1 max-w-[70ch] text-xs leading-5 text-ink/60">
            Terpisah dari identitas di atas. Bebaskan satu per satu setelah pelanggan menghubungi CS.
            Daftar ini tidak punya relasi ke baris spammer, jadi pembersihan massal akan ikut membebaskan
            IP pengunjung lain yang kebetulan memakai perangkat sama.
        </p>
    </div>

    <div class="mt-3 overflow-x-auto rounded-xl border border-rule bg-white">
        <table class="w-full text-sm">
            <thead class="border-b border-rule text-left">
                <tr>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">IP</th>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Percobaan</th>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Terakhir</th>
                    <th class="px-5 py-4 font-mono text-[10px] uppercase tracking-[0.14em] text-ink/55">Berlaku sampai</th>
                    <th class="px-5 py-4"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ipBans as $ban)
                    <tr class="border-b border-rule/50">
                        <td class="px-5 py-4 font-mono text-xs text-ink">{{ $ban->ip_address }}</td>
                        <td class="px-5 py-4 font-mono text-xs text-ink/70">{{ $ban->attempt_count }}x</td>
                        <td class="px-5 py-4 font-mono text-xs text-ink/55">{{ $ban->last_attempt_at?->format('d/m/Y H:i') ?? '—' }}</td>
                        <td class="px-5 py-4 font-mono text-xs text-ink/55">{{ $ban->expires_at?->format('d/m/Y H:i') ?? 'Tanpa batas' }}</td>
                        <td class="px-5 py-4 text-right">
                            <form method="POST" action="{{ route('office.spammers.ips.destroy', $ban) }}" class="inline">
                                @csrf
                                @method('DELETE')
                                <button class="text-sm font-medium text-link underline decoration-link/35 underline-offset-4"
                                        data-confirm="Bebaskan IP {{ $ban->ip_address }}?" data-confirm-title="Bebaskan IP" data-confirm-text="Bebaskan">
                                    Bebaskan
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-sm text-ink/45">Tidak ada IP terban.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $spammers->links() }}</div>
@endsection
