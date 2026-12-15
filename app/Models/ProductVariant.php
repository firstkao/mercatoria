<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $product_id
 * @property string $name
 * @property string|null $sku
 * @property float|null $price_rmb
 * @property float|null $discount_amount Satuan RMB (D6 — dikonversi ke Rupiah saat snapshot order)
 * @property Carbon|null $discount_start
 * @property Carbon|null $discount_end
 * @property int|null $weight_gram
 * @property string $availability
 * @property string|null $image_path
 */
class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'price_rmb',
        'discount_amount',
        'discount_start',
        'discount_end',
        'weight_gram',
        'availability',
        'image_path',
        'is_manual',
    ];

    protected function casts(): array
    {
        return [
            'price_rmb' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'discount_start' => 'date',
            'discount_end' => 'date',
            'weight_gram' => 'integer',
            'is_manual' => 'boolean',
        ];
    }

    /**
     * Stok varian habis saat produk published -> produk disembunyikan otomatis.
     */
    protected static function booted(): void
    {
        $syncPublishState = function (self $variant): void {
            // Hanya perubahan stok oleh admin, bukan pembuatan varian awal
            // (produk baru boleh punya varian kosong dan tetap tampil "Stok Habis").
            if ($variant->wasRecentlyCreated) {
                return;
            }

            $product = $variant->product;

            if (! $product || ! $product->isVariable() || $product->status !== Product::STATUS_PUBLISHED) {
                return;
            }

            $masihAdaStok = $product->variants()
                ->where('availability', Product::AVAIL_TERSEDIA)
                ->where('price_rmb', '>', 0)
                ->exists();

            if (! $masihAdaStok) {
                $product->update(['status' => Product::STATUS_HIDDEN]);
            }
        };

        static::saved($syncPublishState);
        static::deleted($syncPublishState);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsToMany<ProductAttributeValue, $this> */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(
            ProductAttributeValue::class,
            'product_variant_attribute_values'
        );
    }

    /** @return HasMany<SplitBoxSlot, $this> */
    public function splitBoxSlots(): HasMany
    {
        return $this->hasMany(SplitBoxSlot::class, 'variant_id');
    }

    /**
     * Label varian berdasarkan atribut yang di-assign, mis. "Karakter: Phainon"
     * atau "Ukuran: 3 • Warna: Putih" (urut sesuai posisi atribut & value).
     * Null kalau varian tidak punya attribute values — pemanggil fallback ke name.
     */
    public function attributeLabel(): ?string
    {
        $values = $this->attributeValues
            ->sortBy(fn (ProductAttributeValue $v) => [optional($v->attribute)->position ?? PHP_INT_MAX, $v->position])
            ->values();

        if ($values->isEmpty()) {
            return null;
        }

        return $values
            ->map(fn (ProductAttributeValue $v) => $v->attribute?->name
                ? $v->attribute->name.': '.$v->value
                : $v->value)
            ->implode(' • ');
    }

    /**
     * Harga RMB efektif. Produk variable: harga murni dari varian (tanpa fallback ke General).
     */
    public function effectivePriceRmb(): float
    {
        if ($this->product?->isVariable()) {
            return (float) ($this->price_rmb ?? 0);
        }

        return (float) ($this->price_rmb ?? optional($this->product)->price_rmb ?? 0);
    }

    /**
     * Berat efektif (gram). Produk variable: berat murni dari varian (tanpa fallback ke General).
     */
    public function effectiveWeight(): int
    {
        if ($this->product?->isVariable()) {
            return $this->weight_gram ?? 0;
        }

        return $this->weight_gram ?? $this->product?->effectiveWeight() ?? 0;
    }

    /**
     * SKU efektif: SKU varian kalau diisi, selain itu pakai SKU induk.
     */
    public function effectiveSku(): string
    {
        return $this->sku ?: (optional($this->product)->sku ?? '');
    }

    /**
     * Apakah ada diskon yang sedang aktif di varian ini.
     *
     * Nominal selalu milik varian; jendela waktu memakai tanggal varian kalau ada,
     * selain itu ikut tanggal diskon produk induk (tanggal diisi sekali di tab General).
     */
    public function hasActiveDiscount(): bool
    {
        if (! $this->discount_amount || (float) $this->discount_amount <= 0) {
            return false;
        }

        $now = now();
        $start = $this->discount_start ?? $this->product?->discount_start;
        $end = $this->discount_end ?? $this->product?->discount_end;

        if ($start && $now->lt($start)) {
            return false;
        }

        if ($end && $now->gt($end->endOfDay())) {
            return false;
        }

        return true;
    }

    /**
     * Diskon aktif dalam RMB apa adanya (0 kalau tidak ada diskon aktif).
     * Konversi ke rupiah dilakukan pemanggil, sama seperti diskon produk.
     */
    public function activeDiscountAmount(): float
    {
        return $this->hasActiveDiscount() ? (float) $this->discount_amount : 0.0;
    }
}
