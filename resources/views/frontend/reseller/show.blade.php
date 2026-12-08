@extends('layouts.app')

@section('title', 'Jadi Sócio Mercatoria')

@section('content')
    <style>
        .rs-wrap { max-width: 760px; margin: 0 auto; padding: 0 16px 56px; }
        .rs-hero { text-align: center; margin: 34px 0 10px; }
        .rs-hero h1 { margin: 0 0 10px; font-size: 30px; font-weight: 800; color: #26222f; }
        .rs-hero p { margin: 0 auto; max-width: 560px; font-size: 15px; line-height: 24px; color: #555; }
        .rs-sec { margin-top: 34px; padding: 22px 20px; background: #fff; border: 1px solid #E7E5EA; border-radius: 14px; }
        .rs-sec h2 { margin: 0 0 12px; font-size: 17px; font-weight: 700; color: #26222f; }
        .rs-sec ul { margin: 0; padding: 0 0 0 18px; display: grid; gap: 9px; font-size: 14px; line-height: 22px; color: #444; }
        .rs-sec p { margin: 0; font-size: 14px; line-height: 22px; color: #444; }
        .rs-tier { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .rs-tier th, .rs-tier td { padding: 9px 10px; border-bottom: 1px solid #EFEDEF; font-size: 13.5px; color: #444; text-align: left; }
        .rs-tier th { font-size: 11.5px; font-weight: 700; letter-spacing: .04em; color: #757575; text-transform: uppercase; }
        .rs-cta { margin-top: 34px; text-align: center; }
        .rs-note { margin-top: 14px; padding: 10px 14px; border-radius: 10px; font-size: 13.5px; line-height: 20px; }
    </style>

    <div class="rs-wrap">
        @if (session('error'))
            <div style="margin-top:24px; padding:12px 16px; border:1px solid rgba(158,43,37,.4); border-radius:10px; background:#fff; font-size:14px; color:#9E2B25;">{{ session('error') }}</div>
        @elseif (session('status'))
            <div style="margin-top:24px; padding:12px 16px; border:1px solid rgba(22,122,61,.4); border-radius:10px; background:#fff; font-size:14px; color:#167A3D;">{{ session('status') }}</div>
        @endif

        <div class="rs-hero">
            <h1>Jadi Sócio Mercatoria</h1>
            <p>Sócio = mitra jualan resmi Mercatoria. Kamu jualan ke pembelimu sendiri, kami urus barangnya dari China sampai tangan pembeli.</p>
        </div>

        <div class="rs-sec">
            <h2>Keuntungan jadi Sócio</h2>
            <ul>
                <li><strong>Harga khusus berjenjang</strong> — potongan mulai 3%, naik sampai 8% sesuai total belanjamu
                    dalam 12 bulan terakhir. Makin konsisten, makin murah.</li>
                <li><strong>Semua urusan ribet kami yang ngurus</strong> — CO barang di China, gabung koli,
                    update status pengiriman sampai gudang Indonesia.</li>
                <li><strong>Bukti checkout Taobao</strong> + estimasi kedatangan + update status pengiriman, otomatis
                    ke pesananmu.</li>
                <li><strong>Sold out dari official = dana kembali penuh</strong> sesuai nilai barang, cepat dan tanpa
                    drama.</li>
            </ul>
        </div>

        <div class="rs-sec">
            <h2>Jenjang harga</h2>
            <table class="rs-tier">
                <tr><th>Tier</th><th>Min. belanja (12 bulan)</th><th>Potongan</th></tr>
                <tr><td>Sócio Classic</td><td>&ge; Rp 500.000</td><td>1%</td></tr>
                <tr><td>Sócio Silver</td><td>&ge; Rp 1.000.000</td><td>2%</td></tr>
                <tr><td>Sócio Gold</td><td>&ge; Rp 2.000.000</td><td>3%</td></tr>
                <tr><td>Sócio Platinum</td><td>&ge; Rp 5.000.000</td><td>5%</td></tr>
            </table>
        </div>

        <div class="rs-sec">
            <h2>Aturan main</h2>
            <ul>
                <li>Pembayaran <strong>lunas penuh di muka</strong> — program Sócio tidak menerima DP.</li>
                <li>Pesanan <strong>barang reguler</strong> diterima sampai <strong>tanggal 24 tiap bulan</strong> — biar pengiriman tetap on-time.</li>
                <li>Pesanan <strong>presale</strong> diterima sampai <strong>H-2 sebelum preorder official tutup</strong>.</li>
                <li>Presale dan barang reguler <strong>wajib dipisah order</strong> — biar barang regulermu tidak ketahan tunggu presale (order Sócio memang tidak ikut gabung split box).</li>
                <li>Barang PO sering dapat <strong>bonus bundelan dari official</strong> (photocard, can badge, dll). Saat checkout kamu bisa menulis <strong>Catatan Bonusan</strong> — bonusan apa yang kamu mau per item, kami ikuti saat CO selama stoknya ada.</li>
                <li>Verifikasi email dulu — begitu email terverifikasi, status Sócio otomatis aktif tanpa antrian ACC admin.</li>
                <li>Status &amp; harga khusus butuh aktivitas: <strong>14 hari sejak daftar tanpa order sama sekali = akun &amp; status dihapus permanen</strong> (tidak bisa dipulihkan; daftar ulang dari nol, dan 3x kena purge = identitas ditandai spammer — tidak bisa daftar lagi). Sudah pernah order? Aman — yang bisa kejadian hanya turun jenjang kalau belanja 12 bulan terakhir berkurang.</li>
                <li>Keluhan untuk barang presale tidak bisa kami terima — itu sepenuhnya tergantung official. Yang kami jamin: kamu selalu punya info status terbaru.</li>
            </ul>
        </div>

        <div class="rs-cta">
            @if ($resellerStatus === null)
                {{-- Tamu: form daftar Sócio sendiri (PRD §52.1) — bukan register buyer. --}}
                <a href="{{ route('reseller.daftar') }}" class="btn-login w-full" style="display:inline-flex; align-items:center; justify-content:center; gap:8px; background:#26222F; color:#fff; border:0; border-radius:var(--radius,10px); padding:14px 34px; font-weight:700; font-size:14px; text-decoration:none;">Isi Form Pendaftaran Sócio</a>
                <p style="margin:10px 0 0; font-size:13px; color:#757575;">Sudah punya akun buyer? Program Sócio wajib akun terpisah dengan email berbeda — daftar lewat form ini saja.</p>
            @elseif ($resellerStatus === 'aktif')
                <div class="rs-note" style="background:#EAF6EE; color:#167A3D;">Kamu Sócio aktif — harga khusus sudah tampil di semua produk saat kamu login. Tier kamu sekarang: <strong>{{ ['classic' => 'Sócio Classic', 'silver' => 'Sócio Silver', 'gold' => 'Sócio Gold', 'platinum' => 'Sócio Platinum'][$resellerTier ?? ''] ?? 'belum ada (min. belanja Rp 500.000)' }}</strong>.</div>
            @elseif ($resellerStatus === 'pending')
                @if (! $resellerEmailVerified)
                    <div class="rs-note" style="background:#FBF3DF; color:#8A6A15;">
                        Akun Sócio-mu menunggu verifikasi email. Buka link di inbox <strong>{{ auth()->user()->email }}</strong> — setelah terverifikasi, harga khusus otomatis aktif.
                        <form method="POST" action="{{ route('verification.resend') }}" style="margin:10px 0 0;">
                            @csrf
                            <button type="submit" class="btn-login" style="background:#26222F; color:#fff; border:0; border-radius:8px; padding:9px 16px; font-weight:600; font-size:13px; cursor:pointer;">Kirim Ulang Link Verifikasi</button>
                        </form>
                    </div>
                @else
                    <div class="rs-note" style="background:#FBF3DF; color:#8A6A15;">Status Sócio-mu sedang disiapkan otomatis. Muat ulang halaman ini sebentar lagi.</div>
                @endif
            @elseif ($resellerStatus === 'ditangguhkan')
                <div class="rs-note" style="background:#FBF3DF; color:#8A6A15;">Status Sócio-mu ditangguhkan — hubungi admin untuk info lebih lanjut.</div>
            @else
                {{-- PRD §52.1 (keputusan pemilik 8 Des 2026): buyer tidak bisa konversi akun —
                     Sócio wajib akun terpisah dengan email berbeda. Tidak ada lagi form ajukan satu klik. --}}
                <div class="rs-note" style="background:#FBF3DF; color:#8A6A15;">
                    Akun buyer tidak bisa diubah jadi Sócio — program ini memakai akun terpisah dengan email berbeda.
                    Logout dulu, lalu daftar lewat form di atas.
                    <form method="POST" action="{{ route('logout') }}" style="margin:10px 0 0;">
                        @csrf
                        <button type="submit" style="background:#26222F; color:#fff; border:0; border-radius:8px; padding:9px 16px; font-weight:600; font-size:13px; cursor:pointer;">Logout &amp; Daftar Sócio</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection