<?php

namespace App\Console\Commands;

use App\Services\UsersImportService;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;

class UsersImport extends Command
{
    /**
     * Import arsip CUSTOMER dari export WooCommerce (doc/customers.csv) —
     * pasangan dari merch:import (produk) dan wc-orders:import (pesanan, RnD).
     *
     * Logika impor kini tinggal di UsersImportService — dipakai bersama tombol
     * "Impor CSV" di halaman Pelanggan, jadi perilaku CLI & UI selalu sama.
     *
     * @var string
     */
    protected $signature = 'users:import
        {file? : Path CSV (default doc/customers.csv, export WooCommerce Customers)}
        {--dry-run : Statistik saja, tidak menulis}';

    protected $description = 'Import arsip customer dari CSV WooCommerce — idempoten, tanpa verifikasi ulang, password via Lupa Password';

    public function handle(UsersImportService $service): int
    {
        $path = (string) ($this->argument('file') ?: 'doc/customers.csv');
        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }

        $rows = $service->readCsv($path);
        if ($rows === []) {
            $this->error("CSV kosong / header tidak dikenal: {$path}");

            return self::FAILURE;
        }

        $result = $service->importRows($rows, (bool) $this->option('dry-run'));

        info($result['pesan']);
        $this->comment('Dengan telepon: '.$result['stats']['dengan_telepon'].'.');

        if (! $this->option('dry-run')) {
            $this->comment('User arsip login pertama: pakai "Lupa Password" dengan email terdaftar (PRD 48.4).');
        }

        return self::SUCCESS;
    }
}
