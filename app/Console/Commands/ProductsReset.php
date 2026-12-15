<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\table;
use function Laravel\Prompts\warning;

/**
 * Reset total modul produk: drop tabel produk + varian + atribut lalu jalankan
 * U L A N G migrasi pembuatnya supaya "fresh" tanpa menyentuh data lain.
 *
 * Catatan desain (dicek dari migration & kode):
 *  - products, product_variants, product_attributes, product_attribute_values,
 *    product_variant_attribute_values dibuat oleh DUA file migrasi
 *    (2026_10_28_110850 & 2026_11_09_000000). Untuk membuat ulang tanpa
 *    migration baru, baris kedua file itu dihapus dari tabel `migrations`
 *    (sama dengan efek `migrate:refresh --path`, tapi migrasi PRODUKSI tidak
 *    disentuh) — nanti `php artisan migrate` membangunnya lagi otomatis.
 *  - product_tag: pivot. Setelah drop, min_product_tag_seed menyalin isi
 *    pivot lama ke tag baru bernama sama, jadi kaitan produk baru ke tag
 *    "Terlaris/Hot/…" langsung benar (kalau tidak, cattag kosong melompong).
 *  - split_boxes & turunannya: jembatan produk ↔ checkout Split Box. Order
 *    lama merujuk slot lewat split_box_batch_slots dengan NULL ON DELETE —
 *    drop tabel slot akan MEMUTUS alokasi kloter order lama (jejak
 *    pembagian kloter hilang dari order_items). `--keep-split-box` (default)
 *    mengecualikan seluruh keluarga tabel Split Box; `--with-split-box`
 *    ikut menghapusnya (tetap dikonfirmasi terpisah).
 *  - carts / order_items / order_item_snapshots / product_views TIDAK
 *    di-drop. Di MariaDB, FK ON DELETE CASCADE membuat baris produk yang
 *    dilepas otomatis menghapus isi keranjang & view produk itu, sementara
 *    order_items.product_id/variant_id hanya di-NULL-kan (riwayat pesanan
 *    tetap utuh via snapshot).
 */
class ProductsReset extends Command
{
    protected $signature = 'products:reset
        {--with-split-box : Ikut drop tabel keluarga Split Box (memutus jejak alokasi kloter order lama)}
        {--keep-split-box : (default) Hanya produk/varian/atribut}
        {--dry-run : Tampilkan rencana saja, tidak menulis}';

    protected $description = 'Drop tabel produk & varian (opsional Split Box), lalu siapkan migrasinya untuk dijalankan ulang';

    /** Migrasi yang membuat tabel modul produk (dijalankan ulang otomatis oleh `migrate`). */
    private const MIGRATIONS = [
        '2026_10_28_110850_create_products_table',
        '2026_11_09_000000_create_product_variant_attribute_values_table',
    ];

    public function handle(): int
    {
        $withSplitBox = $this->option('with-split-box');

        $tables = [
            'product_variant_attribute_values',
            'product_attribute_values',
            'product_attributes',
            'product_variants',
            'products',
            'product_tag',
        ];

        if ($withSplitBox) {
            array_push(
                $tables,
                'order_item_split_allocations',
                'split_box_batch_slots',
                'split_box_batches',
                'split_box_slots',
                'split_boxes',
            );
        }

        $ada = array_values(array_filter($tables, fn (string $t) => Schema::hasTable($t)));
        $tidak = array_values(array_diff($tables, $ada));

        $ringkas = collect($ada)->map(function (string $t): array {
            return [$t, (string) DB::table($t)->count()];
        })->all();

        table(['Tabel yang akan di-DROP', 'Baris'], $ringkas);
        if ($tidak !== []) {
            $this->comment('Sudah tidak ada: '.implode(', ', $tidak));
        }

        info(implode("\n", [
            'Migrasi yang barisnya dihapus dari tabel `migrations` (lalu dibangun ulang oleh `php artisan migrate`):',
            ...array_map(fn (string $m) => '  - '.$m, self::MIGRATIONS),
        ]));

        if ($withSplitBox) {
            warning(
                'Split Box ikut di-drop: order lama yang produknya Split Box akan kehilangan relasi slot/kloter '
                .'(order_items.split_box_batch_slot_id → NULL). Riwayat pesanan & snapshot item tidak hilang.'
            );
        }

        if ($this->option('dry-run')) {
            info('DRY-RUN — tidak ada yang ditulis.');

            return self::SUCCESS;
        }

        warning(
            'Semua produk, varian, atribut, dan kaitannya ke tag AKAN HILANG. '
            .'Keranjang & view produk terkait ikut terhapus lewat cascade; order lama tetap, tapi product_id/variant_id menjadi NULL.'
        );

        if (! confirm('Yakin reset modul produk? Ketik "ya" untuk lanjut.', default: false)) {
            warning('Dibatalkan — tidak ada yang dihapus.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($tables): void {
            foreach ($tables as $t) {
                // Sudah aman kalau tabel tidak ada (mis. belum pernah migrate).
                Schema::dropIfExists($t);
            }
        });

        // Dipisah dari transaksi drop: baris migrasi hanya boleh hilang kalau
        // drop benar-benar sudah commit.
        DB::table('migrations')->whereIn('migration', self::MIGRATIONS)->delete();

        info('Tabel di-drop dan 2 migrasi penanda di-reset.');
        $this->comment('Sekarang jalankan: php artisan migrate');
        $this->comment('Lalu (bila perlu) import ulang produk: php artisan merch:import doc/produk.csv');

        return self::SUCCESS;
    }
}
