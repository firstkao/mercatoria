<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $split_box_id
 * @property int $variant_id
 * @property int $qty_per_box
 * @property int $sort_order
 * @property string|null $split_role
 */
class SplitBoxSlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'split_box_id',
        'variant_id',
        'qty_per_box',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'qty_per_box' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<SplitBox, $this> */
    public function splitBox(): BelongsTo
    {
        return $this->belongsTo(SplitBox::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** @return HasMany<SplitBoxBatchSlot, $this> */
    public function batchSlots(): HasMany
    {
        return $this->hasMany(SplitBoxBatchSlot::class, 'slot_id');
    }
}
