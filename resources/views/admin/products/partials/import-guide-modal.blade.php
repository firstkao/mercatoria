{{--
    Panduan impor CSV — MODAL, bukan halaman/route terpisah.

    Ditulis untuk orang NON-TEKNIS: pakai analogi (produk induk = daftar
    pilihan, varian = pilihan yang dibeli), kolom dinamai seperti yang dipahami
    pemilik, dan istilah teknis (SKU, slug, CSV) selalu diberi arti. Contoh
    nyata diambil dari katalog supaya bisa dibandingkan langsung.
--}}
<div id="import-guide-modal" role="dialog" aria-modal="true" aria-labelledby="import-guide-title"
     style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:16px; width:100%; max-width:760px; max-height:88vh; overflow-y:auto; box-shadow:0 25px 50px rgba(0,0,0,0.18);">

        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:20px 22px 14px; border-bottom:1px solid #F9FAFB;">
            <div>
                <p id="import-guide-title" style="margin:0; font-size:17px; font-weight:700; color:#26222f; letter-spacing:-0.01em;">
                    Cara Impor Produk dari Excel
                </p>
                <p style="margin:4px 0 0; font-size:13px; color:#757575; line-height:20px;">
                    Isi daftar produkmu di satu berkas, unggah sekali, semua produk masuk sekaligus.
                </p>
            </div>
            <button type="button" data-import-guide-close
                    style="border:none; background:none; font-size:22px; line-height:1; color:#757575; cursor:pointer; padding:0 4px;">&times;</button>
        </div>

        <div style="padding:18px 22px;">

            {{-- 1. Tiga langkah --}}
            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
                <a href="{{ route('office.products.import-template') }}"
                   style="display:inline-flex; align-items:center; gap:8px; background:#26222f; color:#fff; border:1px solid #26222f; padding:11px 20px; border-radius:9999px; font-size:14px; font-weight:600; text-decoration:none;">
                    <i class="bi bi-file-earmark-arrow-down"></i> Unduh Contoh Berkasnya
                </a>
            </div>
            <ol style="margin:0 0 22px; padding-left:22px; font-size:13.5px; line-height:22px; color:#555;">
                <li><b>Unduh contoh berkasnya</b> (tombol di atas). Sudah berisi produk dari tokomu sebagai contoh — buka dengan Excel atau Google Sheets.</li>
                <li><b>Ganti isinya</b> dengan produk yang mau kamu masukkan. Hapus baris contoh kalau sudah tidak perlu.</li>
                <li><b>Simpan sebagai CSV</b>, lalu klik tombol <b>Impor CSV</b> di halaman Semua Produk dan pilih berkasnya.</li>
            </ol>

            {{-- 2. Analogi --}}
            <div style="padding:14px 16px; background:#F9FAFB; border-radius:12px; margin-bottom:22px;">
                <p style="margin:0 0 8px; font-size:13.5px; font-weight:700; color:#26222f;">Satu produk, dua kemungkinan bentuk</p>
                <ul style="margin:0; padding-left:20px; font-size:13px; line-height:21px; color:#555;">
                    <li><b>Produk biasa</b> (satu barang, satu harga) — mis. <i>Stiker A</i>.</li>
                    <li><b>Produk pilihan</b> (pelanggan memilih) — mis. <i>Standee Arknights</i>. Di halaman produk, pelanggan melihat daftar <b>Karakter</b> dan memilih salah satu. Tiap pilihan itulah yang disebut <b>varian</b>, dan masing-masing punya harga & stok sendiri.</li>
                </ul>
            </div>

            {{-- 3. Bentuk berkas --}}
            <p style="margin:0 0 8px; font-size:13.5px; font-weight:700; color:#26222f;">Bentuk berkasnya seperti ini</p>
            <p style="margin:0 0 10px; font-size:13px; line-height:20px; color:#757575;">
                Satu baris = satu barang. Perhatikan: <b>kolom yang sama dipakai berbeda</b> tergantung barisnya — harga di baris <code>simple</code> adalah harga produk, di baris <code>variation</code> adalah harga varian.
            </p>
            <div style="overflow-x:auto; margin-bottom:10px;">
                <table style="border-collapse:collapse; font-size:12px; color:#555; white-space:nowrap;">
                    <thead>
                        <tr style="background:#26222f; color:#fff;">
                            <th style="padding:7px 10px; font-weight:600;">tipe</th>
                            <th style="padding:7px 10px; font-weight:600;">nama_produk</th>
                            <th style="padding:7px 10px; font-weight:600;">sku_produk</th>
                            <th style="padding:7px 10px; font-weight:600;">price_rmb</th>
                            <th style="padding:7px 10px; font-weight:600;">atribut1_nama</th>
                            <th style="padding:7px 10px; font-weight:600;">atribut1_nilai</th>
                            <th style="padding:7px 10px; font-weight:600;">nama_varian</th>
                            <th style="padding:7px 10px; font-weight:600;">sku_induk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background:#FFFDF5;">
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">variable</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Standee Arknights</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-1</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Karakter</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                        </tr>
                        <tr>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">variation</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">110</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Phainon</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Phainon</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-1</b></td>
                        </tr>
                        <tr>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">variation</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">120</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Mydei</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Mydei</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-1</b></td>
                        </tr>
                        <tr style="background:#FBFBFC;">
                            <td style="padding:7px 10px;">simple</td>
                            <td style="padding:7px 10px;"><b>Stiker A</b></td>
                            <td style="padding:7px 10px;"><b>STIKER-1</b></td>
                            <td style="padding:7px 10px;"><b>50</b></td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div style="padding:12px 14px; border:1px solid #E7D3AE; border-radius:10px; background:#FDF9F2; margin-bottom:10px;">
                <p style="margin:0 0 6px; font-size:12.5px; font-weight:700; color:#8A5B12;">Nilai atribut = nama varian</p>
                <p style="margin:0; font-size:12.5px; line-height:19px; color:#7A622F;">
                    Di baris <code>variation</code>, <code>atribut1_nilai</code> dan <code>nama_varian</code> isinya <b>sama</b> — "Phainon" ya Phainon.
                    <code>atribut1_nilai</code> yang menyusun daftar pilihan di halaman produk, <code>nama_varian</code> yang tampil ke pembeli.
                    Isi salah satunya saja juga boleh — sistem menyalin dari yang terisi.
                </p>
            </div>
            <div style="padding:12px 14px; border:1px solid #E7D3AE; border-radius:10px; background:#FDF9F2; margin-bottom:10px;">
                <p style="margin:0 0 6px; font-size:12.5px; font-weight:700; color:#8A5B12;">Harga &amp; berat cuma satu kolom</p>
                <p style="margin:0; font-size:12.5px; line-height:19px; color:#7A622F;">
                    <code>price_rmb</code>, <code>berat_gram</code>, dan <code>ketersediaan</code> dibaca menurut <code>tipe</code> barisnya:
                    di baris <b>simple</b> itu milik produk, di baris <b>variation</b> itu milik varian. Tidak ada kolom harga kedua.
                </p>
            </div>
            <p style="margin:0 0 10px; font-size:12.5px; line-height:19px; color:#757575;">
                <b>Yang dicetak tebal adalah yang wajib.</b> Baris induk cukup menamai pilihannya ("Karakter"); daftar nilainya tersusun dari baris-baris varian di bawahnya.
            </p>
            <p style="margin:0 0 22px; font-size:12.5px; line-height:19px; color:#757575;">
                Baca polanya: baris pertama <b>membuat produk &amp; menamai pilihannya</b> ("Karakter").
                Dua baris berikutnya <b>membuat pilihannya</b> (Phainon, Mydei) — kolom <code>sku_induk</code> yang menghubungkan pilihan ke produknya.
                Kalau kamu punya satu barang saja tanpa pilihan, cukup satu baris dan kolom pilihan dikosongkan.
            </p>

            {{-- 4. Istilah --}}
            <p style="margin:0 0 10px; font-size:13.5px; font-weight:700; color:#26222f;">Arti kolomnya</p>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:10px; margin-bottom:22px;">
                @foreach ([
                    ['tipe', 'simple = satu barang tanpa pilihan, variable = produk dengan pilihan, variation = baris tiap pilihan.'],
                    ['nama_produk', 'Nama yang dilihat pembeli di toko. Hanya di baris produk.'],
                    ['sku_produk', 'Kode unik buatanmu untuk barang ini (mis. STANDEE-1). Boleh dikosongkan — sistem akan memberi kode sendiri.'],
                    ['atribut{n}_nama', 'Nama pilihannya, mis. "Karakter" atau "Ukuran". Cukup ditulis sekali di baris induk.'],
                    ['atribut{n}_nilai', 'Satu pilihan, ditulis di baris variannya (mis. Phainon) — nilainya sama dengan nama varian.'],
                    ['nama_varian', 'Nama pilihan yang tampil ke pembeli (mis. Phainon).'],
                    ['sku_varian', 'Kode untuk pilihan itu. Tidak wajib dan tidak harus unik — yang unik hanya SKU produk.'],
                    ['sku_induk', 'Kode produk induknya. Ini penghubungnya — wajib sama persis dengan sku_produk di baris induk.'],
                    ['price_rmb', 'Harga modal Yuan. Baris simple = harga produk; baris variation = harga varian itu.'],
                    ['berat_gram', 'Berat gram — aturannya sama dengan harga.'],
                    ['ketersediaan', 'tersedia, kosong, atau po (pre-order) — aturannya sama dengan harga.'],
                    ['status', 'published (langsung tampil), draft (disimpan dulu), hidden (disembunyikan). Hanya di baris produk.'],
                    ['tags', 'Label barang, mis. last-stock. Beberapa label dipisah koma.'],
                ] as $istilah)
                    <div style="padding:10px 12px; background:#F9FAFB; border-radius:10px;">
                        <p style="margin:0 0 3px; font-size:12px; font-weight:700; color:#26222f;">{{ $istilah[0] }}</p>
                        <p style="margin:0; font-size:12.5px; line-height:18px; color:#757575;">{{ $istilah[1] }}</p>
                    </div>
                @endforeach
            </div>

            {{-- 5. Aturan --}}
            <p style="margin:0 0 10px; font-size:13.5px; font-weight:700; color:#26222f;">Yang perlu diingat</p>
            <ul style="margin:0 0 20px; padding-left:22px; font-size:13px; line-height:22px; color:#555;">
                <li><b>Urutan baris tidak masalah.</b> Produk induk boleh ditulis di bawah pilihannya.</li>
                <li><b>Tulis kode produk (sku_induk) dengan benar.</b> Kalau salah ketik, pilihan itu dilewati dan dilaporkan di atas tabel.</li>
                <li><b>Isi dulu nama pilihannya</b> di baris induk (mis. "Karakter"). Nilai-nilainya menyusul sendiri dari baris varian.</li>
                <li><b>Simpan sebagai CSV</b> (bukan .xlsx). Di Excel: <i>File → Save As → CSV UTF-8</i>.</li>
            </ul>

            <div style="display:flex; gap:10px; align-items:flex-start; padding:13px 15px; border:1px solid #A7D7B4; border-radius:12px; background:#F1F9F4; font-size:13px; line-height:20px; color:#167A3D;">
                <i class="bi bi-check2-circle"></i>
                <span><b>Aman dicoba.</b> Impor hanya <b>menambah</b> — produk yang sudah ada tidak akan tertimpa atau terhapus. Kalau ada yang salah, cukup hapus produk hasil impornya lalu impor berkas yang sudah diperbaiki.</span>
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
