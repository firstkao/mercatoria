<?php

namespace Database\Seeders;

use App\Models\EmailTemplate;
use Illuminate\Database\Seeder;

class EmailTemplateSeeder extends Seeder
{
    /**
     * 27 template email standar (PRD 24.2) — body memakai variabel standar 24.4.
     */
    public const TEMPLATES = [
        // Body boleh HTML (dirender mentah ke layout branded). Isi dalam bergaya
        // "email keamanan" ala GitHub: sapaan personal, kotak berbingkai, kode besar
        // di tengah, peringatan tegas — email-safe (tabel + inline style).
        ['code' => 'verify_email', 'subject' => 'Verifikasi Email Mercatoria', 'body' => '<p style="margin:0 0 18px;font-size:15px;line-height:1.6;">Halo {{nama_user}},<br>verifikasi email <strong>{{email}}</strong> untuk mengaktifkan akun {{nama_toko}} kamu.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E1E4E8;border-radius:6px;padding:24px;background-color:#FFFFFF;"><p style="margin:0 0 12px;font-size:14px;line-height:1.6;">Gunakan tombol di bawah email ini untuk memverifikasi emailmu.</p><p style="margin:0;font-size:13px;line-height:1.6;color:#757575;">Tautan berlaku 60 menit dan hanya dapat digunakan sekali. Jika tombol tidak berfungsi, salin tautan ini ke browser:<br>{{link}}</p></td></tr></table><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Kamu menerima email ini karena seseorang mendaftarkan email ini di {{nama_toko}}. Jika bukan kamu, abaikan email ini.</p>'],
        ['code' => 'reset_password', 'subject' => 'Reset Password Mercatoria', 'body' => 'Halo {{nama_user}}, atur ulang kata sandi melalui {{link}}.'],
        ['code' => 'admin_otp', 'subject' => 'Kode OTP Admin Mercatoria', 'body' => '<p style="margin:0 0 18px;font-size:15px;line-height:1.6;text-align:center;">Halo {{nama_user}},<br>mohon verifikasi identitasmu terlebih dahulu.</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border:1px solid #E1E4E8;border-radius:6px;padding:24px;background:#FFFFFF;"><p style="margin:0 0 16px;font-size:14px;line-height:1.6;">Berikut kode OTP admin {{nama_toko}} kamu:</p><p style="margin:0 0 18px;text-align:center;"><span style="font-size:32px;font-weight:700;letter-spacing:10px;color:#26222F;">{{link}}</span></p><p style="margin:0 0 8px;font-size:14px;line-height:1.6;">Kode ini berlaku selama <strong>5 menit</strong> dan hanya dapat digunakan sekali.</p><p style="margin:0 0 16px;font-size:14px;line-height:1.6;"><strong>Mohon jangan bagikan kode ini kepada siapa pun</strong> — kami tidak akan pernah memintanya melalui telepon atau email.</p><p style="margin:0;font-size:14px;line-height:1.6;">Terima kasih,<br>Tim {{nama_toko}}</p></td></tr></table><p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#757575;">Kamu menerima email ini karena kode OTP diminta untuk akun admin {{nama_toko}}. Jika bukan kamu yang meminta, abaikan email ini.</p>'],
        ['code' => 'spammer_blocked', 'subject' => 'Akun Diblokir Mercatoria', 'body' => 'Akun {{email}} diblokir dari {{nama_toko}}.'],
        ['code' => 'crush_deleted', 'subject' => 'Akun Crush Dihapus Mercatoria', 'body' => 'Halo {{nama_user}}, akun lama kamu dihapus otomatis. Daftar ulang jika ingin kembali.'],
        ['code' => 'welcome', 'subject' => 'Selamat Datang di Mercatoria', 'body' => 'Halo {{nama_user}}, selamat bergabung di {{nama_toko}}!'],
        ['code' => 'order_created', 'subject' => 'Pesanan {{no_order}} Dibuat', 'body' => 'Halo {{nama_user}}, pesanan {{no_order}} senilai {{total}} berhasil dibuat.'],
        ['code' => 'payment_verified', 'subject' => 'Pembayaran {{no_order}} Terverifikasi', 'body' => 'Halo {{nama_user}}, pembayaran {{no_order}} telah diverifikasi.'],
        ['code' => 'payment_rejected', 'subject' => 'Pembayaran {{no_order}} Ditolak', 'body' => 'Halo {{nama_user}}, bukti pembayaran {{no_order}} ditolak. Silakan unggah ulang. Lihat: {{link}}'],
        ['code' => 'order_status_changed', 'subject' => 'Status Pesanan {{no_order}} Berubah', 'body' => 'Halo {{nama_user}}, status pesanan {{no_order}} kini {{status}}. Lihat: {{link}}'],
        ['code' => 'order_completed', 'subject' => 'Pesanan {{no_order}} Selesai', 'body' => 'Halo {{nama_user}}, pesanan {{no_order}} sudah selesai. Terima kasih!'],
        ['code' => 'settlement_reminder', 'subject' => 'Pengingat Pelunasan {{no_order}}', 'body' => 'Halo {{nama_user}}, segera lakukan pelunasan pesanan {{no_order}} sebelum batas waktu.'],
        ['code' => 'order_hangus', 'subject' => 'Pesanan {{no_order}} Hangus', 'body' => 'Halo {{nama_user}}, pesanan {{no_order}} melewati batas 7 hari dan hangus.'],
        ['code' => 'cart_reminder', 'subject' => 'Keranjang Belanjamu Masih Menunggu', 'body' => 'Halo {{nama_user}}, ada item menunggu di keranjangmu. {{link}}'],
        ['code' => 'coin_earned', 'subject' => 'Koin Bertambah', 'body' => 'Halo {{nama_user}}, koin kamu bertambah. Cek saldo di {{link}}.'],
        ['code' => 'coin_expiring', 'subject' => 'Koin Akan Kedaluwarsa', 'body' => 'Halo {{nama_user}}, koin kamu akan kedaluwarsa. Gunakan sebelum hangus!'],
        ['code' => 'voucher_received', 'subject' => 'Voucher Diterima', 'body' => 'Halo {{nama_user}}, kamu menerima voucher baru dari {{nama_toko}}.'],
        ['code' => 'voucher_expiring', 'subject' => 'Voucher Akan Kedaluwarsa', 'body' => 'Halo {{nama_user}}, voucher kamu akan kedaluwarsa pada {{tanggal}}.'],
        ['code' => 'birthday_reward', 'subject' => 'Selamat Ulang Tahun dari Mercatoria', 'body' => 'Selamat ulang tahun, {{nama_user}}! Nikmati hadiah dari {{nama_toko}}.'],
        ['code' => 'referral_reward', 'subject' => 'Bonus Referral', 'body' => 'Halo {{nama_user}}, kamu mendapat bonus referral dari {{nama_toko}}.'],
        ['code' => 'referee_reward', 'subject' => 'Bonus Undangan', 'body' => 'Halo {{nama_user}}, terima kasih sudah bergabung via undangan!'],
        ['code' => 'state_warning_h7', 'subject' => 'Peringatan Status Akun', 'body' => 'Halo {{nama_user}}, status akunmu akan berubah dalam 7 hari. Segera buat pesanan baru, ya!'],
        ['code' => 'state_changed', 'subject' => 'Status Akun Berubah', 'body' => 'Halo {{nama_user}}, status akunmu kini {{state}}.'],
        ['code' => 'cs_reply', 'subject' => 'Balasan dari CS Mercatoria', 'body' => 'Halo {{nama_user}}, berikut balasan CS {{nama_toko}}.'],
        ['code' => 'cs_followup', 'subject' => 'Tindak Lanjut Pesanan {{no_order}}', 'body' => 'Halo {{nama_user}}, kami ingin menindaklanjuti pesanan {{no_order}}.'],
        ['code' => 'admin_payment_notification', 'subject' => 'Notifikasi Admin — Bukti Bayar Masuk', 'body' => 'Bukti bayar {{no_order}} dari {{nama_user}} ({{email}}) senilai {{total}} masuk. {{link}}'],
        ['code' => 'user_gift_notification', 'subject' => 'Hadiah dari Mercatoria', 'body' => 'Halo {{nama_user}}, admin {{nama_toko}} mengirim hadiah untukmu. {{link}}'],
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
