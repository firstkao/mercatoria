@extends('layouts.app')

@section('title', 'Dashboard — MERCATORIA')

@section('content')
    @include('frontend.partials._account-style')

    @php
        // Sócio memakai tangga harga sendiri (Classic–Platinum), bukan rail tier MVP:
        // order reseller tidak pernah menambah belanja MVP, jadi rail MVP mustahil naik.
        $socioStatus = $reseller['status'] ?? null;
        $socioNow = $reseller ? collect($reseller['tiers'])->firstWhere('key', $reseller['current']) : null;
        $socioNext = $reseller ? collect($reseller['tiers'])->firstWhere('key', $reseller['next']) : null;
        $socioRate = fn ($v) => rtrim(rtrim(number_format((float) $v, 1, ',', '.'), '0'), ',');
    @endphp

    <div class="ac-box">

        <div class="ac-head">
            <a href="javascript:history.back()" class="ac-back" aria-label="Kembali"><i class="bi bi-arrow-left"></i></a>
            <div>
                <h1 class="ac-title">Dashboard</h1>
                <p class="ac-lead">Selamat datang, {{ $user->name }}</p>
                <div class="ac-meta">
                    <x-user-badge :value="$stateBadge" type="state" />
                    @if ($socioNow)
                        <x-user-badge :value="$socioNow['label']" type="tier" />
                    @elseif ($tierBadge)
                        <x-user-badge :value="$tierBadge" type="tier" />
                    @endif
                    <span>Terdaftar sejak {{ $user->created_at->translatedFormat('d F Y') }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}" class="ac-logout-desktop">
                @csrf
                <button type="submit" class="ac-btn is-ghost is-sm">Keluar</button>
            </form>
        </div>

        @if (! $user->hasVerifiedEmail())
            {{-- Banner verifikasi email kini dipasang global di layouts/app.blade.php
                 (semua halaman user) — tidak diduplikasi di sini. --}}
        @endif

        @if (in_array($userState ?? '', ['crush', 'ex', 'ons', 'grace']))
            @php $kuotaHabis = ($kuotaViewUsed ?? 0) >= ($kuotaViewTotal ?? 10); @endphp
            <div class="ac-note is-quota">
                <div class="ac-quota-meta">
                    <span>Kuota View: <b>{{ $kuotaViewUsed ?? 0 }}/{{ $kuotaViewTotal ?? 10 }}</b></span>
                    @if (!empty($countdownState))
                        <span>{{ $countdownState }}</span>
                    @endif
                </div>
                @if ($kuotaHabis)
                    {{-- Keputusan pemilik 19 Des 2026: reset kuota maksimal 1x per
                         bulan kalender — tombol WA minta reset hilang setelah jatah
                         bulan ini terpakai. --}}
                    @if (!empty($waUrlPrefill) && empty($resetBulanIni))
                        <a href="{{ $waUrlPrefill }}" target="_blank" rel="noopener" class="ac-btn is-wa is-sm">WA</a>
                    @elseif (!empty($resetBulanIni))
                        <span class="ac-note-quiet">Kuota sudah direset bulan ini — permintaan berikutnya bulan depan.</span>
                    @endif
                @endif
            </div>
        @endif

        @include('frontend.partials._ac-flash')

        @if (! $isReseller && $isBirthday)
            <div class="ac-bday">
                <div class="ac-bday-copy">
                    <p class="ac-bday-title">Selamat Ulang Tahun, {{ explode(' ', trim($user->name))[0] }}!</p>
                    <p class="ac-bday-sub">
                        Sebagai tanda terima kasih, Mercatoria memberikan hadiah spesial di hari ulang tahunmu:
                        bonus <b>{{ number_format($birthdayGift['coins'], 0, ',', '.') }} koin</b>@if ($birthdayGift['voucher'])
                        dan voucher belanja <b>{{ format_rp($birthdayGift['voucher']) }}</b> (min. belanja {{ format_rp($birthdayGift['min_belanja']) }})
                        @endif — otomatis masuk ke dompet akunmu, berlaku {{ $birthdayGift['expiry_days'] }} hari.
                    </p>
                </div>
                <a href="{{ route('profile.wallet') }}" class="ac-bday-btn">Lihat Hadiah</a>
            </div>
        @endif

        @if (($userState ?? '') === 'blocked' && !empty($waUrlPrefill))
            <div class="ac-note">
                <span>Akun kamu sedang diblokir.</span>
                <a href="{{ $waUrlPrefill }}" target="_blank" rel="noopener" class="ac-btn is-wa is-sm">WA Admin</a>
            </div>
        @endif

        @if ($reseller)
            <section class="soc" aria-labelledby="soc-title">
                <div class="soc-head">
                    <h2 id="soc-title">Harga Sócio</h2>
                    <p>Potongan berlaku otomatis di checkout, dihitung dari total belanja {{ $reseller['window_months'] }} bulan terakhir.</p>
                </div>

                <ol class="soc-board">
                    @foreach ($reseller['tiers'] as $tier)
                        @php $isNow = $tier['key'] === $reseller['current']; @endphp
                        <li class="soc-rung {{ $isNow ? 'is-now' : '' }}">
                            @if ($isNow)
                                <span class="soc-tag">Tier kamu</span>
                            @endif
                            <p class="soc-rung-k">{{ $tier['label'] }}</p>
                            <p class="soc-rung-v">
                                <span class="soc-n">{{ $socioRate($tier['diskon']) }}</span><span class="soc-u">%</span>
                            </p>
                            <p class="soc-rung-m">min. <span class="soc-n">{{ format_rp($tier['threshold']) }}</span></p>
                        </li>
                    @endforeach
                </ol>

                <div class="soc-meter">
                    <div class="soc-meter-top">
                        <span>Belanja {{ $reseller['window_months'] }} bulan terakhir</span>
                        <span class="soc-n">
                            {{ format_rp($reseller['belanja']) }}@if ($socioNext)<span class="soc-of"> / {{ format_rp($socioNext['threshold']) }}</span>@endif
                        </span>
                    </div>
                    <div class="soc-track" role="img" aria-label="Belanja {{ format_rp($reseller['belanja']) }}{{ $reseller['progress_pct'] > 0 ? ', '.$reseller['progress_pct'].'% menuju '.($socioNext['label'] ?? 'jenjang tertinggi') : '' }}">
                        <span class="soc-fill" style="width: {{ $reseller['progress_pct'] }}%"></span>
                    </div>
                    <p class="soc-note">
                        @if ($reseller['terkunci'])
                            Email <b>{{ $user->email }}</b> belum diverifikasi — harga Sócio baru berlaku setelah verifikasi.
                        @elseif ($socioStatus !== 'aktif')
                            Akun Sócio kamu sedang ditangguhkan. Harga khusus tidak berlaku sampai status dipulihkan admin.
                        @elseif ($socioNext)
                            <b>{{ format_rp($reseller['sisa']) }}</b> lagi ke {{ $socioNext['label'] }} ({{ $socioRate($socioNext['diskon']) }}%).
                        @elseif ($socioNow)
                            Kamu sudah di jenjang tertinggi — potongan {{ $socioRate($socioNow['diskon']) }}% berlaku di setiap order.
                        @endif
                    </p>
                </div>
            </section>
        @else
        @isset($tierProgress)
            @php
                // Rail tier absolut: posisi node = ambang settings relatif ke platinum;
                // fill = total belanja terhadap platinum (bukan sekadar progres ke tier berikutnya).
                $railPlatinum = (float) ($tierProgress['platinum'] ?? 0);
                $railSilverPct = $railPlatinum > 0 ? round((($tierProgress['silver'] ?? 0) / $railPlatinum) * 100, 1) : 20.0;
                $railGoldPct = $railPlatinum > 0 ? round(($tierProgress['gold'] / $railPlatinum) * 100, 1) : 40.0;
                $railFillPct = $railPlatinum > 0 ? round(min(100, max(0, ($tierProgress['belanja'] / $railPlatinum) * 100)), 1) : 0.0;
                $railCurrent = $tierProgress['current_tier'] ?? null;
                $railCurrentIdx = ['classic' => 0, 'silver' => 1, 'gold' => 2, 'platinum' => 3][$railCurrent] ?? -1;
                $railTiers = [
                    ['slug' => 'classic', 'label' => 'Classic', 'pct' => 0.0],
                    ['slug' => 'silver', 'label' => 'Silver', 'pct' => $railSilverPct],
                    ['slug' => 'gold', 'label' => 'Gold', 'pct' => $railGoldPct],
                    ['slug' => 'platinum', 'label' => 'Platinum', 'pct' => 100.0],
                ];
            @endphp
            <div class="ac-progress">
                <div class="ac-progress-top">
                    <span class="ac-progress-label">Progress Tier</span>
                    <span class="ac-progress-tiers">
                        @if (!empty($tierProgress['current_tier']))
                            <x-user-badge :value="'MVP '.ucfirst($tierProgress['current_tier'])" type="tier" />
                        @endif
                        @if (!empty($tierProgress['next_tier']))
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            <span class="ac-tier is-next">{{ ucfirst($tierProgress['next_tier']) }}</span>
                        @endif
                    </span>
                </div>
                <div class="ac-rail" role="img"
                     aria-label="Progress tier{{ $railCurrent ? ': '.ucfirst($railCurrent) : '' }}{{ !empty($tierProgress['next_tier']) ? ', menuju '.ucfirst($tierProgress['next_tier']) : '' }}">
                    <div class="ac-rail-track">
                        <div class="ac-rail-fill" style="width: {{ $railFillPct }}%"></div>
                        @foreach ($railTiers as $i => $t)
                            <span class="ac-rail-node {{ $i <= $railCurrentIdx ? 'is-reached' : '' }} {{ $i === $railCurrentIdx ? 'is-now' : '' }}"
                                  style="left: {{ $t['pct'] }}%"></span>
                        @endforeach
                    </div>
                    <div class="ac-rail-labels">
                        @foreach ($railTiers as $i => $t)
                            <span class="ac-rail-label {{ $i === $railCurrentIdx ? 'is-now' : '' }}" style="left: {{ $t['pct'] }}%">{{ $t['label'] }}</span>
                        @endforeach
                    </div>
                </div>
                @if (!empty($tierProgress['next_tier']) && ($tierProgress['belanja_sisa'] ?? null) !== null)
                    <p class="ac-progress-note">Sisa {{ format_rp($tierProgress['belanja_sisa']) }} ke tier {{ ucfirst($tierProgress['next_tier']) }} — dihitung dari belanja {{ $tierProgress['window_months'] }} bulan terakhir.</p>
                @elseif (empty($tierProgress['next_tier']))
                    <p class="ac-progress-note">Kamu sudah di tier tertinggi — Platinum.</p>
                @endif
                @if (!empty($tierProgress['drop_date']) && !empty($tierProgress['current_tier']))
                    <p class="ac-progress-note" style="color: #B45309;">
                        Tier {{ ucfirst($tierProgress['current_tier']) }}-mu diperkirakan berakhir {{ \Illuminate\Support\Carbon::parse($tierProgress['drop_date'])->translatedFormat('d F Y') }}{{ !empty($tierProgress['drop_deficit']) ? ' — pertahankan dengan belanja '.format_rp($tierProgress['drop_deficit']).' lagi' : '' }}.
                    </p>
                @endif
            </div>
        @endisset
        @endif

        <div class="ac-stats {{ $isReseller ? 'is-socio' : '' }}">
            <div class="ac-stat">
                <p class="ac-stat-l">Total Pesanan</p>
                <p class="ac-stat-v">{{ $totalOrders }}</p>
            </div>
            @if ($isReseller)
                <div class="ac-stat">
                    <p class="ac-stat-l">Belanja {{ $reseller['window_months'] }} Bulan</p>
                    <p class="ac-stat-v">{{ format_rp($reseller['belanja']) }}</p>
                </div>
                <div class="ac-stat">
                    <p class="ac-stat-l">Pesanan Selesai</p>
                    <p class="ac-stat-v">{{ $jumlahSelesai }}</p>
                </div>
            @else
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
            @endif
        </div>

        @unless ($isReseller)
        @php $ci = $checkin; @endphp
        <section class="ac-sec" id="ci-card">
            <div class="ac-sec-h">
                <h2>Absen Harian</h2>
                <a href="{{ route('profile.coins') }}" class="ac-link">Lihat Koin</a>
            </div>
            <div class="ac-body">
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
            </div>
        </section>

        @endunless

        {{-- Grid akses cepat (mobile: pengganti tab akun) --}}
        <div class="ac-quickgrid">
            <a href="{{ route('profile.edit') }}" class="ac-quickgrid__item">
                <i class="bi bi-person"></i>
                <span>Edit Profil</span>
            </a>
            @if (auth()->user()?->customer === null || in_array(auth()->user()->customer?->reseller_status, [null, 'none'], true))
                <a href="{{ route('profile.coins') }}" class="ac-quickgrid__item">
                    <i class="bi bi-coin"></i>
                    <span>Koin</span>
                </a>
                <a href="{{ route('profile.wallet') }}" class="ac-quickgrid__item">
                    <i class="bi bi-ticket-perforated"></i>
                    <span>Voucher</span>
                </a>
                <a href="{{ route('profile.referral') }}" class="ac-quickgrid__item">
                    <i class="bi bi-people"></i>
                    <span>Undang Teman</span>
                </a>
            @endif
        </div>

        @include('frontend.partials._account-nav', ['active' => 'tagihan'])

        <section class="ac-sec">
            <div class="ac-sec-h">
                <h2>Tagihan Menunggu ({{ $tagihan->count() }})</h2>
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

        @if ($isReseller && $pesananBerjalan->isNotEmpty())
            <section class="ac-sec">
                <div class="ac-sec-h">
                    <h2>Sedang di Jalan ({{ $jumlahBerjalan }})</h2>
                    <a href="{{ route('orders.index') }}" class="ac-link">Semua pesanan</a>
                </div>
                <div class="ac-rows">
                    @foreach ($pesananBerjalan as $order)
                        <div class="ac-row">
                            <div>
                                <p class="ac-row-t">{{ $order->no_order }}</p>
                                <p class="ac-row-s">
                                    {{ \App\Models\OrderStatus::tryFrom($order->status)?->label() ?? ucfirst(str_replace('_', ' ', $order->status)) }}
                                    · {{ format_rp($order->total) }}
                                </p>
                            </div>
                            <a href="{{ route('orders.show', $order->no_order) }}" class="ac-btn is-ghost is-sm">Lacak</a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Daftar pesanan lengkap pindah ke tab "Pesanan Saya" (orders.index) —
             dashboard kini fokus tagihan saja. --}}

        @if (! $isReseller && $showCheckinModal)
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

        @if ($user->shouldSeeSocialFollowPrompt())
            {{-- Keputusan desain: ajakan follow sosmed — opsional (Lewati/X ada),
                 +1 koin per platform sekali guard, link dari Pengaturan (url_*). --}}
            <dialog id="social-follow-modal" class="ac-modal">
                <div class="ac-modal-body">
                    <h3 class="ac-modal-title">Mau Kabar Kita Lebih Dekat?</h3>
                    <p style="margin:0 0 14px;font-size:14px;line-height:1.65;color:#555;">
                        Follow sosmed Mercatoria biar gak ketinggalan info pre-order & barang baru —
                        masing-masing <b>+1 koin</b> untukmu.
                    </p>
                    <ul style="list-style:none;margin:0 0 16px;padding:0;display:grid;gap:8px;">
                        @php
                            $socialIconMap = [
                                'instagram' => 'instagram',
                                'x' => 'twitter-x',
                                'threads' => 'threads',
                                'facebook' => 'facebook',
                                'wa_channel' => 'whatsapp',
                            ];
                        @endphp
                        @foreach ($user->socialFollowUnclaimed() as $key => $platform)
                            <li style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px 12px;border:1px solid #E1E4E8;border-radius:10px;">
                                <span style="display:flex;align-items:center;gap:8px;">
                                    <x-dynamic-component :component="'icons.' . ($socialIconMap[$key] ?? $key)" width="18" height="18" />
                                    <span style="font-size:14px;color:#3B3F4A;">{{ $platform['label'] }}</span>
                                </span>
                                <a href="{{ $platform['url'] }}" target="_blank" rel="noopener noreferrer" data-claim="{{ $key }}"
                                   class="ac-btn is-sm" style="text-decoration:none;white-space:nowrap;">
                                    Follow +1 Koin
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <div class="ac-modal-actions">
                        <form method="POST" action="{{ route('profile.social-follow.seen') }}">
                            @csrf
                            <button type="submit" class="ac-btn is-ghost is-sm">Lewati</button>
                        </form>
                    </div>
                </div>
            </dialog>
            <script>
                (function () {
                    var modal = document.getElementById('social-follow-modal');
                    if (!modal || typeof modal.showModal !== 'function') return;

                    // Modal tour tampil juga? Buka follow SETELAH tour ditutup — jangan rebutan.
                    var tour = document.getElementById('tour-modal');
                    if (tour) {
                        tour.addEventListener('close', function () { setTimeout(function () { modal.showModal(); }, 250); });
                    } else {
                        modal.showModal();
                    }

                    var token = '{{ csrf_token() }}';

                    // Follow = buka tab sosmed + catat klaim koin (sekali guard per platform).
                    modal.querySelectorAll('[data-claim]').forEach(function (btn) {
                        btn.addEventListener('click', function () {
                            if (btn.dataset.done) return;
                            btn.dataset.done = '1';
                            var platform = btn.dataset.claim;
                            var fd = new FormData();
                            fd.append('_token', token);
                            if (navigator.sendBeacon) {
                                navigator.sendBeacon('{{ url('profile/social-follow') }}/' + platform, fd);
                            } else {
                                fetch('{{ url('profile/social-follow') }}/' + platform, { method: 'POST', body: fd, keepalive: true, credentials: 'same-origin' });
                            }
                            btn.textContent = 'Dapat koin! +1';
                            btn.style.pointerEvents = 'none';
                            btn.style.opacity = '.6';
                        });
                    });

                    // Esc/tutup tanpa Lewati = tandai selesai (gak muncul lagi).
                    modal.addEventListener('close', function () {
                        if (modal.dataset.submitted) return;
                        var fd = new FormData();
                        fd.append('_token', token);
                        if (navigator.sendBeacon) {
                            navigator.sendBeacon('{{ route('profile.social-follow.seen') }}', fd);
                        } else {
                            fetch('{{ route('profile.social-follow.seen') }}', { method: 'POST', body: fd, keepalive: true, credentials: 'same-origin' });
                        }
                    });
                    modal.querySelectorAll('form[action="{{ route('profile.social-follow.seen') }}"] button').forEach(function (b) {
                        b.addEventListener('click', function () { modal.dataset.submitted = '1'; });
                    });
                })();
            </script>
        @endif
    </div>
@endsection