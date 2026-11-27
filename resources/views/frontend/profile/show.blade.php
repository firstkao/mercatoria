@extends('layouts.app')

@section('title', 'Dashboard — MERCATORIA')

@section('content')
    @include('frontend.partials._account-style')

    <style>
        /* Absen Harian — scoped ke kartu ini (dipakai di /dashboard & modal-nya). */
        .ci-desc { margin: 0 0 12px; font-size: 13px; color: #555; }
        .ci-track { display: grid; grid-template-columns: repeat(7, 1fr); gap: 6px; }
        .ci-day {
            border: 1px solid #ddd; border-radius: 8px; background: #fbfbfb;
            padding: 8px 4px; text-align: center; display: flex; flex-direction: column; gap: 2px;
        }
        .ci-day-n { font-size: 11px; color: #777; font-weight: 600; }
        .ci-day-r { font-size: 12px; color: #999; }
        .ci-day.is-on { border-color: #26222f; background: #26222f; }
        .ci-day.is-on .ci-day-n { color: rgba(255, 255, 255, 0.7); }
        .ci-day.is-on .ci-day-r { color: #fff; }
        .ci-day.is-bonus:not(.is-on) { border-color: #D4A017; }
        .ci-day.is-bonus.is-on { border-color: #D4A017; background: #D4A017; }
        .ci-day.is-bonus.is-on .ci-day-r { color: #26222f; font-weight: 700; }
        .ci-day.is-bonus.is-on .ci-day-n { color: rgba(38, 34, 47, 0.75); }
        .ci-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: 12px; flex-wrap: wrap; }
        .ci-streak { margin: 0; font-size: 13px; font-weight: 600; color: #26222f; }
        .ci-done { font-size: 13px; color: #1A7A3C; font-weight: 600; }
        .ci-flash { margin: 10px 0 0; font-size: 13px; color: #1A7A3C; font-weight: 600; }
        .ci-modal-text { margin: 0 0 16px; font-size: 14px; color: #555; }
        @media (max-width: 480px) {
            .ci-day-n { font-size: 10px; }
            .ci-day-r { font-size: 11px; }
        }
    </style>

    <div class="ac-box">

        <div class="ac-head">
            <div>
                <h1 class="ac-title">Dashboard</h1>
                <p class="ac-lead">Selamat datang, {{ $user->name }}</p>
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
            <div class="ac-note">
                <span>Kuota View: <b>{{ $kuotaViewUsed ?? 0 }}/{{ $kuotaViewTotal ?? 10 }}</b></span>
                @if (!empty($countdownState))
                    <span>{{ $countdownState }}</span>
                @endif
                @if ($kuotaHabis && !empty($waUrlPrefill))
                    <a href="{{ $waUrlPrefill }}" target="_blank" rel="noopener" class="ac-btn is-wa is-sm">WA</a>
                @endif
            </div>
        @endif

        @if (($userState ?? '') === 'blocked' && !empty($waUrlPrefill))
            <div class="ac-note">
                <span>Akun kamu sedang diblokir.</span>
                <a href="{{ $waUrlPrefill }}" target="_blank" rel="noopener" class="ac-btn is-wa is-sm">WA Admin</a>
            </div>
        @endif

        @isset($tierProgress)
            <div class="ac-progress">
                <div class="ac-progress-top">
                    <span>Progress Tier</span>
                    <span>
                        @if (!empty($tierProgress['current_tier']) && !empty($tierProgress['next_tier']))
                            {{ $tierProgress['current_tier'] }} → {{ $tierProgress['next_tier'] }}
                        @else
                            {{ format_rp($tierProgress['belanja'] ?? 0) }} / {{ format_rp($tierProgress['platinum'] ?? 0) }}
                        @endif
                    </span>
                </div>
                <div class="ac-progress-track">
                    <div class="ac-progress-fill" style="width: {{ $tierProgress['progress_pct'] ?? 0 }}%"></div>
                </div>
                @if (($tierProgress['belanja_sisa'] ?? null) !== null)
                    <p class="ac-progress-note">Sisa {{ format_rp($tierProgress['belanja_sisa']) }} ke tier berikutnya</p>
                @endif
            </div>
        @endisset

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
                <p class="ac-stat-v">{{ $undangBerhasil }} Berhasil</p>
            </div>
        </div>

        @include('frontend.partials._account-nav', ['active' => 'orders'])

        @php $ci = $checkin; @endphp
        <section class="ac-sec" id="ci-card">
            <div class="ac-sec-h">
                <h2>Absen Harian</h2>
                <a href="{{ route('profile.coins') }}" class="ac-link">Lihat Koin</a>
            </div>
            <p class="ci-desc">Absen tiap hari dapat <b>+1 koin</b>. Beruntun sampai hari ke-7 dapat <b>bonus +3 koin</b>.</p>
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
                        🔥 {{ $ci['streak'] }} hari beruntun
                    @else
                        Belum absen hari ini
                    @endif
                </p>
                @if ($ci['checked_in_today'])
                    <span class="ci-done">✓ Sudah absen hari ini</span>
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

        <section class="ac-sec">
            <div class="ac-sec-h">
                <h2>Tagihan Menunggu ({{ $tagihan->count() }})</h2>
                <a href="{{ route('orders.index') }}" class="ac-link">Lihat Semua</a>
            </div>

            @if ($tagihan->isEmpty())
                <div class="ac-empty">Tidak ada tagihan menunggu.</div>
            @else
                <div class="ac-rows">
                    @foreach ($tagihan as $order)
                        <div class="ac-row">
                            <div>
                                <p class="ac-row-t">{{ $order->no_order }}</p>
                                @if ($order->status === 'menunggu_pembayaran')
                                    <p class="ac-row-s">{{ format_rp($order->tagihan_web) }} · Menunggu Pembayaran</p>
                                @elseif ($order->status === 'menunggu_denda')
                                    <p class="ac-row-s">Denda {{ format_rp($order->penalty_amount) }} · Menunggu Denda</p>
                                @else
                                    <p class="ac-row-s">Menunggu Pelunasan & CO Marketplace</p>
                                @endif
                            </div>
                            @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
                                <a href="{{ route('orders.pay', $order->no_order) }}" class="ac-btn is-sm">Bayar</a>
                            @else
                                <a href="{{ route('orders.show', $order->no_order) }}" class="ac-btn is-sm">Lihat</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="ac-sec">
            <div class="ac-sec-h">
                <h2>Daftar Pesanan Saya</h2>
                <a href="{{ route('orders.index') }}" class="ac-link">Lihat Semua</a>
            </div>
            @forelse ($orders as $order)
                @if ($loop->first)<div class="ac-rows">@endif
                <div class="ac-row">
                    <div>
                        <p class="ac-row-t">{{ $order->no_order }}</p>
                        <p class="ac-row-s">{{ $order->created_at->format('d M Y') }} · {{ format_rp($order->total) }}</p>
                    </div>
                    <div class="ac-row-end">
                        <x-order-status-badge :status="$order->status" />
                        @if (in_array($order->status, ['menunggu_pembayaran', 'menunggu_denda'], true))
                            <a href="{{ route('orders.pay', $order->no_order) }}" class="ac-link">Bayar</a>
                        @else
                            <a href="{{ route('orders.show', $order->no_order) }}" class="ac-link">Lihat</a>
                        @endif
                    </div>
                </div>
                @if ($loop->last)</div>@endif
            @empty
                <div class="ac-empty is-cta">Belum ada pesanan.</div>
                <div class="ac-empty-cta"><a href="/" class="ac-btn is-ghost is-sm">Mulai Belanja</a></div>
            @endforelse
        </section>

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
                        read.addEventListener('auxclick', markSeen);   // klik tengah / buka di tab baru
                    }
                    modal.addEventListener('close', markSeen);          // Esc
                })();
            </script>
        @endif
    </div>
@endsection
