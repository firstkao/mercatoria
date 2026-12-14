<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

/**
 * PRD 24: template email bawaan (override-able lewat /office).
 *
 * Aturan isi (umpan pemilik 11-12 Des — audit kandungan $impeccable): layout
 * branded hidup di repo (resources/views/mail/branded.blade.php), body di sini
 * = KANDUNGAN. Kode etika body: (1) MACING — satu-dua kalimat saja; tabel
 * produk/rincian & tombol CTA sudah dibawa layout, jangan digantikan kalimat;
 * (2) formal & tenang, tanpa gaya mengobrol; (3) TANPA detail internal
 * (alur gudang, antrean admin, nama status proses) — pelanggan cukup tahu
 * apa yang terjadi dan langkah berikutnya. Variabel HANYA boleh dipakai bila
 * pengirimnya benar-benar mengirimkannya (lihat pemetaan di
 * EmailTemplateController) — placeholder tanpa nilai tampil mentah {{...}}.
 */
class EmailTemplateSeeder extends Seeder
{
    public const TEMPLATES = [
        // ---- Verifikasi & akun -------------------------------------------------
        ['code' => 'verify_email', 'subject' => 'Verifikasi Email Mercatoria', 'body' => '<p style="margin:0 0 18px;font-size:15px;line-height:1.6;">Halo {{nama_user}},<br>verifikasi email <strong>{{email}}</strong> untuk mengaktifkan akun {{nama_toko}} kamu.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E1E4E8;border-radius:6px;padding:24px;background-color:#FFFFFF;"><p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Gunakan tombol di bawah email ini untuk memverifikasi emailmu.</p><p style="margin:0;font-size:13px;line-height:1.6;color:#757575;">Tautan berlaku 60 menit dan hanya dapat digunakan sekali. Jika tombol tidak berfungsi, salin tautan ini ke browser:<br>{{link}}</p></td></tr></table><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Kamu menerima email ini karena seseorang mendaftarkan email ini di {{nama_toko}}. Jika bukan kamu, abaikan email ini.</p>'],

        ['code' => 'reset_password', 'subject' => 'Reset Password Mercatoria', 'body' => 'Halo {{nama_user}}, klik tombol di bawah ini untuk mengatur ulang kata sandi Anda. Tautan berlaku 60 menit dan hanya dapat dipakai sekali.'],

        ['code' => 'admin_otp', 'subject' => 'Kode OTP Admin Mercatoria', 'body' => '<p style="margin:0 0 20px;font-size:15px;line-height:1.6;">Halo Admin, gunakan kode berikut untuk verifikasi login ke panel {{nama_toko}}.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E1E4E8;border-radius:8px;padding:28px 24px;background:#FFFFFF;text-align:center;"><p style="margin:0 0 14px;font-family:\'IBM Plex Mono\',Consolas,\'Courier New\',monospace;font-size:11px;font-weight:600;letter-spacing:3px;color:#757575;text-transform:uppercase;">Kode Verifikasi</p><p style="margin:0 0 18px;"><span style="display:inline-block;padding:14px 20px;border:1px solid #E1E4E8;border-radius:8px;background:#F7F7F7;font-family:\'IBM Plex Mono\',Consolas,\'Courier New\',monospace;font-size:36px;font-weight:700;line-height:1;letter-spacing:12px;text-indent:12px;color:#26222F;">{{link}}</span></p><p style="margin:0 0 10px;font-size:14px;line-height:1.6;">Kode ini berlaku selama <strong>5 menit</strong> dan hanya dapat digunakan sekali.</p><p style="margin:0;font-size:14px;line-height:1.6;color:#9E2B25;"><strong>Mohon jangan bagikan kode ini kepada siapa pun</strong> — kami tidak akan pernah memintanya melalui telepon atau email.</p></td></tr></table><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Kamu menerima email ini karena kode OTP diminta untuk akun admin {{nama_toko}}. Jika bukan kamu yang meminta, abaikan email ini.</p>'],

        ['code' => 'welcome', 'subject' => 'Selamat Datang di Mercatoria', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, selamat datang di <strong>{{nama_toko}}</strong>! Lengkapi data pengiriman di dashboard sebelum checkout pertama — cukup sekali untuk semua pesanan berikutnya.</p>'],

        ['code' => 'crush_deleted', 'subject' => 'Akun Crush Dihapus Mercatoria', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, akun lama kamu telah dihapus karena tidak pernah aktif, sesuai kebijakan pembersihan data. Masih ingin berbelanja? Daftar ulang kapan saja.</p>'],

        ['code' => 'spammer_blocked', 'subject' => 'Akun Diblokir Mercatoria', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Akun <strong>{{email}}</strong> diblokir otomatis karena aktivitas mencurigakan. Tinjau di menu Spammer panel admin. Email internal — jangan diteruskan.</p>'],

        // ---- Pesanan & pembayaran ---------------------------------------------
        ['code' => 'order_created', 'subject' => 'Pesanan {{no_order}} Dibuat', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pesanan <strong>{{no_order}}</strong> senilai <strong>{{total}}</strong> berhasil dibuat — selesaikan pembayaran, lalu unggah bukti transfer dari halaman detail pesanan.</p>'],

        ['code' => 'payment_verified', 'subject' => 'Pembayaran {{no_order}} Terverifikasi', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pembayaran pesanan <strong>{{no_order}}</strong> sebesar <strong>{{total}}</strong> telah kami terima — pesananmu kini diproses. Kabar pergerakan berikutnya kami kirimkan ke email ini.</p>'],

        ['code' => 'payment_rejected', 'subject' => 'Pembayaran {{no_order}} Ditolak', 'body' => '<p style="margin:0 0 16px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, bukti pembayaran pesanan <strong>{{no_order}}</strong> sebesar <strong>{{total}}</strong> ditolak dengan alasan: <strong>{{alasan}}</strong>.</p><p style="margin:0;font-size:15px;line-height:1.6;">Unggah ulang bukti yang jelas dan sesuai melalui tombol di bawah — pesananmu tetap aman selama masa verifikasi.</p>'],

        ['code' => 'order_status_changed', 'subject' => 'Status Pesanan {{no_order}} Berubah', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, ada pembaruan status untuk pesanan <strong>{{no_order}}</strong>. Rinciannya ada di ringkasan di bawah.</p>'],

        ['code' => 'order_completed', 'subject' => 'Pesanan {{no_order}} Selesai', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pesanan <strong>{{no_order}}</strong> telah selesai dan barang diterima dalam kondisi utuh. Terima kasih sudah berbelanja di {{nama_toko}}.</p>'],

        ['code' => 'order_hangus', 'subject' => 'Pesanan {{no_order}} Hangus', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pesanan <strong>{{no_order}}</strong> hangus karena tidak dilunasi sampai batas waktu. Barang masih bisa kamu order langsung (CO) di marketplace sesuai pilihan awalmu.</p>'],

        // ---- Keranjang & gift ---------------------------------------------------
        ['code' => 'cart_reminder', 'subject' => 'Keranjang Belanjamu Masih Menunggu', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, item di keranjangmu masih menunggu. Kuota pre-order terbatas per kloter — selesaikan pesananmu sebelum kehabisan.</p>'],

        // ---- CRM win-back (umpan pemilik 14 Des: pelanggan pasif diemail biar muncul lagi) ----
        ['code' => 'winback', 'subject' => 'Masih Ada yang Menunggumu di Mercatoria', 'body' => '<p style="margin:0 0 12px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, sudah lama sejak pesanan terakhirmu di {{nama_toko}}.</p><p style="margin:0;font-size:15px;line-height:1.6;">Koleksi baru terus datang tiap kloter — mampir lagi, mungkin ada yang cocok dengan kamu.</p>'],

        // ---- CRM update katalog mingguan (umpan pemilik 14 Des: per game, grid produk) ----
        ['code' => 'game_update', 'subject' => 'Update Koleksi {{nama_game}} di Mercatoria', 'body' => '<p style="margin:0 0 12px;font-size:15px;line-height:1.6;">Halo {{nama_user}}, {{nama_game}} punya koleksi baru minggu ini:</p>{{produk_grid}}<p style="margin:12px 0 0;font-size:13px;line-height:1.6;color:#757575;">Lihat semua di tombol di bawah — stok pre-order terbatas per kloter.</p>'],

        ['code' => 'user_gift_notification', 'subject' => 'Hadiah dari Mercatoria', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, {{nama_toko}} mengirimkan hadiah untukmu. Buka detailnya melalui tombol di bawah.</p>'],

        // ---- Koin, voucher, reward ----------------------------------------------
        ['code' => 'coin_earned', 'subject' => 'Koin Bertambah', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, koinmu bertambah dan otomatis menjadi potongan harga di checkout. Saldo dan masa berlaku tercatat di menu Koin.</p>'],

        ['code' => 'coin_expiring', 'subject' => 'Koin Akan Kedaluwarsa', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, koin sebanyak <strong>{{jumlah}}</strong> akan hangus karena mencapai batas kedaluwarsa. Gunakan di checkout sebelum tanggal tersebut.</p>'],

        ['code' => 'voucher_received', 'subject' => 'Voucher Diterima', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, kamu menerima voucher baru dari {{nama_toko}}. Potongannya otomatis dihitung saat checkout.</p>'],

        ['code' => 'voucher_expiring', 'subject' => 'Voucher Akan Kedaluwarsa', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, voucher <strong>{{kode}}</strong> kamu kedaluwarsa pada <strong>{{tanggal}}</strong>. Gunakan sebelum tanggal tersebut — masa berlaku tidak dapat diperpanjang.</p>'],

        ['code' => 'birthday_reward', 'subject' => 'Selamat Ulang Tahun dari Mercatoria', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Selamat ulang tahun, {{nama_user}}! Hadiah spesial dari {{nama_toko}} sudah masuk ke akunmu — cek menu koin/voucher, berlaku terbatas.</p>'],

        ['code' => 'referral_reward', 'subject' => 'Bonus Referral', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, bonus referral sudah masuk ke akunmu. Bagikan kode undanganmu terus — bonusnya tanpa batas.</p>'],

        ['code' => 'referee_reward', 'subject' => 'Bonus Undangan', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, terima kasih telah bergabung melalui undangan teman. Bonus koin awal sudah masuk ke akunmu dan otomatis menjadi potongan di checkout pertama.</p>'],

        // ---- Status akun & CS ---------------------------------------------------
        ['code' => 'state_warning_h7', 'subject' => 'Peringatan Status Akun', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, status akunmu akan turun dalam 7 hari karena belum ada pesanan baru. Satu pesanan cukup untuk mempertahankannya.</p>'],

        ['code' => 'state_changed', 'subject' => 'Status Akun Berubah', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, tingkat akunmu kini <strong>{{state}}</strong> dan berlaku otomatis di seluruh katalog.</p>'],

        ['code' => 'cs_followup', 'subject' => 'Pesanan {{no_order}} Selesai — Ada yang Bisa Kami Bantu?', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Halo {{nama_user}}, pesanan <strong>{{no_order}}</strong> telah selesai — kami berharap barangnya sesuai harapan Anda. Apabila terdapat kendala, silakan hubungi tim kami melalui tombol di bawah; jika tidak, tag {{nama_toko}} di media sosial sebagai apresiasi Anda dan voucher spesial menanti.</p>'],

        // ---- Admin ----------------------------------------------------------------
        ['code' => 'admin_payment_notification', 'subject' => 'Notifikasi Admin — Bukti Bayar Masuk', 'body' => '<p style="margin:0;font-size:15px;line-height:1.6;">Bukti bayar pesanan <strong>{{no_order}}</strong> dari {{nama_user}} ({{email}}) sebesar <strong>{{total}}</strong> menunggu verifikasi. Verifikasi lewat tombol di bawah. Email internal — jangan diteruskan.</p>'],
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
