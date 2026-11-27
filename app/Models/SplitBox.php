<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $product_id
 * @property int $max_auto_batches
 * @property int $auto_open_batch
 */
class SplitBox extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'max_auto_batches',
        'auto_open_batch',
    ];

    protected function casts(): array
    {
        return [
            'max_auto_batches' => 'integer',
            'auto_open_batch' => 'integer',
        ];
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return HasMany<SplitBoxSlot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(SplitBoxSlot::class)->orderBy('sort_order');
    }

    /** @return HasMany<SplitBoxBatch, $this> */
    public function batches(): HasMany
    {
        return $this->hasMany(SplitBoxBatch::class)->orderBy('batch_no');
    }
}
