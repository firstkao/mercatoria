<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $game_id
 * @property int|null $developer_id
 * @property int|null $store_id
 * @property int|null $merch_category_id
 * @property int|null $parent_id
 * @property string $name
 * @property string $sku
 * @property string|null $slug
 * @property float $price_rmb
 * @property int|null $weight_gram
 * @property string $type
 * @property string|null $image_path
 * @property string|null $description_image_path
 * @property float|null $discount_amount Satuan RMB (D6 — dikonversi ke Rupiah saat snapshot order)
 * @property Carbon|null $discount_start
 * @property Carbon|null $discount_end
 * @property string $availability
 * @property string $status
 * @property bool $is_active
 * @property int $sold_count
 * @property bool $is_split_box
 */
class Product extends Model
{
    use HasFactory;

    public const TYPE_SINGLE = 'single';

    public const TYPE_VARIABLE = 'variable';

    public const AVAIL_TERSEDIA = 'tersedia';

    public const AVAIL_KOSONG = 'kosong';

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_HIDDEN = 'hidden';

    protected $fillable = [
        'game_id',
        'developer_id',
        'store_id',
        'merch_category_id',
        'parent_id',
        'name',
        'sku',
        'slug',
        'price_rmb',
        'weight_gram',
        'type',
        'image_path',
        'description_image_path',
        'discount_amount',
        'discount_start',
        'discount_end',
        'availability',
        'status',
        'is_active',
        'sold_count',
        'is_split_box',
    ];

    /**
     * status = sumber kebenaran UI admin; is_active tetap dipakai katalog.
     * Keduanya disinkronkan di event saving.
     */
    protected static function booted(): void
    {
        static::saving(function (self $product): void {
            if (! $product->exists) {
                // Model baru: status eksplisit menang.
                // Jika status sudah di-set eksplisit (draft/hidden/published dari CSV),
                // jangan di-override sama is_active default true.
                $validStatuses = [self::STATUS_PUBLISHED, self::STATUS_DRAFT, self::STATUS_HIDDEN];
                $statusIsExplicit = $product->isDirty('status')
                    && in_array($product->status, $validStatuses, true)
                    && $product->status !== null;

                if ($statusIsExplicit && ! $product->isDirty('is_active')) {
                    // Status eksplisit dari CSV, simpan is_active berdasarkan status
                    $product->is_active = $product->status === self::STATUS_PUBLISHED;

                    return;
                }

                if ($statusIsExplicit && $product->isDirty('is_active')) {
                    // Status eksplisit tapi is_active juga di-set: jaga status jadi apa adanya
                    // dan jangan izinkan blok-blok di bawah menimpa status ini.
                    return;
                }

                // Fallback lama kalo status bukan nilai eksplisit
                if ($product->isDirty('status') && $product->status !== null && ! $product->isDirty('is_active')) {
                    $product->is_active = $product->status === self::STATUS_PUBLISHED;

                    return;
                }

                $product->status = $product->is_active === false ? self::STATUS_DRAFT : self::STATUS_PUBLISHED;
                $product->is_active = $product->status === self::STATUS_PUBLISHED;

                return;
            }

            // Stok jadi kosong saat published (produk single) -> sembunyikan otomatis.
            if ($product->isDirty('availability')
                && $product->availability === self::AVAIL_KOSONG
                && $product->status === self::STATUS_PUBLISHED
                && ! $product->isVariable()) {
                $product->status = self::STATUS_HIDDEN;
            }
            if ($product->isDirty('status') && $product->status !== null) {
                $product->is_active = $product->status === self::STATUS_PUBLISHED;

                return;
            }

            if ($product->isDirty('is_active')) {
                $product->status = $product->is_active
                    ? self::STATUS_PUBLISHED
                    : ($product->status === self::STATUS_HIDDEN ? self::STATUS_HIDDEN : self::STATUS_DRAFT);
            }
        });
    }

    protected $attributes = [
        'sold_count' => 0,
        'type' => self::TYPE_SINGLE,
    ];

    protected function casts(): array
    {
        return [
            'price_rmb' => 'decimal:2',
            'weight_gram' => 'integer',
            'discount_amount' => 'decimal:2',
            'discount_start' => 'date',
            'discount_end' => 'date',
            'is_active' => 'boolean',
            'sold_count' => 'integer',
            'is_split_box' => 'boolean',
            'parent_id' => 'integer',
        ];
    }

    // ──────────────────────────────────────
    // RELATIONS
    // ──────────────────────────────────────

    /** @return BelongsTo<Game, $this> */
    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    /** @return BelongsTo<Developer, $this> */
    public function developer(): BelongsTo
    {
        return $this->belongsTo(Developer::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<MerchCategory, $this> */
    public function merchCategory(): BelongsTo
    {
        return $this->belongsTo(MerchCategory::class);
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    /** @return HasMany<ProductVariant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id', 'desc');
    }

    /** @return HasMany<ProductAttribute, $this> */
    public function attributes(): HasMany
    {
        return $this->hasMany(ProductAttribute::class)->orderBy('position');
    }

    /** @return HasOne<SplitBox, $this> */
    public function splitBox(): HasOne
    {
        return $this->hasOne(SplitBox::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return BelongsToMany<Order, $this> */
    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_items');
    }

    /** @return BelongsTo<Product, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'parent_id');
    }

    /** @return HasMany<Product, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(Product::class, 'parent_id');
    }

    // ──────────────────────────────────────
    // HELPERS
    // ──────────────────────────────────────

    public function isVariable(): bool
    {
        return $this->type === self::TYPE_VARIABLE;
    }

    public function isSingle(): bool
    {
        return $this->type === self::TYPE_SINGLE;
    }

    public function ordersCount(): int
    {
        return OrderItem::where('product_id', $this->id)
            ->distinct()
            ->count('order_id');
    }

    public function effectiveStore(): ?Store
    {
        if ($this->store_id && $this->store) {
            return $this->store;
        }

        return $this->game?->defaultStore;
    }

    public function effectiveWeight(): int
    {
        return $this->weight_gram
            ?? (int) setting('default_weight_gram', 500);
    }

    public function hasActiveDiscount(): bool
    {
        if (! $this->discount_amount || (float) $this->discount_amount <= 0) {
            return false;
        }

        $now = now();

        if ($this->discount_start && $now->lt($this->discount_start)) {
            return false;
        }

        if ($this->discount_end && $now->gt($this->discount_end->endOfDay())) {
            return false;
        }

        return true;
    }

    /** Diskon aktif dalam RMB apa adanya — konversi ke rupiah dilakukan pemanggil (lihat ShippingCalculatorService). */
    public function activeDiscountAmount(): float
    {
        return $this->hasActiveDiscount() ? (float) $this->discount_amount : 0.0;
    }

    // ──────────────────────────────────────
    // SCOPES
    // ──────────────────────────────────────

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Produk yang layak tampil di katalog: aktif & benar-benar ada stoknya.
     * Single: availability tersedia. Variable: punya minimal satu varian tersedia berharga.
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q) {
                $q->where(function (Builder $single) {
                    $single->where('type', '!=', self::TYPE_VARIABLE)
                        ->where('availability', self::AVAIL_TERSEDIA);
                })->orWhere(function (Builder $variable) {
                    $variable->where('type', self::TYPE_VARIABLE)
                        ->whereHas('variants', fn (Builder $vq) => $vq
                            ->where('availability', self::AVAIL_TERSEDIA)
                            ->where('price_rmb', '>', 0));
                });
            });
    }

    /** Punya minimal satu varian yang benar-benar bisa dibeli (stok tersedia & harga terisi). */
    public function hasBuyableVariant(): bool
    {
        return $this->variants->contains(
            fn (ProductVariant $v) => $v->availability === self::AVAIL_TERSEDIA && (float) ($v->price_rmb ?? 0) > 0
        );
    }

    public function scopeForGame(Builder $query, int $gameId): Builder
    {
        return $query->where('game_id', $gameId);
    }

    public function scopeExcludeSplitBox(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNull('is_split_box')->orWhere('is_split_box', false);
        });
    }
}
