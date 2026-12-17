<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Obat data yang sudah terlanjur rusak: produk variable hasil impor CSV punya
 * varian tetapi TIDAK punya satu pun atribut (tab Atribut kosong, halaman
 * produk error). Perbaikan permanennya di ProductCatalogController (impor
 * sekarang wajib membentuk atribut + menautkan variannya); command ini
 * merapikan baris yang sudah masuk sebelum perbaikan itu.
 *
 * Sumber kebenaran atribut: nama varian. Varian hasil impor lama dinamai
 * "Karakter: Phainon" (pola label atribut) atau nama nilai mentah ("Phainon").
 * Yang tidak bisa dibaca hanya diberi atribut "Varian" berisi namanya sendiri
 * supaya produk variable tetap punya matriks yang bisa dikelola — tidak ada
 * data yang ditebak atau dihapus.
 */
class RepairVariantAttributes extends Command
{
    protected $signature = 'products:repair-attributes
        {--dry-run : Laporkan saja, tidak menulis apa pun}
        {--product= : Batasi ke satu produk (id)}';

    protected $description = 'Bangun ulang atribut produk variable yang variannya tidak punya atribut (sisa impor CSV lama)';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');

        $query = Product::query()
            ->where('type', Product::TYPE_VARIABLE)
            ->whereHas('variants')
            ->whereDoesntHave('attributes')
            ->orderBy('id');

        if ($id = $this->option('product')) {
            $query->whereKey((int) $id);
        }

        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info('Tidak ada produk variable yang kehilangan atribut. Bersih.');

            return self::SUCCESS;
        }

        $this->line(($dry ? '[dry] ' : '')."{$total} produk variable punya varian tanpa atribut.");

        $diperbaiki = 0;
        $varianTertaut = 0;

        $query->chunkById(100, function ($products) use ($dry, &$diperbaiki, &$varianTertaut): void {
            foreach ($products as $product) {
                $variants = $product->variants()->with('attributeValues')->orderBy('id')->get();

                $susunan = $this->susunAtribut($product, $variants);

                if ($susunan['pasangan'] === []) {
                    continue;
                }

                $this->line(sprintf(
                    '  #%d %s (%d varian): %s',
                    $product->id,
                    $product->sku ?: $product->name,
                    $variants->count(),
                    collect($susunan['pasangan'])->map(fn ($p) => $p['name'].' = '.implode('|', $p['values']))->implode(' ; '),
                ));

                if ($dry) {
                    continue;
                }

                DB::transaction(function () use ($product, $susunan, &$varianTertaut): void {
                    $idPerPasangan = [];

                    foreach ($susunan['pasangan'] as $urut => $p) {
                        $attr = $product->attributes()->create([
                            'name' => mb_substr($p['name'], 0, 100),
                            'position' => $urut,
                        ]);

                        foreach (array_values($p['values']) as $pos => $value) {
                            $idPerPasangan[$p['name']][mb_strtolower($value)] = $attr->values()->create([
                                'value' => mb_substr($value, 0, 100),
                                'modifier' => 0,
                                'position' => $pos,
                            ])->id;
                        }
                    }

                    foreach ($susunan['peta'] as $variantId => $nilai) {
                        $ids = [];
                        foreach ($nilai as [$nama, $value]) {
                            $ids[] = $idPerPasangan[$nama][mb_strtolower($value)] ?? null;
                        }
                        $ids = array_values(array_filter($ids));
                        if ($ids === []) {
                            continue;
                        }

                        ProductVariant::query()->find($variantId)?->attributeValues()->syncWithoutDetaching($ids);
                        $varianTertaut++;
                    }
                });

                $diperbaiki++;
            }
        });

        $this->newLine();
        $this->info($dry
            ? "[dry] {$diperbaiki} produk akan diperbaiki — jalankan tanpa --dry-run untuk menulis."
            : "Selesai: {$diperbaiki} produk diperbaiki, {$varianTertaut} varian ditautkan ke atribut.");

        return self::SUCCESS;
    }

    /**
     * Susun atribut dari nama varian & SKU induk.
     *
     * Sumber, berurutan per varian:
     *  1. Nama varian berlabel ("Karakter: Phainon • Ukuran: M").
     *  2. SKU varian yang nilainya terdaftar di kunci induk — pola berkas
     *     imigrasi WooCommerce: induk "… 琴柳/莱恩哈特/初雪", varian "琴柳".
     *     Nama atributnya tidak ada di data, jadi dipakai "Karakter".
     *  3. Atribut netral "Varian" berisi nama varian itu sendiri.
     *
     * @param  iterable<int, ProductVariant>  $variants
     * @return array{pasangan: list<array{name: string, values: list<string>}>, peta: array<int, list<array{0: string, 1: string}>>}
     */
    private function susunAtribut(Product $product, iterable $variants): array
    {
        $nilaiInduk = $this->nilaiDariSkuInduk((string) $product->sku);

        $peta = [];
        $namaAtribut = [];
        $nilai = [];

        foreach ($variants as $variant) {
            $label = $this->pecahLabel((string) $variant->name);

            if ($label === []) {
                $sku = mb_strtolower(trim((string) $variant->sku));
                $cocok = $sku === '' ? null : collect($nilaiInduk)->first(function ($v) use ($sku) {
                    // Bagian pertama daftar bisa masih menempel prefiks nama
                    // produk — cocokkan juga kalau berakhirannya sama.
                    $kunci = mb_strtolower($v);

                    return $kunci === $sku || str_ends_with($kunci, $sku);
                });

                if ($cocok !== null) {
                    // Nilai kanonis = SKU variannya sendiri ("琴柳"), bukan
                    // segmen utuh ber-prefiks ("签名板-…-琴柳").
                    $label = [['Karakter', trim((string) $variant->sku)]];
                } else {
                    $nama = trim((string) $variant->name);
                    $label = [['Varian', $nama !== '' ? $nama : (string) $variant->sku]];
                }
            }

            $peta[$variant->id] = $label;

            foreach ($label as [$nama, $value]) {
                if ($value === '') {
                    continue;
                }
                $namaAtribut[$nama] = true;
                $nilai[$nama][] = $value;
            }
        }

        $pasangan = [];
        foreach (array_keys($namaAtribut) as $nama) {
            $values = array_values(array_unique($nilai[$nama] ?? []));
            if ($values === []) {
                continue;
            }
            $pasangan[] = ['name' => (string) $nama, 'values' => $values];
        }

        return ['pasangan' => $pasangan, 'peta' => $peta];
    }

    /** @return list<string> Daftar nilai dari SKU induk berpola "… a/b/c" (kosong kalau tak berpola). */
    private function nilaiDariSkuInduk(string $skuInduk): array
    {
        if (! str_contains($skuInduk, '/')) {
            return [];
        }

        $nilai = array_values(array_filter(
            array_map('trim', explode('/', $skuInduk)),
            fn (string $v) => $v !== '',
        ));

        return count($nilai) > 1 ? $nilai : [];
    }

    /**
     * "Karakter: Phainon • Ukuran: M" → [['Karakter','Phainon'], ['Ukuran','M']].
     * Tanpa pemisah label, seluruh nama jadi satu nilai tanpa atribut.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function pecahLabel(string $nama): array
    {
        $hasil = [];

        foreach (preg_split('/\s*[•|]\s*/u', $nama) ?: [] as $potong) {
            if (preg_match('/^(.+?):\s*(.+)$/u', trim($potong), $m)) {
                $hasil[] = [trim($m[1]), trim($m[2])];
            }
        }

        return $hasil;
    }
}
