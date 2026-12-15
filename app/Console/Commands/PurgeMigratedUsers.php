<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\table;
use function Laravel\Prompts\warning;

/**
 * Bersihkan akun arsip hasil `users:import` (is_migrated) — untuk kasus pemilik
 * mengimpor CSV percobaan lalu menimpanya dengan import ulang yang bersih.
 *
 * Kenapa tidak sekadar `DELETE FROM users` (dicek dari skema): `users` adalah
 * induk hampir semua tabel dengan cascadeOnDelete — order, payments, refunds,
 * carts, coins, user_vouchers, checkins, notifications, dll. Menghapus satu user
 * ikut MENGHAPUS riwayatnya tanpa bisa dibatalkan. Karena itu:
 *
 *  - default hanya menghapus akun arsip yang TIDAK punya pesanan;
 *  - `--force` ikut menghapus akun arsip yang punya pesanan (tetap dikonfirmasi);
 *  - `--dry-run` melihat dampaknya lebih dulu.
 *
 * Staf (role admin/super_admin) tidak pernah disentuh walau is_migrated = 1,
 * dan baris keranjang_varian (penghuni Split Box) tidak ikut terhapus cascade —
 * jadi yang masih menempati slot diberi baris users pengganti (id lama, email
 * tidak login) supaya slot tidak kosong begitu saja.
 */
class PurgeMigratedUsers extends Command
{
    protected $signature = 'users:purge-migrated
        {--force : Ikut hapus akun arsip yang sudah punya pesanan}
        {--dry-run : Tampilkan statistik saja, tidak menulis}';

    protected $description = 'Hapus akun arsip hasil users:import (is_migrated) — untuk data CSV percobaan; penghuni Split Box dilindungi';

    public function handle(): int
    {
        $semua = User::query()
            ->where('is_migrated', true)
            ->whereNotIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
            ->get(['id', 'email', 'name']);

        if ($semua->isEmpty()) {
            info('Tidak ada akun arsip (is_migrated = 1). Tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        $punyaPesanan = $semua->filter(fn (User $u): bool => $u->orders()->exists());

        $dihapus = $this->option('force')
            ? $semua
            : $semua->reject(fn (User $u): bool => $punyaPesanan->contains('id', $u->id))->values();

        $dilewati = $semua->count() - $dihapus->count();
        $penghuni = DB::table('keranjang_varian')->whereIn('user_id', $dihapus->pluck('id')->all())->count();

        table(['Info', 'Jumlah'], [
            ['Akun arsip (is_migrated)', (string) $semua->count()],
            ['…di antaranya punya pesanan', (string) $punyaPesanan->count()],
            ['Akan dihapus', (string) $dihapus->count()],
            ['Dilewati (punya pesanan)', (string) $dilewati],
            ['Penghuni Split Box yang dilindungi', (string) $penghuni],
        ]);

        if ($punyaPesanan->isNotEmpty()) {
            table(
                ['Email akun arsip yang punya pesanan', 'Jumlah pesanan'],
                $punyaPesanan->values()->map(
                    fn (User $u): array => [$u->email, (string) $u->orders()->count()]
                )->all()
            );
        }

        if ($dihapus->isEmpty()) {
            info('Tidak ada yang perlu dihapus.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            info('DRY-RUN — tidak ada yang ditulis.');

            return self::SUCCESS;
        }

        $contoh = $dihapus->pluck('email')->take(15)->implode(', ')
            .($dihapus->count() > 15 ? ', …' : '');

        warning(
            'Menghapus user ikut menghapus turunannya (cascadeOnDelete): pesanan, pembayaran, '
            .'refund, keranjang, koin, voucher, dan notifikasi milik akun itu. Produk & varian manual TIDAK tersentuh.'
        );

        if (! confirm("Hapus {$dihapus->count()} akun arsip? Contoh: {$contoh}", default: false)) {
            warning('Dibatalkan — tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        $dilindungi = 0;

        DB::transaction(function () use ($dihapus, &$dilindungi): void {
            foreach ($dihapus->chunk(200) as $chunk) {
                foreach ($chunk as $user) {
                    if ($this->lindungiPenghuni($user)) {
                        $dilindungi++;
                    }
                }

                User::query()->whereIn('id', $chunk->pluck('id')->all())->get()->each->delete();
            }
        });

        info("Selesai — {$dihapus->count()} akun arsip dihapus"
            .($dilewati > 0 ? ", {$dilewati} dilewati (punya pesanan)" : '')
            .($dilindungi > 0 ? ", {$dilindungi} penghuni Split Box dialihkan ke baris pengganti" : '')
            .'.');

        return self::SUCCESS;
    }

    /**
     * Varian manual di Split Box menyimpan user_id tanpa FK — cascade tidak
     * menjangkaunya. Baris users pengganti ber-id sama (email tidak bisa login)
     * membuat penghuni tetap tampil dengan nama lama di snapshot alokasinya.
     *
     * @return bool true kalau baris pengganti dibuat
     */
    private function lindungiPenghuni(User $user): bool
    {
        $booking = DB::table('keranjang_varian')->where('user_id', $user->id)->first();
        if ($booking === null) {
            return false;
        }

        $conn = DB::connection();
        $driver = $conn->getDriverName();

        if (DB::table('users')->where('id', $user->id)->exists()) {
            return false;
        }

        // Id yang dipakai ulang menimpa baris lama di sqlite_sequence; naikkan
        // penanda urut ke MAX(id) supaya penambahan user berikutnya tidak
        // mengambil id yang sudah dipakai.
        if ($driver === 'sqlite') {
            $max = (int) DB::table('users')->max('id');
            $conn->statement('UPDATE sqlite_sequence SET seq = MAX(seq, ?) WHERE name = ?', [$max, 'users']);
        }

        // Eloquent dipakai supaya hook User::creating (referral_code unik)
        // tetap berjalan.
        /** @var User $pengganti */
        $pengganti = (new User)->forceFill([
            'id' => $user->id,
            'name' => 'Penghuni (akun arsip: '.mb_strimwidth((string) $user->name, 0, 40, '…').')',
            'email' => 'penghuni+'.$user->id.'-'.$booking->id.'@contoh.invalid',
            'email_verified_at' => now(),
            'password' => bin2hex(random_bytes(16)).':!',
            'provinsi' => (string) ($user->provinsi ?: 'n/a'),
            'kota' => (string) ($user->kota ?: 'n/a'),
            'kode_pos' => (string) ($user->kode_pos ?: '00000'),
            'role' => User::ROLE_CUSTOMER,
        ]);
        $pengganti->exists = false;
        $pengganti->save();

        return true;
    }
}
