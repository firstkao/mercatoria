@extends('layouts.app')

@section('title', 'Dashboard — MERCATORIA')

@section('content')
    @include('frontend.partials._account-style')

    <div class="ac-box">

        <div class="ac-head">
            <div>
                <h1 class="ac-title">Selamat datang, {{ explode(' ', trim($user->name))[0] }}</h1>
                <div class="ac-meta">
                    <x-user-badge :value="$stateBadge" type="state" />
                    @if ($tierBadge)
                        <x-user-badge :value="$tierBadge" type="tier" />
                    @endif
                    <span>Terdaftar sejak {{ $user->created_at->format('d F Y') }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ac-btn is-ghost is-sm">Keluar</button>
            </form>
        </div>

        @if (in_array($userState ?? '', ['crush', 'ex', 'ons']))
            @php $kuotaHabis = ($kuotaViewUsed ?? 0) >= ($kuotaViewTotal ?? 10); @endphp
            <div class="ac-note {{ $kuotaHabis ? 'is-warn' : '' }}">
                <span>Kuota View: <b>{{ $kuotaViewUsed ?? 0 }}/{{ $kuotaViewTotal ?? 10 }}</b></span>
                @if (!empty($countdownState))
                    <span>{{ $countdownState }}</span>
                @endif
                @if ($kuotaHabis && !empty($waUrlPrefill))
                    <a href="{{ $waUrlPrefill }}" target="_blank" rel="noopener" class="ac-btn is-wa is-sm">Hubungi via WA</a>
                @endif
            </div>
        @endif

        @if (($userState ?? '') === 'blocked' && !empty($waUrlPrefill))
            <div class="ac-note is-warn">
                <span>Akun kamu sedang diblokir.</span>
                <a href="{{ $waUrlPrefill }}" target="_blank" rel="noopener" class="ac-btn is-wa is-sm">WA Admin</a>
            </div>
        @endif

        @if (session('error'))
            <div class="ac-note is-warn">{{ session('error') }}</div>
        @endif

        {{-- ── Bento kerja: tagihan terutama, satu tugas satu petak ── --}}
        <div class="ac-bento">

            <section class="ac-tile is-w2">
                <div class="ac-tile-h">
                    <h2>Tagihan Menunggu <em>({{ $tagihan->count() }})</em></h2>
                    <a href="{{ route('orders.index') }}">Semua pesanan</a>
                </div>

                @if ($tagihan->isEmpty())
                    <div class="ac-empty">Tidak ada tagihan menunggu — semua pesananmu aman.</div>
                @else
                    @foreach ($tagihan as $order)
                        <div class="ac-bill">
                            <div class="ac-bill-main">
                                <p class="ac-row-t">{{ $order->no_order }}</p>
                                @if ($order->status === 'menunggu_pembayaran')
                                    <p class="ac-row-s">DP 50% · Menunggu pembayaran</p>
                                @elseif ($order->status === 'menunggu_denda')
                                    <p class="ac-row-s">Denda keterlambatan · Menunggu denda</p>
                                @else
                                    <p class="ac-row-s">Menunggu pelunasan & CO Marketplace</p>
                                @endif
                            </div>
                            @if ($order->status === 'menunggu_pembayaran')
                                <div class="ac-bill-amt"><p class="ac-row-amt">{{ format_rp($order->tagihan_web) }}</p></div>
                            @elseif ($order->status === 'menunggu_denda')
                                <div class="ac-bill-amt"><p class="ac-row-amt">{{ format_rp($order->penalty_amount) }}</p></div>
                            @endif
                            @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
                                <a href="{{ route('orders.pay', $order->no_order) }}" class="ac-btn is-sm">Bayar</a>
                            @else
                                <a href="{{ route('orders.show', $order->no_order) }}" class="ac-btn is-ghost is-sm">Lihat</a>
                            @endif
                        </div>
                    @endforeach
                @endif
            </section>

            <section class="ac-tile" id="ci-card">
                <div class="ac-tile-h">
                    <h2>Koin &amp; Absen</h2>
                    <a href="{{ route('profile.coins') }}">Riwayat</a>
                </div>
                @php $ci = $checkin; @endphp
                <p class="ac-stat-v" style="margin-top:0">{{ number_format($coinBalance, 0, ',', '.') }}</p>
                <p class="ci-desc">Saldo koinmu. Absen tiap hari dapat <b>+1 koin</b>; beruntun sampai hari ke-7 dapat <b>bonus +3 koin</b>.</p>
                <div class="ci-track" id="ci-track">
                    @for ($i = 1; $i <= 7; $i++)
                        <div class="ci-day {{ $i <= $ci['day_in_cycle'] ? 'is-on' : '' }} {{ $i === 7 ? 'is-bonus' : '' }}">
                            <span class="ci-day-n">H{{ $i }}</span>
                            <span class="ci-day-r">+{{ $i === 7 ? '3' : '1' }}</span>
                        </div>
                    @endfor
                </div>
                <div class="ci-foot">
                    <p class="ci-streak" id="ci-streak">
                        @if ($ci['streak'] > 0)
                            {{ $ci['streak'] }} hari beruntun
                        @else
                            Belum absen hari ini
                        @endif
                    </p>
                    @if ($ci['checked_in_today'])
                        <span class="ci-done">Sudah absen hari ini</span>
                    @else
                        <form method="POST" action="{{ route('checkin.store') }}" id="ci-form">
                            @csrf
                            <button type="submit" class="ac-btn is-sm" id="ci-btn">Absen Sekarang</button>
                        </form>
                    @endif
                </div>
                @if (session('checkin_flash'))
                    <p class="ci-flash">{{ session('checkin_flash') }}</p>
                @endif
            </section>

            @isset($tierProgress)
                <section class="ac-tile is-w2">
                    <div class="ac-tile-h">
                        <h2>Progress Tier</h2>
                    </div>
                    <div class="ac-progress-top">
                        <span>
                            @if (!empty($tierProgress['current_tier']) && !empty($tierProgress['next_tier']))
                                <b>{{ $tierProgress['current_tier'] }}</b> → {{ $tierProgress['next_tier'] }}
                            @else
                                {{ format_rp($tierProgress['belanja'] ?? 0) }} / {{ format_rp($tierProgress['platinum'] ?? 0) }}
                            @endif
                        </span>
                        <span><b>{{ (int) ($tierProgress['progress_pct'] ?? 0) }}%</b></span>
                    </div>
                    <div class="ac-progress-track">
                        <div class="ac-progress-fill" style="width: {{ $tierProgress['progress_pct'] ?? 0 }}%"></div>
                    </div>
                    @if (($tierProgress['belanja_sisa'] ?? null) !== null)
                        <p class="ac-progress-note">Sisa {{ format_rp($tierProgress['belanja_sisa']) }} ke tier berikutnya</p>
                    @endif
                </section>
            @endisset

            <section class="ac-tile">
                <div class="ac-tile-h">
                    <h2>Undang Teman</h2>
                    <a href="{{ route('profile.referral') }}">Riwayat</a>
                </div>
                <p class="ac-stat-v">{{ $undangBerhasil }} <span class="ac-stat-d" style="display:inline">teman bergabung</span></p>
                <p class="ac-progress-note">Kode referralmu <b style="color:#26222f">{{ $user->referral_code }}</b> — kodenya ikut terpasang otomatis di tiap undangan.</p>
                <div><button type="button" class="ac-btn is-ghost is-sm" data-copy-referral="{{ $user->referral_code }}">Salin Kode</button></div>
            </section>

            <section class="ac-tile is-w3">
                <div class="ac-tile-h">
                    <h2>Pesanan Terakhir</h2>
                    <a href="{{ route('orders.index') }}">Semua pesanan</a>
                </div>
                @forelse ($orders as $order)
                    @if ($loop->first)<div class="ac-rows" style="margin:0 -22px -22px">@endif
                    <div class="ac-row">
                        <div>
                            <p class="ac-row-t">{{ $order->no_order }}</p>
                            <p class="ac-row-s">{{ $order->created_at->format('d M Y') }}</p>
                        </div>
                        <p class="ac-row-amt">{{ format_rp($order->total) }}</p>
                        <div class="ac-row-end">
                            <x-order-status-badge :status="$order->status" />
                            @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
                                <a href="{{ route('orders.pay', $order->no_order) }}" class="ac-link">Bayar</a>
                            @else
                                <a href="{{ route('orders.show', $order->no_order) }}" class="ac-link">Detail</a>
                            @endif
                        </div>
                    </div>
                    @if ($loop->last)</div>@endif
                @empty
                    <div class="ac-empty is-cta">Belum ada pesanan.</div>
                    <div class="ac-empty-cta"><a href="{{ route('catalog.all') }}" class="ac-btn is-ghost is-sm">Mulai Belanja</a></div>
                @endforelse
            </section>

        </div>

        {{-- ── Strip ukur: 4 sel ber-garis menutup viewport bento ── --}}
        <div class="ac-stats">
            <div class="ac-stat">
                <p class="ac-stat-l">Total Pesanan</p>
                <p class="ac-stat-v">{{ $totalOrders }}</p>
            </div>
            <div class="ac-stat">
                <p class="ac-stat-l">Total Belanja</p>
                <p class="ac-stat-v">{{ format_rp($totalBelanja) }}</p>
            </div>
            <div class="ac-stat">
                <p class="ac-stat-l">Koin Aktif</p>
                <p class="ac-stat-v">{{ number_format($coinBalance, 0, ',', '.') }}</p>
            </div>
            <div class="ac-stat">
                <p class="ac-stat-l">Undang Teman</p>
                <p class="ac-stat-v">{{ $undangBerhasil }}</p>
            </div>
        </div>

        <script>
            // Salin kode referral dari petak Undang Teman (dengan fallback tanpa clipboard API).
            (function () {
                var btn = document.querySelector('[data-copy-referral]');
                if (!btn) return;
                btn.addEventListener('click', function () {
                    var code = btn.getAttribute('data-copy-referral');
                    function done() {
                        var old = btn.textContent;
                        btn.textContent = 'Tersalin!';
                        setTimeout(function () { btn.textContent = old; }, 1600);
                    }
                    function fallback() {
                        var ta = document.createElement('textarea');
                        ta.value = code;
                        document.body.appendChild(ta);
                        ta.select();
                        try { document.execCommand('copy'); } catch (e) {}
                        document.body.removeChild(ta);
                        done();
                    }
                    if (navigator.clipboard && navigator.clipboard.writeText) {
                        navigator.clipboard.writeText(code).then(done, fallback);
                    } else {
                        fallback();
                    }
                });
            })();
        </script>

        @if ($showCheckinModal)
            <dialog id="ci-modal" class="ac-modal">
                <div class="ac-modal-body">
                    <h3 class="ac-modal-title">Absen Harian</h3>
                    <p class="ci-modal-text">Absen sekarang dan dapat <b>+1 koin</b> hari ini. Beruntun 7 hari = <b>bonus +3 koin</b>.</p>
                    <div class="ac-modal-actions">
                        <button type="button" id="ci-modal-later" class="ac-btn is-ghost is-sm">Nanti Saja</button>
                        <button type="button" id="ci-modal-go" class="ac-btn is-sm">Absen Sekarang (+1)</button>
                    </div>
                </div>
            </dialog>
            <script>
                (function () {
                    var modal = document.getElementById('ci-modal');
                    var go = document.getElementById('ci-modal-go');
                    var later = document.getElementById('ci-modal-later');
                    if (!modal || typeof modal.showModal !== 'function') return;
                    modal.showModal();

                    later.addEventListener('click', function () { modal.close(); });

                    go.addEventListener('click', function () {
                        go.disabled = true;
                        go.textContent = 'Mengabsen…';
                        var fd = new FormData();
                        fd.append('_token', '{{ csrf_token() }}');
                        fetch('{{ route('checkin.store') }}', {
                            method: 'POST',
                            body: fd,
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                            credentials: 'same-origin'
                        })
                            .then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
                            .then(function () {
                                go.textContent = 'Dapat koin! +1';
                                // Kartu & slot streak di-render ulang server — reload ringan setelah feedback singkat.
                                setTimeout(function () { location.reload(); }, 700);
                            })
                            .catch(function () { location.reload(); });
                    });
                })();
            </script>
        @endif

        @if (method_exists($user, 'shouldSeeTour') && $user->shouldSeeTour())
            <dialog id="tour-modal" class="ac-modal">
                <div class="ac-modal-body">
                    <h3 class="ac-modal-title">Baru di Mercatoria?</h3>
                    <ol class="ac-ol">
                        <li><span class="ac-num">1.</span> <span><b>Pilih Merch IP Favoritmu</b> — Harga sudah termasuk ongkir CN-ID & bea.</span></li>
                        <li><span class="ac-num">2.</span> <span><b>Pilih Skema Pembayaran</b> — Full atau DP 50% via BCA, QRIS, atau ShopeePay.</span></li>
                        <li><span class="ac-num">3.</span> <span><b>Pilih Platform Pengiriman</b> — Toco atau Shopee.</span></li>
                        <li><span class="ac-num">4.</span> <span><b>Pantau Status</b> — Dari WH China sampai WH Indonesia.</span></li>
                        <li><span class="ac-num">5.</span> <span><b>Kuota Akun Baru</b> — Kamu punya kuota melihat 10 detail produk.</span></li>
                    </ol>
                    <div class="ac-modal-actions">
                        <a href="{{ route('page.cara-belanja') }}" id="tour-read" class="ac-btn is-ghost is-sm">Baca Selengkapnya</a>
                        <form method="POST" action="{{ route('profile.tour-seen') }}">
                            @csrf
                            <button type="submit" class="ac-btn is-sm">Mengerti</button>
                        </form>
                    </div>
                </div>
            </dialog>
            <script>
                (function () {
                    var modal = document.getElementById('tour-modal');
                    if (!modal) return;
                    if (typeof modal.showModal === 'function') modal.showModal();

                    // Tandai "sudah dilihat" ke server: lewat tombol Mengerti (form), atau lewat
                    // Baca Selengkapnya / menutup dengan Esc (dikirim di latar belakang).
                    var seenUrl = '{{ route('profile.tour-seen') }}';
                    var token = '{{ csrf_token() }}';
                    var sent = false;

                    function markSeen() {
                        if (sent) return;
                        sent = true;
                        var fd = new FormData();
                        fd.append('_token', token);
                        if (navigator.sendBeacon) {
                            navigator.sendBeacon(seenUrl, fd);
                        } else {
                            fetch(seenUrl, { method: 'POST', body: fd, keepalive: true, credentials: 'same-origin' });
                        }
                    }

                    var read = document.getElementById('tour-read');
                    if (read) {
                        read.addEventListener('click', markSeen);
                        read.addEventListener('auxclick', markSeen); // klik tengah / buka di tab baru
                    }
                    modal.addEventListener('close', markSeen); // Esc
                })();
            </script>
        @endif
    </div>
@endsection
