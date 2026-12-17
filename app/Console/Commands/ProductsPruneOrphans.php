<?php

namespace App\Console\Commands;

use App\Models\OrderItemSnapshot;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Pembersih foto yatim: berkas di folder products/ yang tidak dirujuk
 * produk, varian, maupun snapshot order (kenangan order lama tetap
 * dilindungi). Tanpa --force hanya laporan; dengan --force berkas yatim
 * beserta original dan versi optimasinya dihapus dari disk.
 */
class ProductsPruneOrphans extends Command
{
    protected $signature = 'products:prune-orphans {--force : Hapus benar-benar (default: laporan saja)}';

    protected $description = 'Laporkan (atau hapus dengan --force) foto produk di disk yang tak dirujuk DB';

    private const DIR = 'products';

    public function handle(): int
    {
        $protected = $this->protectedPaths();
        $orphans = $this->scanOrphans($protected);

        if ($orphans === []) {
            $this->info('Tidak ada foto yatim — disk bersih.');

            return self::SUCCESS;
        }

        $totalBytes = 0;
        foreach ($orphans as $path) {
            $size = @filesize(storage_path('app/private/'.$path)) ?: 0;
            $totalBytes += $size;
            $this->line(sprintf('%10s  %s', $this->human($size), $path));
        }

        $this->newLine();
        $this->info(count($orphans).' berkas yatim, total '.$this->human($totalBytes).'.');

        if (! $this->option('force')) {
            $this->comment('Ini laporan saja. Jalankan dengan --force untuk menghapus.');

            return self::SUCCESS;
        }

        $deleted = 0;
        foreach ($orphans as $path) {
            @unlink(storage_path('app/private/'.$path));

            // Versi optimasi (-compressed/-thumb) ikut hilang bersama induknya.
            (function ($p): void {
                foreach (['-compressed', '-thumb'] as $suffix) {
                    $variant = preg_replace('/\.([a-z0-9]+)$/i', $suffix.'.$1', $p);

                    if ($variant !== $p) {
                        @unlink(storage_path('app/private/'.$variant));
                    }
                }
            })($path);

            @unlink(storage_path('app/private/originals/'.$path));
            $deleted++;
        }

        $this->info("$deleted berkas yatim dihapus (beserta original & versi optimasinya).");

        return self::SUCCESS;
    }

    /**
     * Semua path foto yang masih hidup: produk, varian, dan snapshot order.
     *
     * @return array<string, true>
     */
    private function protectedPaths(): array
    {
        $paths = [];

        $add = function (?string $p) use (&$paths): void {
            $p = trim((string) $p);

            if ($p !== '' && str_starts_with($p, self::DIR.'/')) {
                $paths[$p] = true;
            }
        };

        Product::query()->pluck('image_path')->each($add);
        Product::query()->pluck('description_image_path')->each($add);
        ProductVariant::query()->pluck('image_path')->each($add);
        DB::table('order_item_snapshots')->pluck('product_image_path')->each($add);
        DB::table('order_item_snapshots')->pluck('variant_image_path')->each($add);

        return $paths;
    }

    /**
     * Berkas di products/ (dan originals/products/) yang induknya tidak
     * dirujuk siapa pun. Berkas -compressed/-thumb dinilai dari induknya.
     *
     * @param  array<string, true>  $protected
     * @return array<int, string>
     */
    private function scanOrphans(array $protected): array
    {
        $baseOf = function (string $path): string {
            // products/var-x-compressed.jpg -> products/var-x.jpg
            $base = preg_replace('/-(compressed|thumb)\.([a-z0-9]+)$/i', '.$2', $path);

            return str_starts_with($base, 'originals/') ? substr($base, strlen('originals/')) : $base;
        };

        $orphans = [];
        $roots = [self::DIR, 'originals/'.self::DIR];

        foreach ($roots as $root) {
            $fullRoot = storage_path('app/private/'.$root);

            if (! is_dir($fullRoot)) {
                continue;
            }

            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($fullRoot, \FilesystemIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (! $file->isFile()) {
                    continue;
                }

                // Path absolut -> relatif terhadap folder private (pemisah
                // Windows \ dinormalkan dulu).
                $path = strtr($file->getPathname(), '\\', '/');
                $private = strtr(storage_path('app/private'), '\\', '/').'/';

                if (! str_starts_with($path, $private)) {
                    continue;
                }

                $path = substr($path, strlen($private));

                if (! isset($protected[$baseOf($path)])) {
                    $orphans[] = $path;
                }
            }
        }

        sort($orphans);

        return $orphans;
    }

    private function human(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 1).' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}
