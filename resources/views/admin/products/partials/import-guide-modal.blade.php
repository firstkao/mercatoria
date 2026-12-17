{{--
    Panduan impor CSV — MODAL, bukan halaman/route terpisah.

    Ditulis untuk orang NON-TEKNIS: bahasa harian, analogi "produk & pilihan",
    tabel contoh yang PERSIS SAMA dengan isi berkas template yang bisa
    diunduh — jadi yang dibaca di panduan = yang dilihat di Excel.
--}}
<div id="import-guide-modal" role="dialog" aria-modal="true" aria-labelledby="import-guide-title"
     style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:16px; width:100%; max-width:780px; max-height:88vh; overflow-y:auto; box-shadow:0 25px 50px rgba(0,0,0,0.18);">

        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:20px 22px 14px; border-bottom:1px solid #F9FAFB;">
            <div>
                <p id="import-guide-title" style="margin:0; font-size:17px; font-weight:700; color:#26222f; letter-spacing:-0.01em;">
                    Cara Impor Produk dari Excel
                </p>
                <p style="margin:4px 0 0; font-size:13px; color:#757575; line-height:20px;">
                    Masukkan banyak produk sekaligus lewat satu berkas — tanpa mengisi satu per satu di web.
                </p>
            </div>
            <button type="button" data-import-guide-close
                    style="border:none; background:none; font-size:22px; line-height:1; color:#757575; cursor:pointer; padding:0 4px;">&times;</button>
        </div>

        <div style="padding:18px 22px;">

            {{-- 1. Tiga langkah --}}
            <p style="margin:0 0 10px; font-size:13.5px; font-weight:700; color:#26222f;">Cuma tiga langkah</p>
            <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:20px;">
                @foreach ([
                    ['1', 'Unduh contoh berkasnya', 'Klik tombol di bawah. Berkasnya buka pakai Excel atau Google Sheets.'],
                    ['2', 'Ganti isinya dengan produkmu', 'Tiru pola baris contohnya — ganti namanya, kodenya, harganya. Baris contoh boleh dihapus.'],
                    ['3', 'Simpan sebagai CSV, lalu unggah', 'Di Excel: File → Save As → CSV UTF-8. Kembali ke sini, klik tombol Impor CSV, pilih berkasnya.'],
                ] as [$nomor, $judul, $isi])
                    <div style="display:flex; gap:12px; align-items:flex-start; padding:11px 14px; background:#F9FAFB; border-radius:12px;">
                        <span style="flex-shrink:0; width:24px; height:24px; border-radius:9999px; background:#26222f; color:#fff; font-size:12px; font-weight:700; display:inline-flex; align-items:center; justify-content:center;">{{ $nomor }}</span>
                        <p style="margin:0; font-size:13px; line-height:20px; color:#555;"><b>{{ $judul }}</b> — {{ $isi }}</p>
                    </div>
                @endforeach
            </div>
            <div style="margin-bottom:22px;">
                <a href="{{ route('office.products.import-template') }}"
                   style="display:inline-flex; align-items:center; gap:8px; background:#26222f; color:#fff; border:1px solid #26222f; padding:11px 20px; border-radius:9999px; font-size:14px; font-weight:600; text-decoration:none;">
                    <i class="bi bi-file-earmark-arrow-down"></i> Unduh Contoh Berkasnya
                </a>
            </div>

            {{-- 2. Dua jenis produk --}}
            <p style="margin:0 0 10px; font-size:13.5px; font-weight:700; color:#26222f;">Kenalan dulu: dua jenis produk</p>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:10px; margin-bottom:22px;">
                <div style="padding:13px 15px; border:1px solid #E5E7EB; border-radius:12px;">
                    <p style="margin:0 0 5px; font-size:13px; font-weight:700; color:#26222f;"><code style="font-family:inherit;">simple</code> — barang biasa</p>
                    <p style="margin:0; font-size:12.5px; line-height:19px; color:#757575;">
                        Satu barang, satu harga, tanpa pilihan. Contoh: <i>Stiker Photocard</i>. Cukup <b>satu baris</b> di berkas.
                    </p>
                </div>
                <div style="padding:13px 15px; border:1px solid #E5E7EB; border-radius:12px;">
                    <p style="margin:0 0 5px; font-size:13px; font-weight:700; color:#26222f;"><code style="font-family:inherit;">variable</code> — Produk pilihan</p>
                    <p style="margin:0; font-size:12.5px; line-height:19px; color:#757575;">
                        Pembeli memilih dulu baru beli. Contoh: <i>Standee</i> dengan pilihan <b>Karakter</b>: Phainon atau Mydei.
                        Satu baris untuk produknya + <b>satu baris untuk tiap pilihan</b>.
                    </p>
                </div>
            </div>

            {{-- 3. Tabel contoh — SAMA dengan isi template --}}
            <p style="margin:0 0 4px; font-size:13.5px; font-weight:700; color:#26222f;">Bentuk berkasnya (sama seperti yang kamu unduh)</p>
            <p style="margin:0 0 10px; font-size:12.5px; line-height:19px; color:#757575;">
                Yang <b>dicetak tebal</b> adalah yang wajib diisi. Bagian kosong sengaja kosong — tidak perlu diisi.
            </p>
            <div style="overflow-x:auto; margin-bottom:8px;">
                <table style="border-collapse:collapse; font-size:12px; color:#555; white-space:nowrap;">
                    <thead>
                        <tr style="background:#26222f; color:#fff;">
                            <th style="padding:7px 10px; font-weight:600;">tipe</th>
                            <th style="padding:7px 10px; font-weight:600;">nama_produk</th>
                            <th style="padding:7px 10px; font-weight:600;">sku_produk</th>
                            <th style="padding:7px 10px; font-weight:600;">status</th>
                            <th style="padding:7px 10px; font-weight:600;">price_rmb</th>
                            <th style="padding:7px 10px; font-weight:600;">atribut1_nama</th>
                            <th style="padding:7px 10px; font-weight:600;">atribut1_nilai</th>
                            <th style="padding:7px 10px; font-weight:600;">sku_varian</th>
                            <th style="padding:7px 10px; font-weight:600;">sku_induk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background:#FFFDF5;">
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">variable</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Standee Karakter (CONTOH)</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-001</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">published</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong — harganya di pilihan)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Karakter</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                        </tr>
                        <tr>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">variation</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">published</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">150000</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Phainon</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">STANDEE-001-PH</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-001</b></td>
                        </tr>
                        <tr>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">variation</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">published</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">160000</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Mydei</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">STANDEE-001-MD</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-001</b></td>
                        </tr>
                        <tr style="background:#FBFBFC;">
                            <td style="padding:7px 10px;">simple</td>
                            <td style="padding:7px 10px;"><b>Stiker Photocard (CONTOH)</b></td>
                            <td style="padding:7px 10px;"><b>STIKER-001</b></td>
                            <td style="padding:7px 10px;">published</td>
                            <td style="padding:7px 10px;"><b>20000</b></td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p style="margin:0 0 18px; font-size:12.5px; line-height:19px; color:#757575;">
                Cara bacanya: baris ke-1 <b>membuat produk Standee + menamai pilihannya</b> ("Karakter").
                Baris ke-2 dan ke-3 <b>membuat pilihannya</b> (Phainon &amp; Mydei, masing-masing dengan harga sendiri) —
                kolom <code>sku_induk</code> yang menghubungkan pilihan ke produknya. Baris ke-4 contoh barang biasa: satu baris, beres.
            </p>

            {{-- 4. Poin-poin penting --}}
            <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:20px;">
                <div style="padding:12px 14px; border:1px solid #E7D3AE; border-radius:10px; background:#FDF9F2;">
                    <p style="margin:0 0 4px; font-size:12.5px; font-weight:700; color:#8A5B12;">Nama pilihan tidak perlu ditulis dua kali</p>
                    <p style="margin:0; font-size:12.5px; line-height:19px; color:#7A622F;">
                        Nama variannya jadi otomatis dari pilihannya: <code>Phainon</code> atau <code>Phainon / M</code> kalau pilihannya lebih dari satu jenis.
                    </p>
                </div>
                <div style="padding:12px 14px; border:1px solid #E7D3AE; border-radius:10px; background:#FDF9F2;">
                    <p style="margin:0 0 4px; font-size:12.5px; font-weight:700; color:#8A5B12;">status = published biar langsung tampil</p>
                    <p style="margin:0; font-size:12.5px; line-height:19px; color:#7A622F;">
                        <code>published</code> = langsung tayang di toko. <code>draft</code> = disimpan dulu, belum tampil.
                        Kalau ragu, pakai <code>draft</code> lalu tayangkan lewat halaman produk.
                    </p>
                </div>
            </div>

            {{-- 5. Arti kolom --}}
            <p style="margin:0 0 10px; font-size:13.5px; font-weight:700; color:#26222f;">Arti kolomnya</p>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:10px; margin-bottom:22px;">
                @foreach ([
                    ['tipe', 'simple = barang biasa; variable = produk dengan pilihan; variation = baris tiap pilihannya.'],
                    ['nama_produk', 'Nama yang dilihat pembeli. Cukup di baris produk — baris pilihan biarkan kosong.'],
                    ['sku_produk / sku_varian', 'Kode barang buatanmu, bebas asal konsisten (mis. STANDEE-001). sku_varian boleh dikosongkan.'],
                    ['sku_induk', 'Penghubung pilihan → produk: wajib sama persis dengan sku_produk di baris induknya.'],
                    ['atribut1_nama', 'Nama jenis pilihannya, mis. "Karakter". Ditulis sekali di baris produk.'],
                    ['atribut1_nilai', 'Isi pilihannya di baris variation: Phainon, Mydei, dan seterusnya — satu baris satu pilihan.'],
                    ['price_rmb', 'Harga modal (yuan). Baris simple = harga produk; baris variation = harga pilihan itu.'],
                    ['berat_gram', 'Berat barang dalam gram — aturannya sama dengan harga.'],
                    ['ketersediaan', 'tersedia, kosong, atau po (pre-order). Tidak diisi = dianggap tersedia.'],
                    ['status', 'published (tayang), draft (disimpan dulu), hidden (disembunyikan). Hanya di baris produk.'],
                    ['toko & tags (opsional)', 'Kolom tambahan kalau perlu: nama toko sumber & label kecil seperti last-stock. Tidak ada di template — boleh ditambah sendiri.'],
                ] as $istilah)
                    <div style="padding:10px 12px; background:#F9FAFB; border-radius:10px;">
                        <p style="margin:0 0 3px; font-size:12px; font-weight:700; color:#26222f;">{{ $istilah[0] }}</p>
                        <p style="margin:0; font-size:12.5px; line-height:18px; color:#757575;">{{ $istilah[1] }}</p>
                    </div>
                @endforeach
            </div>

            {{-- 6. Aturan aman --}}
            <div style="display:flex; gap:10px; align-items:flex-start; padding:13px 15px; border:1px solid #A7D7B4; border-radius:12px; background:#F1F9F4; font-size:13px; line-height:20px; color:#167A3D;">
                <i class="bi bi-check2-circle"></i>
                <span><b>Aman dicoba.</b> Impor hanya <b>menambah</b> — produk yang sudah ada tidak akan tertimpa atau terhapus.
                Kalau hasilnya kurang pas, hapus produk hasil impornya lalu perbaiki berkasnya dan impor lagi.</span>
            </div>

            @if ($guideAdaVarianTanpaAtribut)
                <div style="margin-top:10px; display:flex; gap:10px; align-items:flex-start; padding:13px 15px; border:1px solid #F3C4C4; border-radius:12px; background:#FFF5F5; font-size:13px; line-height:20px; color:#9E2B25;">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span>
                        Ada produk lama yang punya pilihan tetapi <b>belum punya daftar pilihan</b> (sisa impor versi sebelumnya).
                        Minta admin teknis menjalankan <code>php artisan products:repair-attributes</code> — data lamanya akan dilengkapi otomatis.
                    </span>
                </div>
            @endif
        </div>
    </div>
</div>
