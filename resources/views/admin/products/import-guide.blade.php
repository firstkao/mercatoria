@extends('admin.layouts.admin')

@section('title', 'Panduan Impor Produk CSV')

@php
    // Header importer menerima kolom tambahan DI BELAKANG kolom inti, jadi
    // dokumen ini menampilkan keduanya: 13 kolom inti + pasangan atribut.
    $kolomInti = [
        ['tipe', 'Wajib', 'Isi salah satu: <code>simple</code> = produk tanpa varian, <code>variable</code> = produk bervarian, <code>variation</code> = baris varian (bukan produk).'],
        ['nama', 'Wajib', 'Nama produk / varian. Untuk baris varian, sebaiknya nama nilai atributnya (<code>Karakter A</code>) supaya cocok dengan kolom atribut.'],
        ['sku', 'Opsional', 'SKU produk. Kosong → dibuat otomatis (<code>CSV-xxxxxxxx</code>). SKU bentrok → dibuat unik otomatis (<code>REOG-2</code> → <code>REOG-2-2</code>). <b>Di baris varian, kolom ini biasanya berisi nilai atribut dari sistem lama</b> (lihat bagian Atribut).'],
        ['induk', 'Baris varian', 'SKU produk induk. <b>Wajib</b> di baris <code>variation</code> — kalau tidak ada produk dengan SKU itu di berkas/DB, baris dilewati dan dilaporkan.'],
        ['price_rmb', 'Opsional', 'Harga modal dalam Yuan (angka saja, titik desimal). <code>50.00</code>'],
        ['berat_gram', 'Opsional', 'Berat dalam gram (angka bulat). Kosong → ikut berat induk.'],
        ['ketersediaan', 'Opsional', '<code>tersedia</code>, <code>kosong</code>, atau <code>po</code>. Kosong → dianggap <code>tersedia</code>.'],
        ['status', 'Opsional', '<code>published</code>, <code>draft</code>, atau <code>hidden</code>. Kosong → <code>draft</code>.'],
        ['kategori_merch', 'Opsional', '<b>Nama Game</b> (bukan kategori merch), mis. <code>Arknights</code>. Tak dikenal/kosong → game pertama di DB.'],
        ['toko', 'Opsional', 'Nama toko — diabaikan saat impor (produk baru tidak diikat ke toko).'],
        ['tags', 'Opsional', 'Slug tag dipisah koma: <code>last-stock,presale</code>. Tag baru dibuat otomatis.'],
        ['gambar', 'Opsional', 'Path internal hasil ekspor (<code>products/xxx.webp</code>) atau URL http(s) — URL diunduh & diberi watermark.'],
        ['deskripsi_gambar', 'Opsional', 'Sama seperti <code>gambar</code> (foto deskripsi).'],
    ];
@endphp

@section('content')
<style>
    .ig-card { background:#fff; border:1px solid #ddd; border-radius:16px; padding:20px 22px; margin-bottom:16px; box-shadow:0 1px 2px rgba(0,0,0,0.05); }
    .ig-card h2 { margin:0 0 12px; font-size:15px; font-weight:700; color:#26222f; letter-spacing:-0.01em; }
    .ig-card p, .ig-card li { font-size:13px; line-height:21px; color:#555; }
    .ig-card code { background:#F1F0F4; border-radius:4px; padding:1px 5px; font-size:12px; color:#26222f; }
    .ig-table { width:100%; border-collapse:collapse; font-size:13px; }
    .ig-table th { text-align:left; padding:8px 10px; font-size:11px; font-weight:700; color:#555; text-transform:uppercase; letter-spacing:0.08em; background:#F9FAFB; border-bottom:1px solid #ddd; }
    .ig-table td { padding:9px 10px; border-bottom:1px solid #F9FAFB; vertical-align:top; color:#555; }
    .ig-table td:first-child { font-weight:600; color:#26222f; white-space:nowrap; }
    .ig-pill { display:inline-block; padding:2px 8px; border-radius:9999px; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:0.06em; background:#F1F0F4; color:#555; }
    .ig-pill-wajib { background:#FFF5F5; color:#9E2B25; }
    .ig-pill-varian { background:#E1F5FE; color:#0277BD; }
    .ig-pill-opsional { background:#F1F0F4; color:#757575; }
    .ig-pre { overflow-x:auto; margin:0; padding:12px 14px; background:#F9FAFB; border:1px solid #ddd; border-radius:10px; font-size:12px; line-height:19px; color:#26222f; }
    .ig-warn { padding:12px 14px; border:1px solid #F3C4C4; border-radius:10px; background:#FFF5F5; font-size:13px; line-height:20px; color:#9E2B25; }
    .ig-ok { padding:12px 14px; border:1px solid #A7D7B4; border-radius:10px; background:#F1F9F4; font-size:13px; line-height:20px; color:#167A3D; }
</style>

<div class="p-4 sm:p-6 lg:p-8">

    {{-- Header --}}
    <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:24px; gap:16px; flex-wrap:wrap;">
        <div>
            <h1 style="margin:0; font-size:20px; font-weight:700; letter-spacing:-0.02em; color:#26222f;">Panduan Impor Produk (CSV)</h1>
            <p style="margin:4px 0 0; font-size:13px; color:#757575;">
                Bentuk berkas yang diterima tombol <b>Impor CSV</b> di halaman Semua Produk.
            </p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <a href="{{ route('office.products.import-template') }}"
               style="display:inline-flex; align-items:center; gap:8px; background:#26222f; color:#fff; border:1px solid #26222f; padding:10px 20px; border-radius:9999px; font-size:14px; font-weight:600; text-decoration:none;">
                <i class="bi bi-file-earmark-arrow-down"></i> Unduh Template
            </a>
            <a href="{{ route('office.products.index') }}"
               style="display:inline-flex; align-items:center; gap:8px; background:#fff; color:#26222f; border:1px solid #ddd; padding:10px 20px; border-radius:9999px; font-size:14px; font-weight:600; text-decoration:none;">
                <i class="bi bi-arrow-left"></i> Ke Semua Produk
            </a>
        </div>
    </div>

    @if ($adaVarianTanpaAtribut)
        <div class="ig-warn" style="margin-bottom:16px;">
            <b>Ada produk bervarian yang belum punya atribut</b> (sisa impor versi lama).
            Jalankan <code>php artisan products:repair-attributes</code> untuk membangunnya dari nama varian —
            cek dulu dengan <code>--dry-run</code>.
        </div>
    @endif

    {{-- 3 aturan yang paling sering bikin impor gagal --}}
    <div class="ig-card">
        <h2>Tiga aturan yang paling penting</h2>
        <ol style="margin:0; padding-left:20px;">
            <li><b>Satu baris = satu SKU.</b> Produk variable ditulis di satu baris <code>variable</code>, lalu masing-masing variannya di baris <code>variation</code> dengan kolom <code>induk</code> = SKU produk induk tersebut.</li>
            <li><b>Urutan baris tidak penting.</b> Semua baris produk dibuat dulu, baru varian ditautkan — varian yang ditulis sebelum induknya tetap aman.</li>
            <li><b>Atribut wajib ikut, bukan cuma varian.</b> Varian tanpa atribut membuat tab Atribut kosong. Minimal isi <code>atribut1_nama</code> + <code>atribut1_nilai</code> di baris induk (atau di baris varian).</li>
        </ol>
    </div>

    {{-- Bentuk minimal --}}
    <div class="ig-card">
        <h2>Bentuk minimal — produk variable dengan 2 varian</h2>
        <p style="margin:0 0 10px;">Kolom lain boleh dihilangkan; importer hanya butuh header + kolom yang dipakai.</p>
        <pre class="ig-pre">tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan,atribut1_nama,atribut1_nilai
variable,Reog Ponorogo,REOG-1,,100,500,tersedia,Karakter,Karakter A|Karakter B
variation,Karakter A,REOG-1-A,REOG-1,110,500,tersedia,Karakter,Karakter A
variation,Karakter B,REOG-1-B,REOG-1,120,520,kosong,Karakter,Karakter B</pre>
        <p style="margin:10px 0 0;">
            Hasil: 1 produk variable dengan atribut <b>Karakter</b> bernilai <b>Karakter A</b> dan <b>Karakter B</b>,
            masing-masing sudah menempel ke variannya. Tombol <b>Generate Varian</b> langsung mengenali keduanya.
        </p>
    </div>

    {{-- Atribut --}}
    <div class="ig-card">
        <h2>Kolom atribut</h2>
        <p style="margin:0 0 10px;">
            Ada <b>dua kelompok</b> kolom atribut yang tidak saling mengganggu — keduanya opsional:
        </p>
        <table class="ig-table">
            <thead>
                <tr><th>Kolom</th><th style="width:130px;">Untuk baris</th><th>Arti</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>atribut1_nama … atribut3_nilai</td>
                    <td><span class="ig-pill ig-pill-varian">variation</span></td>
                    <td>Pasangan nama &amp; nilai untuk <b>satu varian</b>. Contoh: <code>Karakter</code> + <code>Karakter A</code>.</td>
                </tr>
                <tr>
                    <td>atribut1_nama_produk, atribut1_nilai_produk, atribut2_…</td>
                    <td><span class="ig-pill ig-pill-wajib">variable</span></td>
                    <td>Daftar <b>semua nilai</b> milik produk, dipisah tanda <code>|</code>. Jumlah pasangannya <b>tidak dibatasi 3</b> — tambah terus seperlunya (atribut4, atribut5, …).</td>
                </tr>
            </tbody>
        </table>
        <p style="margin:12px 0 0;">
            <b>Cukup salah satu.</b> Kalau baris induk tidak membawa atribut, importer membangunnya dari baris varian —
            begitu pula sebaliknya. Yang tidak boleh: tidak ada atribut sama sekali padahal produknya punya varian.
        </p>
    </div>

    {{-- Kasus: berkas tanpa kolom atribut --}}
    <div class="ig-card">
        <h2>Berkas lama tanpa kolom atribut (auto)</h2>
        <p style="margin:0 0 10px;">
            Berkas yang atributnya hanya tersimpan di kolom <code>sku</code> varian tetap menghasilkan atribut yang benar.
            Pola ini banyak di ekspor imigrasi WooCommerce:
        </p>
        <pre class="ig-pre">tipe,nama,sku,induk,price_rmb,berat_gram,ketersediaan
variable,签名板-梦源之地系列 琴柳/莱恩哈特/初雪,,20.00,,tersedia
variation,Saileach,琴柳,签名板-梦源之地系列 琴柳/莱恩哈特/初雪,20.00,300,tersedia
variation,Leonhardt,莱恩哈特,签名板-梦源之地系列 琴柳/莱恩哈特/初雪,20.00,300,tersedia</pre>
        <p style="margin:10px 0 0;">
            Importer membaca daftar nilai di SKU induk (dipisah <code>/</code>) lalu mencocokkan SKU varian
            (<code>琴柳</code>). Nama atributnya tidak ada di berkas, jadi dipakai <b>Karakter</b> —
            setelah impor, ganti namanya sekali di tab Atribut kalau perlu.
        </p>
    </div>

    {{-- Referensi kolom --}}
    <div class="ig-card">
        <h2>Referensi kolom</h2>
        <table class="ig-table">
            <thead>
                <tr><th>Kolom</th><th style="width:110px;">Status</th><th>Keterangan</th></tr>
            </thead>
            <tbody>
                @foreach ($kolomInti as $k)
                    <tr>
                        <td>{{ $k[0] }}</td>
                        <td>
                            @php($label = $k[1])
                            <span class="ig-pill {{ $label === 'Wajib' ? 'ig-pill-wajib' : ($label === 'Baris varian' ? 'ig-pill-varian' : 'ig-pill-opsional') }}">{{ $label }}</span>
                        </td>
                        <td>{!! $k[2] !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p style="margin:12px 0 0;">
            Header boleh berbahasa Indonesia (<code>tipe</code>, <code>nama</code>, …) atau campuran gaya WooCommerce
            (<code>Type</code>, <code>Name</code>, <code>SKU</code>, <code>Parent</code>, <code>Attribute 1 name</code>).
            Huruf besar/kecil tidak berpengaruh.
        </p>
    </div>

    {{-- Perilaku impor --}}
    <div class="ig-card">
        <h2>Perilaku impor</h2>
        <ul style="margin:0; padding-left:20px;">
            <li><b>Selalu menambah.</b> Impor tidak pernah mengubah atau menghapus produk yang sudah ada — mengimpor berkas yang sama dua kali menghasilkan dua salinan.</li>
            <li><b>SKU bentrok dibuatkan unik</b> (<code>REOG-2</code> → <code>REOG-2-2</code>), jadi tidak ada data yang tertimpa.</li>
            <li><b>Baris dilewati</b> (dan dilaporkan di atas tabel) kalau: <code>nama</code> dan <code>sku</code> kosong, atau baris <code>variation</code> tanpa induk yang dikenal.</li>
            <li><b>Baris kosong diabaikan.</b> Berkas maksimal 8 MB, ekstensi <code>.csv</code>.</li>
            <li>Setelah impor, produk hasilnya <code>draft</code> kecuali kolom <code>status</code> diisi.</li>
        </ul>
    </div>

    @if ($contoh)
        <div class="ig-card">
            <h2>Contoh dari katalog kamu</h2>
            <p style="margin:0 0 10px;">
                Produk nyata terakhir yang punya atribut — persis bentuk baris yang ditulis importer:
            </p>
            <pre class="ig-pre">{{ collect($contoh->attributes->take(3))->map(fn ($a) => $a->name.': '.$a->values->pluck('value')->implode('|'))->implode("\n") }}
{{ $contoh->variants->take(5)->map(fn ($v) => '  varian '.$v->name.' → '.($v->attributeLabel() ?? '—'))->implode("\n") }}</pre>
        </div>
    @endif

    <div class="ig-card">
        <h2>Sudah terlanjur impor versi lama?</h2>
        <p style="margin:0;">
            Produk yang masuk dengan varian tetapi tanpa atribut bisa diperbaiki tanpa impor ulang:
        </p>
        <pre class="ig-pre" style="margin-top:10px;">php artisan products:repair-attributes --dry-run   # lihat rencananya
php artisan products:repair-attributes             # bangun atribut dari nama varian</pre>
    </div>

</div>
@endsection
