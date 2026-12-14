<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Evaluasi tier (PRD 37.3) — sebelum urusan harian lain.
Schedule::command('user:update-state')->dailyAt('02:00')->timezone('Asia/Jakarta');
Schedule::command('customer:update-tier')->dailyAt('02:30')->timezone('Asia/Jakarta');

// Jadwal cron (PRD 37.3–39.10, WIB) — timezone Asia/Jakarta.
Schedule::command('log:purge')->dailyAt('03:00')->timezone('Asia/Jakarta');
Schedule::command('notification:purge')->dailyAt('03:30')->timezone('Asia/Jakarta');
Schedule::command('user:purge-crush')->dailyAt('04:00')->timezone('Asia/Jakarta');
// PRD 52.4 v4.21: purge PERMANEN reseller (pending + aktif) tanpa order sama sekali
// dalam reseller_purge_days (default 14 — keputusan pemilik 8 Des 2026) hari sejak
// daftar — jam lifecycle = reseller_acc_at. Setiap purge dihitung; 3x = spammer permanen.
Schedule::command('reseller:purge-inactive')->dailyAt('04:30')->timezone('Asia/Jakarta');
Schedule::command('spammer:recheck-grace')->dailyAt('05:30')->timezone('Asia/Jakarta');
Schedule::command('spammer:purge-ips')->dailyAt('05:45')->timezone('Asia/Jakarta');
Schedule::command('payments:purge-proofs')->dailyAt('03:45')->timezone('Asia/Jakarta');
Schedule::command('storage:cleanup-orphans')->weeklyOn(0, '03:00')->timezone('Asia/Jakarta');
Schedule::command('sitemap:generate')->dailyAt('06:00')->timezone('Asia/Jakarta');
Schedule::command('user:birthday-bonus')->dailyAt('07:00')->timezone('Asia/Jakarta');
// PRD 50.1 (AMANDEMEN v4.19): kado ulang tahun Mercatoria — 14 Oktober tiap tahun.
Schedule::command('reward:anniversary')->yearlyOn(10, 14, '07:10')->timezone('Asia/Jakarta');
Schedule::command('coin:expire')->dailyAt('08:10')->timezone('Asia/Jakarta');
// Audit run-2: voucher ACTIVE yang lewat expires_at ditandai EXPIRED —
// sebelumnya tidak ada jalur penandanya (checkout aman via isUsable(), tapi
// statistik admin & daftar user jadi tidak jujur).
Schedule::command('vouchers:expire')->dailyAt('08:15')->timezone('Asia/Jakarta');
Schedule::command('coin:expiry-notify')->dailyAt('08:00')->timezone('Asia/Jakarta');
Schedule::command('merch:auto-categories')->dailyAt('02:15')->timezone('Asia/Jakarta');
Schedule::command('splitbox:check-batches')->dailyAt('08:30')->timezone('Asia/Jakarta');
Schedule::command('preorder:expire')->dailyAt('08:40')->timezone('Asia/Jakarta');

// Timeout order (PRD 37.3/39.10) — wajib jalan agar status & forfeit koin/voucher aktif.
Schedule::command('orders:expire-unpaid')->everyFifteenMinutes()->timezone('Asia/Jakarta');
Schedule::command('orders:expire-penalties')->everyFifteenMinutes()->timezone('Asia/Jakarta');
Schedule::command('orders:hangus-expired')->everyFifteenMinutes()->timezone('Asia/Jakarta');

// Cart reminder (PRD 16.3/37.3) — Bell + Email info@ tiap 30 menit selama item masih di cart.
Schedule::command('cart:send-reminder')->everyThirtyMinutes()->timezone('Asia/Jakarta');

// CRM win-back (umpan pemilik 14 Des): pelanggan pasif diemail biar mampir lagi.
// Batas & anti-spam via settings winback_days / winback_repeat_days.
Schedule::command('crm:winback')->dailyAt('09:20')->timezone('Asia/Jakarta');

// CRM update katalog mingguan (umpan pemilik 14 Des): produk baru per game → email grid ke semua customer.
Schedule::command('crm:game-updates')->weeklyOn(1, '09:40')->timezone('Asia/Jakarta');
