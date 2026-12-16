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
                Satu baris = satu barang. Produk berisi pilihan ditulis <b>berurutan</b>: baris induk (daftar pilihannya), lalu satu baris untuk setiap pilihan.
            </p>
            <div style="overflow-x:auto; margin-bottom:10px;">
                <table style="border-collapse:collapse; font-size:12px; color:#555; white-space:nowrap;">
                    <thead>
                        <tr style="background:#26222f; color:#fff;">
                            <th style="padding:7px 10px; font-weight:600;">nama_produk</th>
                            <th style="padding:7px 10px; font-weight:600;">sku_produk</th>
                            <th style="padding:7px 10px; font-weight:600;">atribut1_nama</th>
                            <th style="padding:7px 10px; font-weight:600;">atribut1_nilai</th>
                            <th style="padding:7px 10px; font-weight:600;">nama_varian</th>
                            <th style="padding:7px 10px; font-weight:600;">sku_varian</th>
                            <th style="padding:7px 10px; font-weight:600;">sku_induk</th>
                            <th style="padding:7px 10px; font-weight:600;">price_rmb</th>
                            <th style="padding:7px 10px; font-weight:600;">price_rmb_varian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="background:#FFFDF5;">
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Standee Arknights</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-1</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Karakter</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(boleh kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong — harga di tiap varian)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                        </tr>
                        <tr>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Phainon</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(boleh kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-1</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">110</td>
                        </tr>
                        <tr>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>Mydei</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(boleh kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;"><b>STANDEE-1</b></td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; border-bottom:1px solid #F1F0F4;">120</td>
                        </tr>
                        <tr style="background:#FBFBFC;">
                            <td style="padding:7px 10px;"><b>Stiker A</b></td>
                            <td style="padding:7px 10px;"><b>STIKER-1</b></td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                            <td style="padding:7px 10px;"><b>50</b></td>
                            <td style="padding:7px 10px; color:#aaa;">(kosong)</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div style="padding:12px 14px; border:1px solid #E7D3AE; border-radius:10px; background:#FDF9F2; margin-bottom:10px;">
                <p style="margin:0 0 6px; font-size:12.5px; font-weight:700; color:#8A5B12;">Harga ditaruh di mana? Lihat barisnya.</p>
                <p style="margin:0; font-size:12.5px; line-height:19px; color:#7A622F;">
                    Baris <b>simple</b> (Stiker A) → harga di kolom <code>price_rmb</code> pada baris itu.
                    Baris <b>variable</b> (Standee) → kolom <code>price_rmb</code> dikosongkan, harga ditulis di tiap baris varian pada <code>price_rmb_varian</code>.
                    Aturan yang sama berlaku untuk <code>berat_gram</code> / <code>berat_gram_varian</code>.
                </p>
            </div>
            <p style="margin:0 0 10px; font-size:12.5px; line-height:19px; color:#757575;">
                <b>Yang dicetak tebal adalah yang wajib.</b> Hanya itu. Daftar pilihan (Phainon, Mydei) <b>disimpulkan sendiri</b> dari baris-baris varian — kamu tidak perlu menulis ulang daftarnya di baris induk.
            </p>
            <div style="padding:12px 14px; border:1px solid #C9D7F0; border-radius:10px; background:#F4F7FD; margin-bottom:22px;">
                <p style="margin:0 0 6px; font-size:12.5px; font-weight:700; color:#2A4A86;">Kalau kamu sudah punya daftar pilihan di Excel</p>
                <p style="margin:0; font-size:12.5px; line-height:19px; color:#41547A;">
                    Boleh ditempel sekaligus di kolom <code>atribut1_nilai</code> dengan pemisah <code>|</code> — mis. <code>Phainon|Mydei</code>.
                    Hasilnya sama; importer menggabungkan keduanya.
                </p>
            </div>
            <p style="margin:0 0 22px; font-size:12.5px; line-height:19px; color:#757575;">
                Baca polanya: baris pertama <b>membuat produk &amp; menamai pilihannya</b> ("Karakter").
                Dua baris berikutnya <b>membuat pilihannya</b> (Phainon, Mydei) — kolom <code>sku_induk</code> yang menghubungkan pilihan ke produknya.
                Kalau kamu punya satu barang saja tanpa pilihan, cukup satu baris dan kolom pilihan dikosongkan.
            </p>

            {{-- 4. Istilah --}}
            <p style="margin:0 0 10px; font-size:13.5px; font-weight:700; color:#26222f;">Arti kolomnya</p>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:10px; margin-bottom:22px;">
                @foreach ([
                    ['nama_produk', 'Nama yang dilihat pembeli di toko.'],
                    ['sku_produk', 'Kode unik buatanmu untuk barang ini (mis. STANDEE-1). Boleh dikosongkan — sistem akan memberi kode sendiri.'],
                    ['atribut{n}_nama', 'Nama pilihannya, mis. "Karakter" atau "Ukuran". Cukup ditulis sekali di baris induk.'],
                    ['atribut{n}_nilai', 'Boleh dikosongkan — daftar pilihan sudah otomatis diambil dari baris varian. Isi hanya kalau kamu memang sudah punya daftarnya (pisahkan dengan | ).'],
                    ['nama_varian', 'Nama satu pilihan, mis. Phainon. Ini satu-satunya yang wajib di baris varian.'],
                    ['sku_varian', 'Kode unik untuk pilihan itu. Boleh dikosongkan — dibuat otomatis dari namanya.'],
                    ['sku_induk', 'Kode produk induknya. Ini penghubungnya — wajib sama persis dengan sku_produk di baris induk.'],
                    ['price_rmb / price_rmb_varian', 'Harga modal dalam Yuan. Produk biasa (simple): isi price_rmb di barisnya. Produk dengan pilihan: kosongkan price_rmb induk, isi price_rmb_varian di tiap varian.'],
                    ['berat_gram / berat_gram_varian', 'Berat barang dalam gram — aturannya sama dengan harga.'],
                    ['ketersediaan / ketersediaan_varian', 'tersedia, kosong, atau po (pre-order).'],
                    ['status', 'published (langsung tampil), draft (disimpan dulu), hidden (disembunyikan).'],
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
