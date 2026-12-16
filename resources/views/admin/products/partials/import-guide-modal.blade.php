{{--
    Panduan format CSV impor — MODAL, bukan halaman/route terpisah.

    Isinya sengaja pendek: pemilik butuh (1) bentuk yang benar, (2) berkas
    contoh yang tinggal diisi, (3) 3 aturan yang paling sering bikin gagal.
    Dikosongkan otomatis oleh JS (lihat #import-csv-guide di index.blade.php).
--}}
<div id="import-guide-modal" role="dialog" aria-modal="true" aria-labelledby="import-guide-title"
     style="position:fixed; inset:0; z-index:9999; background:rgba(0,0,0,0.4); display:none; align-items:center; justify-content:center; padding:16px;">
    <div style="background:#fff; border-radius:16px; width:100%; max-width:720px; max-height:86vh; overflow-y:auto; box-shadow:0 25px 50px rgba(0,0,0,0.18);">

        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; padding:20px 22px 14px; border-bottom:1px solid #F9FAFB;">
            <div>
                <p id="import-guide-title" style="margin:0; font-size:16px; font-weight:700; color:#26222f; letter-spacing:-0.01em;">
                    Format CSV Impor Produk
                </p>
                <p style="margin:4px 0 0; font-size:12px; color:#757575;">
                    Unduh berkas contoh, isi, lalu pilih berkasnya lewat tombol Impor CSV.
                </p>
            </div>
            <button type="button" data-import-guide-close
                    style="border:none; background:none; font-size:22px; line-height:1; color:#757575; cursor:pointer; padding:0 4px;">&times;</button>
        </div>

        <div style="padding:18px 22px;">
            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px;">
                <a href="{{ route('office.products.import-template') }}"
                   style="display:inline-flex; align-items:center; gap:8px; background:#26222f; color:#fff; border:1px solid #26222f; padding:10px 18px; border-radius:9999px; font-size:13px; font-weight:600; text-decoration:none;">
                    <i class="bi bi-file-earmark-arrow-down"></i> Unduh CSV Contoh
                </a>
                <button type="button" data-import-guide-pick
                        style="display:inline-flex; align-items:center; gap:8px; background:#fff; color:#26222f; border:1px solid #ddd; padding:10px 18px; border-radius:9999px; font-size:13px; font-weight:600; cursor:pointer;">
                    <i class="bi bi-upload"></i> Sudah Siap — Pilih Berkas
                </button>
            </div>

            <p style="margin:0 0 8px; font-size:12px; font-weight:700; color:#555; text-transform:uppercase; letter-spacing:0.06em;">Tiga aturan penting</p>
            <ol style="margin:0 0 18px; padding-left:20px; font-size:13px; line-height:21px; color:#555;">
                <li><b>1 baris = 1 SKU.</b> Produk variable ditulis di 1 baris <code>variable</code>, lalu tiap variannya di baris <code>variation</code> dengan kolom <code>induk</code> = SKU produk induknya.</li>
                <li><b>Urutan baris bebas.</b> Semua produk dibuat dulu, baru varian ditautkan — varian sebelum induknya tetap aman.</li>
                <li><b>Atribut wajib ada.</b> Tanpa atribut, tab Atribut produk kosong. Isi <code>atribut1_nama</code> + <code>atribut1_nilai</code> di baris induk atau baris varian.</li>
            </ol>

            <p style="margin:0 0 8px; font-size:12px; font-weight:700; color:#555; text-transform:uppercase; letter-spacing:0.06em;">Bentuk paling sederhana</p>
            <pre style="margin:0 0 16px; overflow-x:auto; padding:12px 14px; background:#F9FAFB; border:1px solid #ddd; border-radius:10px; font-size:12px; line-height:19px; color:#26222f;">tipe,nama,sku,induk,price_rmb,atribut1_nama,atribut1_nilai
variable,Reog Ponorogo,REOG-1,,100,Karakter,Karakter A|Karakter B
variation,Karakter A,REOG-1-A,REOG-1,110,Karakter,Karakter A
variation,Karakter B,REOG-1-B,REOG-1,120,Karakter,Karakter B</pre>

            <p style="margin:0 0 8px; font-size:12px; font-weight:700; color:#555; text-transform:uppercase; letter-spacing:0.06em;">Kolom atribut punya dua kelompok</p>
            <table style="width:100%; border-collapse:collapse; font-size:12px; color:#555; margin-bottom:16px;">
                <thead>
                    <tr style="background:#F9FAFB;">
                        <th style="text-align:left; padding:8px 10px; font-weight:700; color:#555;">Kolom</th>
                        <th style="text-align:left; padding:8px 10px; font-weight:700; color:#555; width:110px;">Untuk baris</th>
                        <th style="text-align:left; padding:8px 10px; font-weight:700; color:#555;">Isi</th>
                    </tr>
                </thead>
                <tbody>
                    <tr style="border-bottom:1px solid #F9FAFB;">
                        <td style="padding:8px 10px; font-weight:600; color:#26222f;">atribut1_nama hingga atribut3_nilai</td>
                        <td style="padding:8px 10px;">variation</td>
                        <td style="padding:8px 10px;">Satu pasang nama + nilai milik <b>satu varian</b>.</td>
                    </tr>
                    <tr style="border-bottom:1px solid #F9FAFB;">
                        <td style="padding:8px 10px; font-weight:600; color:#26222f;">atribut1_nama_produk, atribut1_nilai_produk, …</td>
                        <td style="padding:8px 10px;">variable</td>
                        <td style="padding:8px 10px;">Semua nilai produk dipisah <code>|</code>. Jumlah pasangan <b>tidak dibatasi</b> (lanjut atribut4, atribut5, …).</td>
                    </tr>
                </tbody>
            </table>
            <p style="margin:0 0 16px; font-size:12px; line-height:19px; color:#757575;">
                Cukup salah satu: kalau baris induk kosong, atribut dibangun dari baris varian — begitu pula sebaliknya.
            </p>

            <p style="margin:0 0 8px; font-size:12px; font-weight:700; color:#555; text-transform:uppercase; letter-spacing:0.06em;">Kolom inti</p>
            <p style="margin:0 0 16px; font-size:12px; line-height:20px; color:#555;">
                <code>tipe</code> (simple / variable / variation) ·
                <code>nama</code> ·
                <code>sku</code> (kosong → otomatis) ·
                <code>induk</code> (wajib di baris varian) ·
                <code>price_rmb</code> ·
                <code>berat_gram</code> ·
                <code>ketersediaan</code> (tersedia / kosong / po) ·
                <code>status</code> (published / draft / hidden) ·
                <code>kategori_merch</code> (nama Game) ·
                <code>toko</code> · <code>tags</code> (slug, dipisah koma) ·
                <code>gambar</code> · <code>deskripsi_gambar</code> (path atau URL)
            </p>

            <div style="display:flex; gap:10px; align-items:flex-start; padding:12px 14px; border:1px solid #A7D7B4; border-radius:10px; background:#F1F9F4; font-size:12px; line-height:19px; color:#167A3D;">
                <i class="bi bi-check2-circle"></i>
                <span><b>Impor selalu menambah</b>, tidak pernah menimpa/menghapus produk lama. Impor berkas yang sama dua kali = dua salinan. SKU bentrok dibuatkan unik (<code>REOG-2 → REOG-2-2</code>).</span>
            </div>

            @if ($guideAdaVarianTanpaAtribut)
                <div style="margin-top:10px; display:flex; gap:10px; align-items:flex-start; padding:12px 14px; border:1px solid #F3C4C4; border-radius:10px; background:#FFF5F5; font-size:12px; line-height:19px; color:#9E2B25;">
                    <i class="bi bi-exclamation-triangle"></i>
                    <span>
                        Ada produk bervarian <b>tanpa atribut</b> (sisa impor versi lama). Perbaiki dengan
                        <code>php artisan products:repair-attributes --dry-run</code>, lalu tanpa <code>--dry-run</code>.
                    </span>
                </div>
            @endif
        </div>
    </div>
</div>
