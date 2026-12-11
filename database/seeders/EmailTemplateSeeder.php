<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

/**
 * PRD 24: template email bawaan (override-able lewat /office).
 *
 * Aturan isi (umpan pemilik 11 Des — audit kandungan $impeccable): layout
 * branded hidup di repo (resources/views/mail/branded.blade.php), body di sini
 * = KANDUNGAN. Setiap body mengikuti pola email toko online yang layak:
 * kejadian (spesifik, sebut no/nilai) → konteks atau langkah berikutnya →
 * catatan penutup. Satu variabel HANYA boleh dipakai bila pengirimnya
 * benar-benar mengirimkannya (lihat pemetaan di EmailTemplateController) —
 * placeholder tanpa nilai tetap tampil mentah {{...}} di email.
 */
class EmailTemplateSeeder extends Seeder
{
    public const TEMPLATES = [
        // ---- Verifikasi & akun -------------------------------------------------
        ['code' => 'verify_email', 'subject' => 'Verifikasi Email Mercatoria', 'body' => '<p style="margin:0 0 18px;font-size:15px;line-height:1.6;">Halo {{nama_user}},<br>verifikasi email <strong>{{email}}</strong> untuk mengaktifkan akun {{nama_toko}} kamu.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E1E4E8;border-radius:6px;padding:24px;background-color:#FFFFFF;"><p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Gunakan tombol di bawah email ini untuk memverifikasi emailmu.</p><p style="margin:0;font-size:13px;line-height:1.6;color:#757575;">Tautan berlaku 60 menit dan hanya dapat digunakan sekali. Jika tombol tidak berfungsi, salin tautan ini ke browser:<br>{{link}}</p></td></tr></table><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Kamu menerima email ini karena seseorang mendaftarkan email ini di {{nama_toko}}. Jika bukan kamu, abaikan email ini.</p>'],

        ['code' => 'reset_password', 'subject' => 'Reset Password Mercatoria', 'body' => 'Halo {{nama_user}}, klik tombol di bawah ini untuk mengatur ulang kata sandi Anda. Tautan berlaku 60 menit dan hanya dapat dipakai sekali.'],

        ['code' => 'admin_otp', 'subject' => 'Kode OTP Admin Mercatoria', 'body' => '<p style="margin:0 0 20px;font-size:15px;line-height:1.6;text-align:center;">Halo {{nama_user}},<br>mohon verifikasi identitasmu terlebih dahulu.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E1E4E8;border-radius:8px;padding:28px 24px;background:#FFFFFF;text-align:center;"><p style="margin:0 0 14px;font-family:\'IBM Plex Mono\',Consolas,\'Courier New\',monospace;font-size:11px;font-weight:600;letter-spacing:3px;color:#757575;text-transform:uppercase;">Kode Verifikasi</p><p style="margin:0 0 18px;"><span style="display:inline-block;padding:14px 20px;border:1px solid #E1E4E8;border-radius:8px;background:#F7F7F7;font-family:\'IBM Plex Mono\',Consolas,\'Courier New\',monospace;font-size:36px;font-weight:700;line-height:1;letter-spacing:12px;text-indent:12px;color:#26222F;">{{link}}</span></p><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Kode ini berlaku selama <strong>5 menit</strong> dan hanya dapat digunakan sekali.</p><p style="margin:0;font-size:14px;line-height:1.6;color:#9E2B25;"><strong>Mohon jangan bagikan kode ini kepada siapa pun</strong> — kami tidak akan pernah memintanya melalui telepon atau email.</p></td></tr></table><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Kamu menerima email ini karena kode OTP diminta untuk akun admin {{nama_toko}}. Jika bukan kamu yang meminta, abaikan email ini.</p>'],

        ['code' => 'welcome', 'subject' => 'Selamat Datang di Mercatoria', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, selamat bergabung di <strong>{{nama_toko}}</strong>! Akunmu sudah aktif dan siap dipakai.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Sebelum checkout pertama, lengkapi dulu <strong>data pengiriman</strong> (nama, alamat, no. HP) dari dashboard — cukup sekali, otomatis terpakai untuk semua pesanan berikutnya. Lalu jelajahi katalog per game favoritmu.</p><p style="margin:0;font-size:14px;line-height:1.7;">Setiap transaksi memberimu <strong>koin</strong> yang bisa jadi potongan harga di checkout, termasuk ulang tahun dan referral.</p><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Email ini dikirim otomatis saat pendaftaran akun. Ada kendala? Balas email ini — CS kami siap membantu.</p>'],

        ['code' => 'crush_deleted', 'subject' => 'Akun Crush Dihapus Mercatoria', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, akun lama kamu di {{nama_toko}} telah dihapus otomatis sesuai kebijakan pembersihan data akun yang tidak pernah aktif.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Seluruh data akun telah dibersihkan permanen dari sistem kami — tidak ada informasi pribadimu yang tersisa.</p><p style="margin:0;font-size:14px;line-height:1.7;">Masih ingin berbelanja? Daftar ulang kapan saja — prosesnya cepat dan katalognya menunggu.</p>'],

        ['code' => 'spammer_blocked', 'subject' => 'Akun Diblokir Mercatoria', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Akun <strong>{{email}}</strong> diblokir otomatis oleh sistem {{nama_toko}} karena aktivitas mencurigakan.</p><p style="margin:0;font-size:13px;line-height:1.6;color:#757575;">Tinjau atau batalkan blokir dari menu Spammer di panel admin. Email ini hanya untuk admin.</p>'],

        // ---- Pesanan & pembayaran ---------------------------------------------
        ['code' => 'order_created', 'subject' => 'Pesanan {{no_order}} Dibuat', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pesanan <strong>{{no_order}}</strong> senilai <strong>{{total}}</strong> berhasil dibuat.</p><p style="margin:0;font-size:14px;line-height:1.7;">Rincian item, skema pembayaran, dan status terbaru ada di ringkasan di bawah. Lakukan pembayaran sesuai skema yang kamu pilih, lalu <strong>unggah bukti transfer dari halaman detail pesanan</strong> — admin akan memverifikasi satu per satu.</p>'],

        ['code' => 'payment_verified', 'subject' => 'Pembayaran {{no_order}} Terverifikasi', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pembayaran untuk pesanan <strong>{{no_order}}</strong> sebesar <strong>{{total}}</strong> sudah kami terima dan verifikasi.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Pesananmu kini masuk antrean diproses. Setiap pergerakan status — <em>Sedang Diproses</em>, <em>Sampai WH China</em>, <em>Dikirim ke Indonesia</em> — selalu kami kabarkan ke email ini.</p><p style="margin:0;font-size:13px;line-height:1.6;color:#757575;">Detail pesanan bisa dipantau kapan pun dari dashboard akunmu.</p>'],

        ['code' => 'payment_rejected', 'subject' => 'Pembayaran {{no_order}} Ditolak', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, bukti pembayaran untuk pesanan <strong>{{no_order}}</strong> sebesar <strong>{{total}}</strong> belum dapat kami proses dan berstatus <strong>Ditolak</strong>.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Penyebab yang umum: nominal tidak sesuai, gambar bukti tidak terbaca, atau transfer belum diterima di rekening tujuan. <strong>Unggah ulang bukti yang jelas melalui tombol di bawah</strong> — pesananmu tetap aman selama masa verifikasi.</p><p style="margin:0;font-size:13px;line-height:1.6;color:#757575;">Yakin sudah transfer dengan benar? Balas email ini beserta bukti — CS kami bantu cek.</p>'],

        ['code' => 'order_status_changed', 'subject' => 'Status Pesanan {{no_order}} Berubah', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, status pesanan <strong>{{no_order}}</strong> senilai <strong>{{total}}</strong> kini <strong>{{status}}</strong>.</p><p style="margin:0;font-size:14px;line-height:1.7;">Perjalanan pesananmu selalu bisa dipantau dari dashboard — dan setiap perpindahan penting tetap kami kabarkan ke email ini, jadi kamu tidak perlu mengecek berkali-kali.</p>'],

        ['code' => 'order_completed', 'subject' => 'Pesanan {{no_order}} Selesai', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pesanan <strong>{{no_order}}</strong> telah selesai — barang sudah kamu terima dalam kondisi utuh.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Terima kasih sudah berbelanja di {{nama_toko}}. Simpan email ini sebagai bukti transaksi dan referensi garansi keluhan barang.</p><p style="margin:0;font-size:14px;line-height:1.7;">Sampai jumpa di pre-order berikutnya — katalog selalu bertambah.</p>'],

        ['code' => 'settlement_reminder', 'subject' => 'Pengingat Pelunasan {{no_order}}', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pesanan <strong>{{no_order}}</strong> menunggu pelunasan sebesar <strong>{{total}}</strong>.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Lakukan pelunasan <strong>sebelum batas waktu yang tertera di halaman pesanan</strong>. Pesanan yang melewati tenggat berisiko hangus — koin dan voucher yang terpakai tidak dapat dikembalikan.</p><p style="margin:0;font-size:14px;line-height:1.7;">Sudah bayar? Unggah bukti pelunasan dari tombol di bawah agar admin segera memverifikasi.</p>'],

        ['code' => 'order_hangus', 'subject' => 'Pesanan {{no_order}} Hangus', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pesanan <strong>{{no_order}}</strong> resmi hangus karena tidak dilunasi dan diverifikasi sampai batas waktu.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Item pre-order dilepas kembali ke katalog, dan koin/voucher yang terpakai pada pesanan ini tidak dapat dikembalikan sesuai ketentuan yang berlaku.</p><p style="margin:0;font-size:14px;line-height:1.7;">Bila kamu merasa sudah melakukan pembayaran, <strong>hubungi CS kami segera</strong> beserta bukti transfer — kami bantu periksa.</p>'],

        // ---- Keranjang & gift ---------------------------------------------------
        ['code' => 'cart_reminder', 'subject' => 'Keranjang Belanjamu Masih Menunggu', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, ada item yang masih menunggu di keranjangmu.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Perlu diingat: <strong>kuota pre-order terbatas per kloter</strong> — barang bisa habis sebelum kamu selesai memutuskan.</p><p style="margin:0;font-size:14px;line-height:1.7;">Lanjutkan ke keranjang lewat tombol di bawah dan selesaikan pesananmu.</p>'],

        ['code' => 'user_gift_notification', 'subject' => 'Hadiah dari Mercatoria', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, admin {{nama_toko}} mengirimkan pesanan khusus untukmu.</p><p style="margin:0;font-size:14px;line-height:1.7;">Detail isi dan status pengirimannya ada di tombol di bawah — cek sesekali, ya.</p>'],

        // ---- Koin, voucher, reward ----------------------------------------------
        ['code' => 'coin_earned', 'subject' => 'Koin Bertambah', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, koin kamu baru saja bertambah.</p><p style="margin:0;font-size:14px;line-height:1.7;">Koin otomatis dipakai sebagai potongan harga saat checkout. Cek saldo dan masa berlakunya dari menu Koin di dashboard.</p>'],

        ['code' => 'coin_expiring', 'subject' => 'Koin Akan Kedaluwarsa', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, sebagian koinmu akan <strong>hangus karena mencapai batas kedaluwarsa</strong>.</p><p style="margin:0;font-size:14px;line-height:1.7;">Gunakan koinnya di checkout sebelum tanggal tersebut — koin yang sudah hangus tidak bisa dikembalikan. Rincian jumlah dan tanggalnya ada di menu Koin.</p>'],

        ['code' => 'voucher_received', 'subject' => 'Voucher Diterima', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, kamu menerima <strong>voucher baru</strong> dari {{nama_toko}}.</p><p style="margin:0;font-size:14px;line-height:1.7;">Cek daftar voucher di dashboard dan gunakan saat checkout — potongannya otomatis dihitung di ringkasan bayar.</p>'],

        ['code' => 'voucher_expiring', 'subject' => 'Voucher Akan Kedaluwarsa', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, voucher kamu akan kedaluwarsa pada <strong>{{tanggal}}</strong>.</p><p style="margin:0;font-size:14px;line-height:1.7;">Pastikan sudah terpakai sebelum tanggal itu — masa berlaku voucher tidak dapat diperpanjang.</p>'],

        ['code' => 'birthday_reward', 'subject' => 'Selamat Ulang Tahun dari Mercatoria', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Selamat ulang tahun, {{nama_user}}!</p><p style="margin:0 0 16px;font-size:14px;line-height:1.7;">Sebagai tanda terima kasih, {{nama_toko}} mengirimkan hadiah ulang tahun ke akunmu — cek koin/voucher di dashboard. Hadiah berlaku terbatas, jangan sampai hangus.</p><p style="margin:0;font-size:13px;line-height:1.6;color:#757575;">Dikirim otomatis setiap ulang tahun tercatat di akunmu.</p>'],

        ['code' => 'referral_reward', 'subject' => 'Bonus Referral', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, bonus referral dari {{nama_toko}} sudah masuk ke akunmu.</p><p style="margin:0;font-size:14px;line-height:1.7;">Teman yang kamu undang mulai aktif — koin bonusnya langsung mengalir ke muatanmu. Bagikan kode undanganmu terus, tanpa batas.</p>'],

        ['code' => 'referee_reward', 'subject' => 'Bonus Undangan', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, terima kasih sudah bergabung melalui undangan temanmu!</p><p style="margin:0;font-size:14px;line-height:1.7;">Bonus koin awal sudah masuk ke akunmu — otomatis jadi potongan di checkout pertamamu.</p>'],

        // ---- Status akun & CS ---------------------------------------------------
        ['code' => 'state_warning_h7', 'subject' => 'Peringatan Status Akun', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, status akunmu akan turun dalam <strong>7 hari</strong> karena belum ada pesanan baru.</p><p style="margin:0;font-size:14px;line-height:1.7;">Cukup satu pesanan — pre-order termasuk — untuk mempertahankan tingkat akunmu beserta benefitnya. Cek katalog untuk yang baru.</p>'],

        ['code' => 'state_changed', 'subject' => 'Status Akun Berubah', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, tingkat akunmu kini <strong>{{state}}</strong>.</p><p style="margin:0;font-size:14px;line-height:1.7;">Tingkat akun menentukan benefit yang kamu terima dan berlaku otomatis di seluruh katalog. Pesanan berikutnya akan mengembalikan akunmu ke jenjang yang lebih tinggi.</p>'],

        ['code' => 'cs_reply', 'subject' => 'Balasan dari CS Mercatoria', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, tim CS {{nama_toko}} sudah membalas pesanmu.</p><p style="margin:0;font-size:14px;line-height:1.7;">Buka dashboard untuk membaca balasan lengkap dan melanjutkan percakapan bila masih ada yang perlu ditanyakan.</p>'],

        ['code' => 'cs_followup', 'subject' => 'Tindak Lanjut Pesanan {{no_order}}', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, kami ingin memastikan pesanan <strong>{{no_order}}</strong> berjalan lancar.</p><p style="margin:0;font-size:14px;line-height:1.7;">Ada kendala, pertanyaan, atau permintaan khusus? Balas email ini atau chat CS kami — kami bantu sampai barang sampai di tanganmu.</p>'],

        // ---- Admin ----------------------------------------------------------------
        ['code' => 'admin_payment_notification', 'subject' => 'Notifikasi Admin — Bukti Bayar Masuk', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Bukti bayar untuk pesanan <strong>{{no_order}}</strong> dari {{nama_user}} ({{email}}) sebesar <strong>{{total}}</strong> menunggu verifikasi.</p><p style="margin:0;font-size:13px;line-height:1.6;color:#757575;">Verifikasi dari tombol di bawah. Email internal admin — jangan diteruskan ke pelanggan.</p>'],
    ];

    public function run(): void
    {
        foreach (self::TEMPLATES as $template) {
            EmailTemplate::updateOrCreate(
                ['code' => $template['code']],
                ['subject' => $template['subject'], 'body' => $template['body'], 'is_active' => true]
            );
        }
    }
}
