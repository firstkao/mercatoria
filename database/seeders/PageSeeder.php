<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    /**
     * Konten awal halaman FAQ — publik juga buat pemulihan satu baris via
     * tinker tanpa menyentuh database lain:
     *   Page::where('slug','faq')->update(['content' => PageSeeder::FAQ_CONTENT])
     */
    /**
     * Konten awal halaman FAQ. Publik juga buat pemulihan satu baris via tinker
     * tanpa menyentuh data lain:
     *   Page::where('slug','faq')->update(['content' => PageSeeder::FAQ_CONTENT])
     */
    public const FAQ_CONTENT = <<<'HTML'
<h4 class="faq-q">Apakah harga yang tertera sudah termasuk semua biaya (All-In)?</h4>
<p>Ya, semua harga yang tertera di website sudah termasuk biaya pengiriman ke Indonesia dan packing. Namun <strong>BELUM termasuk biaya ongkos kirim lokal</strong> dari gudang kami di Indonesia ke alamat tujuanmu — ongkir lokal dibayar saat checkout di marketplace. Perhatikan ketentuan biaya platform berikut:</p>
<ul>
<li><strong>Checkout via Toco:</strong> biaya admin hanya Rp 1.</li>
<li><strong>Checkout via Shopee:</strong> DP dikenakan tambahan biaya administrasi Shopee 30,3% dari sisa tagihan; Bayar Penuh dikenakan biaya admin Rp 2.000.</li>
</ul>
<h4 class="faq-q">Apa perbedaan label Presale, Limited, dan Last Stock pada produk?</h4>
<ul>
<li><strong>Presale:</strong> barang memiliki jadwal rilis dari official (biasanya memakan waktu <strong>120–200 hari kerja</strong> setelah pemesanan). <em>Catatan: tanggal pasti rilis tidak bisa diprediksi secara presisi di awal, karena estimasi pengiriman baru dapat dipastikan dari sistem Taobao setelah barang berhasil di-order ke official store.</em></li>
<li><strong>Limited:</strong> barang <strong>hanya dijual satu kali melalui satu periode Pre-Order</strong> — termasuk versi kolaborasi (collab), baik yang ditutup pada tanggal tertentu maupun yang jalan sampai stoknya habis. Setelah itu, produk tidak akan diproduksi ulang maupun dibuka Pre-Order kembali. Jika stok habis, barang dipastikan <em>discontinued</em>.</li>
<li><strong>Last Stock:</strong> stok yang tersisa <strong>amat sangat terbatas</strong>. Barang ini masih mungkin muncul kembali di kemudian hari, namun <strong>tidak dijamin</strong>. Jika kamu tertarik, jangan menunggu restock.</li>
</ul>
<h4 class="faq-q">Kapan pesanan akan diproses?</h4>
<ul>
<li><strong>Barang Ready Stock / Non-Presale:</strong> seluruh pesanan diproses secara massal (batching) setiap tanggal 26 setiap bulannya.</li>
<li><strong>Barang Presale / Pre-Order (PO):</strong> pesanan diproses secara berkala mengikuti cut-off time masing-masing PO. Paling lambat, pemesanan ke official dilakukan setelah pukul 15.00 WIB.</li>
</ul>
<p>📌 Catatan: mohon selesaikan pembayaran sebelum batas waktu yang ditentukan agar pesanan tidak hangus.</p>
<h4 class="faq-q">Berapa lama waktu yang dibutuhkan untuk pengiriman pesanan?</h4>
<p>Terdapat 2 kondisi operasional yang perlu dipahami terkait estimasi waktu pengiriman hingga tiba di Indonesia:</p>
<ul>
<li><strong>Barang Ready Stock / Non-Presale:</strong> setelah pesanan dikonfirmasi, official membutuhkan waktu estimasi 5 hari kerja untuk memproses pengiriman ke gudang transit kami. Estimasi waktu pengiriman hingga tiba di Indonesia sekitar 1,5 bulan (45 hari) sejak barang diberangkatkan dari gudang transit.</li>
<li><strong>Barang Presale / Pre-Order (PO):</strong> pembeli wajib menunggu hingga barang rilis sesuai jadwal official. Saat ini rata-rata toko official di Tmall membutuhkan waktu proses produksi dan pengiriman barang presale minimal 120 hari kerja sejak tanggal pemesanan ditutup. Setelah barang tiba di gudang transit, estimasi perjalanan ke Indonesia tetap sekitar 1,5 bulan (45 hari).</li>
</ul>
<p>⚠️ <strong>DISCLAIMER PENTING:</strong> seluruh estimasi bersifat linier dalam kondisi normal dan <em>BELUM TERMASUK</em> potensi keterlambatan akibat inspeksi kepabeanan di Bea Cukai (seperti pemeriksaan Jalur Merah) maupun hambatan eksternal lain (cuaca ekstrem, kelangkaan kontainer, libur nasional) yang berada di luar kendali operasional <strong>Mercatoria</strong>.</p>
<h4 class="faq-q">Metode pembayaran apa saja yang tersedia?</h4>
<p>Saat ini <strong>Mercatoria</strong> menerima skema Down Payment (DP) maupun pembayaran penuh (Full Payment). Pembayaran dapat dilakukan melalui transfer Bank BCA, QRIS, atau ShopeePay.</p>
<h4 class="faq-q">Berapa jumlah Down Payment (DP) yang diterima?</h4>
<p>Nilai Down Payment (DP) sebesar 50% dari total transaksi. Sisa pelunasan dapat diselesaikan nanti saat barang tiba melalui checkout di Toco atau Shopee.</p>
<h4 class="faq-q">Bagaimana cara melakukan pembayaran Down Payment (DP)?</h4>
<p>Pembayaran DP dapat dilakukan dengan mudah saat melakukan proses <em>checkout</em> di website. Panduan langkah demi langkah mengenai metode pembayaran dan pengisian data bisa dibaca selengkapnya di halaman <a href="/cara-belanja"><strong>Cara Belanja</strong></a>.</p>
<h4 class="faq-q">Apakah bisa mengajukan permintaan untuk mencarikan barang tertentu?</h4>
<p>Ya, <strong>Mercatoria</strong> melayani pencarian barang tertentu <em>(personal order)</em>. Namun perlu dicatat, jika barang tersebut bersifat terbatas <em>(limited)</em>, langka atau eksklusif, peluang mendapatkannya akan lebih kecil dan harganya cenderung lebih tinggi dari harga standar pasar.</p>
<h4 class="faq-q">Apakah bisa mengajukan request order produk dari Tmall yang tidak ada di katalog website?</h4>
<p>Tentu saja bisa. <strong>Mercatoria</strong> menerima <em>personal order</em> untuk seluruh produk yang tersedia di platform Tmall resmi.</p>
<h4 class="faq-q">Apakah bisa melakukan request pembelian dari penjual di Taobao?</h4>
<p>Ya, <strong>Mercatoria</strong> dapat membantu memproses pembelian custom request dari Taobao. Kami akan membantu menghubungi penjual terlebih dahulu untuk memastikan ketersediaan barang. Namun perlu dicatat, keaslian produk, kondisi fisik barang, serta segala risiko transaksi dari pihak ketiga sepenuhnya berada di luar tanggung jawab <strong>Mercatoria</strong>.</p>
<h4 class="faq-q">Apakah ada diskon untuk pembelian dalam jumlah besar?</h4>
<p>Kami menyediakan diskon khusus pembelian dalam jumlah besar. Untuk informasi lebih lanjut mengenai syarat dan penawaran diskon, silakan hubungi kami melalui WhatsApp untuk diskusi lebih lanjut.</p>
<h4 class="faq-q">Apakah dapat mendaftar sebagai reseller?</h4>
<p>Ya, <strong>Mercatoria</strong> membuka kesempatan untuk mendaftar sebagai <em>reseller</em>. Pendaftaran dapat dilakukan melalui halaman <a href="/reseller"><strong>Reseller</strong></a>.</p>
<h4 class="faq-q">Di mana aturan lengkap soal pembatalan pesanan, pengembalian dana/barang, garansi, dan penitipan barang?</h4>
<p>Aturan lengkapnya dikumpulkan di halaman <a href="/tnc"><strong>Syarat &amp; Ketentuan</strong></a>.</p>
<h4 class="faq-q">Kurir apa saja yang tersedia untuk pengiriman langsung?</h4>
<p>Saat checkout, kamu bisa memilih pengiriman langsung via kurir: <strong>JNE</strong>, <strong>J&T Express</strong>, atau <strong>Lion Parcel</strong>. Masing-masing menawarkan beberapa layanan (REG/YES/SPS untuk JNE, EZ untuk J&T, REGPACK/BIGPACK untuk Lion Parcel). Ongkir dihitung otomatis berdasarkan berat dan alamat tujuan.</p>
<h4 class="faq-q">Apa bedanya checkout via marketplace (Toco/Shopee) dengan via kurir?</h4>
<p>Checkout via <strong>marketplace</strong> (Toco/Shopee): barang dikirim dari gudang China ke gudang Indonesia, lalu customer melunasi &amp; mengambil/memesan ongkir lokal. Checkout via <strong>kurir</strong> (JNE/J&T/Lion Parcel): barang dikirim langsung dari gudang China ke alamat customer di Indonesia tanpa transit gudang Indonesia — cocok untuk yang mau cepat terima.</p>
<h4 class="faq-q">Apakah asuransi pengiriman tersedia untuk kurir?</h4>
<p>Ya. Setiap kurir memiliki premi asuransi berbeda: JNE 0,2%, J&T 0,2%, Lion Parcel 0,4% dari nilai barang setelah diskon. Premi dihitung otomatis saat checkout.</p>
<h4 class="faq-q">Apakah bisa memilih kurir dan marketplace sekaligus?</h4>
<p>Tidak. Satu pesanan hanya bisa menggunakan satu jalur pengiriman: marketplace (Toco/Shopee) ATAU kurir (JNE/J&T/Lion Parcel). Pilih sesuai kebutuhanmu.</p>
HTML;

    public function run(): void
    {
        $pages = [
            'tentang-kami' => 'Tentang Kami',
            'faq' => 'FAQ',
            'cara-belanja' => 'Cara Belanja',
            'tnc' => 'Syarat & Ketentuan',
            'kebijakan-privasi' => 'Kebijakan Privasi',
        ];

        // Konten awal per slug (firstOrCreate — halaman yang sudah ada, termasuk yang
        // sudah disunting lewat CMS admin, TIDAK ditimpa oleh seeder).
        $content = [
            // Keputusan desain: konten Tentang Kami mengikuti halaman lama (WordPress) —
            // logo di public/logo.png, judul, lalu 3 paragraf perkenalan.
            // Keputusan desain: logo rata tengah — pakai class cm-center (bukan style
            // inline, biar lolos sanitasi), img dikembalikan inline-block karena preflight
            // Tailwind bikin img block sehingga text-align tak memengaruhinya.
            'tentang-kami' => <<<'HTML'
<p class="cm-center"><img src="/logo.png" alt="Mercatoria" width="280" /></p>
<h3 class="cm-center">MERCATORIA</h3>
<p>Sejak tahun 2022, kami telah menjadi jembatan terpercaya yang menghubungkan konsumen Indonesia dengan dunia merchandise game yang luas dan beragam di Taobao Mall. Sebagai Group Order Manager (GOM) yang berpengalaman, kami menangani kompleksitas pengadaan internasional, memastikan pengalaman pembelian yang lancar dan dapat diandalkan.</p>
<p>Kami menawarkan berbagai macam produk yang dipilih dengan cermat dan bersumber langsung dari Taobao Mall, dengan pengiriman aman ke Indonesia. Komitmen kami adalah menyediakan akses ke barang-barang unik, dipadukan dengan komunikasi yang transparan dan dukungan pelanggan yang berdedikasi. Karena proses pengiriman internasional dan bea cukai, produk kami ditawarkan sebagai pre-order, yang membutuhkan waktu pengiriman 100-250 hari.</p>
<p>Kami menghargai kesabaran dan pengertian Anda.</p>
HTML,
            'faq' => self::FAQ_CONTENT,
            'cara-belanja' => <<<'HTML'
<p>Panduan lengkap alur belanja <strong>Mercatoria</strong>, dari memilih produk sampai barang tiba di tanganmu.</p>
<h3>1. Pilih Produk Impianmu</h3>
<p>Jelajahi katalog produk <strong>Mercatoria</strong> dan temukan barang-barang yang ingin kamu beli. Pastikan kamu sudah membaca deskripsi produk dan memilih varian yang benar sebelum lanjut ke tahap berikutnya.</p>
<h3>2. Tambahkan ke Keranjang</h3>
<p>Setelah menemukan produk yang diinginkan, klik tombol <strong>Tambah ke Keranjang</strong> untuk memasukkannya ke daftar belanjaanmu.</p>
<h3>3. Checkout dan Buat Pesanan</h3>
<p>Buka halaman Keranjang, centang barang yang ingin dibeli, lalu klik <strong>Lanjutkan ke checkout</strong>. Di halaman checkout, pilih skema pembayaran — <strong>Bayar Penuh</strong> (100%) atau <strong>DP</strong> (50% dulu) — beserta metode pembayaran. Punya koin atau voucher? Gunakan untuk potongan harga.</p>
<p>Klik buat pesanan: pesananmu terbentuk dengan status <strong>Menunggu Pembayaran</strong>.</p>
<h3>4. Bayar dan Unggah Bukti Transfer</h3>
<p>Buka pesananmu dari Tagihan Saya atau Pesanan Saya, lalu transfer sesuai nominal yang tertera ke rekening/QR yang ditampilkan.</p>
<ul>
<li>Unggah bukti transfer (screenshot/foto struk) maksimal <strong>1×24 jam</strong> sejak pesanan dibuat — setelah itu pesanan otomatis batal berstatus Pembayaran Gagal dan koin/voucher yang dipakai hangus.</li>
<li>Bukti hanya bisa diunggah satu kali. Jika ditolak admin, kamu mendapat waktu 1×24 jam lagi untuk unggah ulang.</li>
<li>Setelah bukti diverifikasi, pesananmu langsung masuk antrean proses.</li>
</ul>
<h3>5. Jadwal Proses Pesanan</h3>
<ul>
<li><strong>Reguler:</strong> pesanan diproses serentak pada tanggal 26 setiap bulannya.</li>
<li><strong>Pre-Order / Presale:</strong> pesanan mengikuti batas waktu PO terkait — diproses setelah pukul 15.00 WIB pada hari terakhir masa Pre-Order.</li>
</ul>
<h3>6. Pantau Progress Pesananmu</h3>
<p>Pantau perkembangan pesanan lewat tab <strong>Pesanan Saya</strong> di Dashboard Akun. Buka detail pesanan untuk melihat timeline lengkap: Menunggu Pembayaran → Sedang Diproses → Sampai WH China → Dikirim ke Indonesia → Bea Cukai → Sampai WH Indonesia → Selesai. Kamu juga mendapat notifikasi setiap ada perubahan status.</p>
<h3>7. Checkout Toco/Shopee &amp; Pengiriman</h3>
<p>Setelah barang sampai di gudang Indonesia, kamu mendapat pemberitahuan resmi. Lakukan checkout (CO) di Toco atau Shopee sesuai instruksi di halaman pesanan:</p>
<ul>
<li><strong>Bayar Penuh:</strong> bayar biaya admin logistik marketplace agar resi pengiriman terbit.</li>
<li><strong>DP:</strong> lunasi sisa 50% + biaya admin lewat checkout marketplace.</li>
</ul>
<p>Tidak ada tombol pelunasan di website — pelunasan terjadi lewat marketplace. Wajib checkout maksimal <strong>7 hari</strong> sejak barang sampai di gudang Indonesia; lebih dari itu pesanan berstatus Hangus. Tidak ada biaya ongkir tambahan di website — pengiriman lokal dari gudang Jakarta memakai logistik marketplace. Setelah checkout, pesananmu dikirim ke alamatmu.</p>
<h3>7b. Alternatif: Pengiriman Langsung via Kurir</h3>
<p>Selain jalur marketplace, kamu juga bisa memilih <strong>pengiriman langsung via kurir</strong> saat checkout: <strong>JNE</strong>, <strong>J&T Express</strong>, atau <strong>Lion Parcel</strong>. Barang dikirim langsung dari gudang China ke alamatmu di Indonesia tanpa transit gudang Indonesia.</p>
<ul>
<li>Pilih kurir di halaman checkout → pilih layanan (REG/YES/SPS untuk JNE, EZ untuk J&T, REGPACK/BIGPACK untuk Lion Parcel).</li>
<li>Ongkir dihitung otomatis berdasarkan berat barang dan alamat tujuan.</li>
<li>Premi asuransi per kurir: JNE 0,2%, J&T 0,2%, Lion Parcel 0,4% dari nilai barang.</li>
<li>Pesanan kurir wajib <strong>Bayar Penuh</strong> (skema DP tidak tersedia).</li>
<li>Satu pesanan hanya bisa menggunakan satu jalur: marketplace ATAU kurir.</li>
</ul>
<h3>8. Kumpulkan Koin, Banyak Caranya</h3>
<ul>
<li><strong>Share produk:</strong> dapat +5 koin per klik (per IP unik Indonesia).</li>
<li><strong>Undang teman:</strong> pengundang dapat +3.000 koin, temanmu +1.000 koin — saat pesanan pertama temanmu selesai.</li>
<li><strong>Absen harian:</strong> +1 koin per hari, streak 7 hari berturut-turut dapat bonus +3 koin.</li>
<li><strong>Ulang tahun:</strong> bonus 5.000 koin + voucher spesial otomatis masuk ke dompetmu.</li>
</ul>
<h3>9. Cari Barang Ready? Cek Shopee &amp; Toco!</h3>
<p>Jika kamu mencari barang Ready Stock dan siap kirim, jangan ragu mengunjungi Shopee &amp; Toco <strong>Mercatoria</strong>.</p>
HTML,
            'tnc' => <<<'HTML'
<p>Dengan menggunakan situs dan layanan <strong>MERCATORIA</strong>, kamu dianggap telah membaca dan menyetujui ketentuan berikut. Detail lengkap tiap aturan tersedia di halaman <a href="/faq"><strong>FAQ</strong></a>.</p>
<h3>1. Status Layanan</h3>
<p><strong>MERCATORIA</strong> adalah Group Order Manager (GOM) yang mengadaikan merchandise game dari Taobao/Tmall ke Indonesia. Karena proses pengiriman internasional dan bea cukai, seluruh produk ditawarkan dengan skema <strong>pre-order</strong> dengan estimasi pengiriman yang dijelaskan pada tiap produk dan di FAQ.</p>
<h3>2. Pesanan & Pembayaran</h3>
<ul>
<li>Pesanan terbentuk setelah checkout di situs, berstatus <strong>Menunggu Pembayaran</strong>.</li>
<li>Bukti transfer wajib diunggah maksimal <strong>1×24 jam</strong> sejak pesanan dibuat; melewati batas, pesanan otomatis batal berstatus Pembayaran Gagal dan koin/voucher yang dipakai hangus.</li>
<li>Bukti hanya bisa diunggah satu kali; jika ditolak admin, tersedia <strong>1×24 jam</strong> untuk unggah ulang.</li>
<li>Skema pembayaran: <strong>Bayar Penuh</strong> atau <strong>DP 50%</strong>; pelunasan DP dilakukan lewat checkout di Toco/Shopee saat barang tiba di gudang Indonesia.</li>
</ul>
<h3>3. Jadwal Proses & Estimasi</h3>
<ul>
<li>Barang ready stock diproses serentak tanggal <strong>26</strong> setiap bulan; pre-order mengikuti <em>cut-off</em> masing-masing PO (paling lambat pukul <strong>15.00 WIB</strong> di hari terakhir).</li>
<li>Estimasi presale 120–200 hari kerja + ±45 hari perjalanan ke Indonesia; seluruh estimasi <strong>belum termasuk</strong> keterlambatan kepabeanan/kekuatan di luar kendali (Jalur Merah, cuaca, libur nasional, dsb.).</li>
</ul>
<h3>4. Pembatalan & Pengembalian Dana</h3>
<p>Pesanan yang sudah diproses <strong>TIDAK DAPAT dibatalkan</strong> atau di-refund dengan alasan pribadi apa pun. Namun, pesanan dibatalkan otomatis oleh sistem dengan <strong>PENGEMBALIAN DANA PENUH (100% Full Refund)</strong> jika terjadi kondisi berikut:</p>
<ol>
<li>Kuota minimum pembelian batch tidak terpenuhi.</li>
<li>Stok barang sudah habis/kosong.</li>
</ol>
<h3>5. Pengembalian Barang</h3>
<p>Pengembalian barang hanya dapat dilakukan jika terjadi kesalahan pengiriman oleh <strong>Mercatoria</strong>. Barang harus dalam kondisi segel, belum dibuka, dan pengembalian hanya diproses melalui <em>marketplace</em>. Jika memenuhi syarat, pelanggan menerima refund sesuai kebijakan. Pengembalian dengan alasan cacat pabrik tidak diterima dan akan ditolak; pelanggan yang memaksakan pengembalian dengan alasan tersebut dapat dimasukkan ke dalam daftar hitam (<em>blacklist</em>) <strong>Mercatoria</strong>.</p>
<h3>6. Garansi</h3>
<p>Semua produk yang dijual oleh <strong>Mercatoria</strong> bersumber dari toko resmi (<em>official store</em>) di <em>Tmall</em>. Sebagian besar produk tidak dilengkapi garansi karena kebijakan toko resmi yang tidak menyediakan pengembalian untuk cacat pabrik. Kerusakan atau kehilangan akibat kelalaian kurir berada di luar tanggung jawab <strong>Mercatoria</strong>, sehingga tidak ada garansi atau pengembalian untuk kasus tersebut.</p>
<h3>7. Hangus & Penyimpanan Barang</h3>
<p><strong>Mercatoria</strong> mengizinkan penyimpanan barang hanya dalam dua kasus:</p>
<p><strong>A.</strong> Pelanggan sedang bepergian ke luar kota/negeri, dengan syarat menghubungi <strong>Mercatoria</strong> terlebih dahulu untuk memberitahu perkiraan waktu kembali.</p>
<p><strong>B.</strong> Pelanggan ingin <em>checkout</em> pada tanggal kembar (contoh: 11.11) atau hari gajian (<em>payday sale</em>) dengan menginformasikan tanggal <em>checkout</em> yang diinginkan.</p>
<p>Menginapkan barang untuk menunggu pesanan lain yang sedang dalam perjalanan ke Indonesia tidak diperbolehkan. Wajib checkout (Toco/Shopee) maksimal <strong>7 hari</strong> sejak pemberitahuan barang tiba di gudang Indonesia. Jika tidak, barang beserta pembayaran (DP atau penuh) berstatus <strong>Hangus</strong> dan tidak dapat diklaim kembali.</p>
<h3>8. Lain-lain</h3>
<ul>
<li>Personal order/request barang tertentu dilayani dengan ketentuan di FAQ; risiko transaksi pihak ketiga (Taobao) berada di luar tanggung jawab <strong>MERCATORIA</strong>.</li>
<li>Perlindungan data pribadi diatur terpisah pada halaman <a href="/kebijakan-privasi"><strong>Kebijakan Privasi</strong></a>.</li>
<li>Aturan khusus akun, koin, voucher, dan program referral mengikuti ketentuan yang ditampilkan pada halaman terkait di situs.</li>
</ul>
<h3>9. Pengiriman via Kurir (JNE / J&T / Lion Parcel)</h3>
<ul>
<li>Pengiriman langsung via kurir (JNE, J&T Express, Lion Parcel) tersedia sebagai alternatif dari jalur marketplace (Toco/Shopee).</li>
<li>Satu pesanan hanya dapat menggunakan satu jalur pengiriman: marketplace ATAU kurir.</li>
<li>Ongkir dihitung otomatis berdasarkan berat barang dan alamat tujuan, dan ditampilkan saat checkout.</li>
<li>Premi asuransi per kurir: JNE 0,2%, J&T 0,2%, Lion Parcel 0,4% dari nilai barang setelah diskon.</li>
<li>Untuk pesanan kurir, barang dikirim langsung dari gudang China ke alamat customer di Indonesia tanpa transit gudang Indonesia.</li>
<li>Pesanan kurir wajib dibayar penuh (Full Payment) — skema DP tidak tersedia untuk jalur kurir.</li>
</ul>
HTML,
            'kebijakan-privasi' => <<<'HTML'
<p>Situs web <strong>MERCATORIA</strong> dimiliki oleh <strong>MERCATORIA</strong>, yang merupakan pengendali data untuk data pribadi Anda.</p>
<p>Kami telah mengadopsi Kebijakan Privasi ini, yang menentukan bagaimana kami memproses informasi yang dikumpulkan oleh <strong>MERCATORIA</strong>, serta memberikan alasan mengapa kami harus mengumpulkan data pribadi tertentu tentang Anda. Oleh karena itu, Anda harus membaca Kebijakan Privasi ini sebelum menggunakan situs web <strong>MERCATORIA</strong>.</p>
<p>Kami menjaga data pribadi Anda dan berkomitmen untuk menjamin kerahasiaan dan keamanan data tersebut.</p>
<h3>Informasi pribadi yang kami kumpulkan:</h3>
<p>Ketika Anda mengunjungi <strong>MERCATORIA</strong>, kami secara otomatis mengumpulkan informasi tertentu tentang perangkat Anda, termasuk informasi tentang browser web Anda, alamat IP, zona waktu, dan beberapa cookie yang terpasang di perangkat Anda. Selain itu, saat Anda menjelajahi Situs, kami mengumpulkan informasi tentang halaman web atau produk individu yang Anda lihat, situs web atau istilah pencarian yang merujuk Anda ke Situs, dan bagaimana Anda berinteraksi dengan Situs. Kami menyebut informasi yang dikumpulkan secara otomatis ini sebagai “Informasi Perangkat”. Selain itu, kami mungkin mengumpulkan data pribadi yang Anda berikan kepada kami (termasuk tetapi tidak terbatas pada Nama, Nama Belakang, Alamat, informasi pembayaran, dll.) selama pendaftaran untuk dapat memenuhi perjanjian.</p>
<h3>Mengapa kami memproses data Anda?</h3>
<p>Prioritas utama kami adalah keamanan data pelanggan, dan oleh karena itu, kami hanya dapat memproses data pengguna minimal, hanya sebanyak yang sangat diperlukan untuk mempertahankan situs web. Informasi yang dikumpulkan secara otomatis hanya digunakan untuk mengidentifikasi potensi kasus penyalahgunaan dan menetapkan informasi statistik mengenai penggunaan situs web. Informasi statistik ini tidak digabungkan dengan cara lain sehingga dapat mengidentifikasi pengguna tertentu dari sistem.</p>
<p>Anda dapat mengunjungi situs web tanpa memberi tahu kami siapa Anda atau mengungkapkan informasi apa pun yang dapat digunakan seseorang untuk mengidentifikasi Anda sebagai individu tertentu. Namun, jika Anda ingin menggunakan beberapa fitur situs web, atau jika Anda ingin menerima buletin kami atau memberikan detail lain dengan mengisi formulir, Anda dapat memberikan data pribadi kepada kami, seperti email Anda, nama depan, nama belakang, kota tempat tinggal, organisasi, nomor telepon. Anda dapat memilih untuk tidak memberikan data pribadi kepada kami, tetapi kemudian Anda mungkin tidak dapat memanfaatkan beberapa fitur situs web. Misalnya, Anda tidak akan dapat menerima Buletin kami atau menghubungi kami langsung dari situs web. Pengguna yang tidak yakin tentang informasi mana yang wajib disediakan dipersilakan untuk menghubungi kami.</p>
<h3>Keamanan Informasi:</h3>
<p>Kami mengamankan informasi yang Anda berikan di server komputer dalam lingkungan yang terkendali dan aman, dilindungi dari akses tidak sah, penggunaan, atau pengungkapan. Kami menjaga langkah-langkah administratif, teknis, dan fisik yang wajar untuk melindungi terhadap akses tidak sah, penggunaan, modifikasi, dan pengungkapan data pribadi dalam kendali dan penguasaan kami. Namun demikian, tidak ada transmisi data melalui Internet atau jaringan nirkabel yang dapat dijamin keamanannya.</p>
HTML,
        ];

        foreach ($pages as $slug => $title) {
            $default = '<p>'.$title.' Mercatoria.</p>';

            // firstOrCreate: halaman yang sudah disunting lewat CMS admin TIDAK ditimpa.
            // Pengecualian: halaman yang masih berisi konten placeholder default tetap
            // diisi konten aslinya (keputusan desain: kebijakan privasi dari situs lama).
            $page = Page::firstOrCreate(
                ['slug' => $slug],
                ['title' => $title, 'content' => $content[$slug] ?? $default, 'meta_description' => $title.' Mercatoria', 'status' => 'publish'],
            );

            if (isset($content[$slug]) && $page->content === $default) {
                $page->update(['content' => $content[$slug]]);
            }
        }
    }
}
