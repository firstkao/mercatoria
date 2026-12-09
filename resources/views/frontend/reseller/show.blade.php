@extends('layouts.app')

@section('title', 'Jadi Sócio Mercatoria')

@section('content')
    <style>
        .rs-wrap { max-width: 760px; margin: 0 auto; padding: 0 16px 56px; }
        .rs-hero { text-align: center; margin: 34px 0 10px; }
        .rs-hero h1 { margin: 0 0 10px; font-size: 30px; font-weight: 800; color: #26222f; }
        .rs-hero p { margin: 0 auto; max-width: 560px; font-size: 15px; line-height: 24px; color: #555; }
        .rs-sec { margin-top: 34px; padding: 22px 20px; background: #fff; border: 1px solid #DDDDDD; border-radius: 14px; }
        .rs-sec h2 { margin: 0 0 12px; font-size: 17px; font-weight: 700; color: #26222f; }
        .rs-sec ul { margin: 0; padding: 0 0 0 18px; display: grid; gap: 9px; font-size: 14px; line-height: 22px; color: #555; }
        .rs-sec p { margin: 0; font-size: 14px; line-height: 22px; color: #555; }
        .rs-tier { width: 100%; border-collapse: collapse; margin-top: 4px; }
        .rs-tier th, .rs-tier td { padding: 9px 10px; border-bottom: 1px solid #EEE; font-size: 13.5px; color: #555; text-align: left; }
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
                <li><strong>Harga khusus berjenjang</strong> — potongan mulai 2%, naik sampai 5% sesuai total belanjamu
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
                <tr><td>Sócio Classic</td><td>Otomatis sejak daftar</td><td>&mdash;</td></tr>
                <tr><td>Sócio Silver</td><td>&ge; Rp 500.000</td><td>2%</td></tr>
                <tr><td>Sócio Gold</td><td>&ge; Rp 2.000.000</td><td>3%</td></tr>
                <tr><td>Sócio Platinum</td><td>&ge; Rp 5.000.000</td><td>5%</td></tr>
            </table>
        </div>

        <div class="rs-sec">
            <h2>Ketentuan Program</h2>
            <ul>
                <li>Sistem pembayaran <strong>lunas penuh di muka</strong> (tidak melayani pembayaran DP).</li>
                <li>Batas pemesanan produk reguler setiap <strong>tanggal 24</strong> per bulan, sedangkan produk <em>presale</em> maksimal <strong>H-2</strong> sebelum masa <em>preorder</em> berakhir.</li>
                <li>Pesanan produk <em>presale</em> dan reguler <strong>wajib dipisah</strong> — akun Sócio tidak termasuk dalam layanan penggabungan paket (<em>split box</em>).</li>
                <li>Lakukan verifikasi email terlebih dahulu untuk mengaktifkan status dan harga khusus secara otomatis.</li>
                <li>Jaga keaktifan akun dengan bertransaksi: <strong>akun tanpa pesanan dalam 14 hari sejak pendaftaran akan dihapus permanen</strong>.</li>
            </ul>
            <details style="margin-top:12px;">
                <summary style="font-size:13px; font-weight:600; color:#0C6FA6; cursor:pointer; text-decoration:underline; text-underline-offset:2px;">Syarat &amp; ketentuan lengkap</summary>
                <ul style="margin-top:9px;">
                    <li>Gunakan satu alamat email yang belum pernah terdaftar sebelumnya agar riwayat transaksi Sócio Anda tercatat secara terpisah dan mudah dilacak.</li>
                    <li>Produk <em>preorder</em> sering kali menyertakan <strong>bonus resmi (<em>official freebies</em>)</strong> seperti <em>photocard</em>, <em>can badge</em>, dan lainnya. Cantumkan <strong>Catatan Bonus</strong> pada setiap item saat <em>checkout</em> — akan kami ajukan sesuai ketersediaan stok.</li>
                    <li>Akun yang terhapus akibat tidak bertransaksi dalam 14 hari tidak dapat dipulihkan dan harus mendaftar ulang dari awal. <strong>Penghapusan sebanyak 3 kali akan ditandai sebagai <em>spam</em></strong> dan akses pendaftaran akan diblokir permanen. Apabila sudah pernah bertransaksi, akun tetap aman (hanya berpotensi mengalami penyesuaian tingkat keanggotaan jika total belanja 12 bulan terakhir menurun).</li>
                    <li>Kami tidak melayani komplain terkait kondisi atau keterlambatan produk <em>presale</em> karena sepenuhnya bergantung pada pihak <em>official</em>. Namun, kami menjamin pembaruan informasi status pesanan secara berkala untuk Anda.</li>
                </ul>
            </details>
        </div>

        <div class="rs-cta">
            @if ($resellerStatus === null)
                {{-- Tamu: form daftar Sócio sendiri (PRD §52.1) — bukan register buyer. --}}
                <a href="{{ route('reseller.daftar') }}" class="btn-login w-full" style="display:inline-flex; align-items:center; justify-content:center; gap:8px; background:#26222F; color:#fff; border:0; border-radius:var(--radius,10px); padding:14px 34px; font-weight:700; font-size:14px; text-decoration:none;">Isi Form Pendaftaran Sócio</a>
                <p style="margin:10px 0 0; font-size:13px; color:#757575;">Sudah punya akun reseller? <a href="{{ route('login', ['intent' => 'socio']) }}" style="color:#0C6FA6; text-decoration:underline; text-underline-offset:2px;">Log in ke akun reseller</a>.</p>
            @elseif ($resellerStatus === 'aktif')
                <div class="rs-note" style="background:#EAF6EE; color:#167A3D;">Kamu Sócio aktif — harga khusus sudah tampil di semua produk saat kamu login. Tier kamu sekarang: <strong>{{ ['classic' => 'Sócio Classic', 'silver' => 'Sócio Silver', 'gold' => 'Sócio Gold', 'platinum' => 'Sócio Platinum'][$resellerTier ?? ''] ?? 'Sócio Classic' }}</strong>.</div>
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
                    Tombol di bawah mengeluarkanmu dan langsung membawa ke form Sócio: daftar dengan email yang <strong>berbeda</strong> dari akun buyer ini.
                    <form method="POST" action="{{ route('logout') }}" style="margin:10px 0 0;">
                        @csrf
                        <input type="hidden" name="to_socio" value="1">
                        <button type="submit" style="background:#26222F; color:#fff; border:0; border-radius:8px; padding:9px 16px; font-weight:600; font-size:13px; cursor:pointer;">Logout &amp; Lanjut ke Form Sócio</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection