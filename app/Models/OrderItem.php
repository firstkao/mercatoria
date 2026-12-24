<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $order_id
 * @property int|null $product_id
 * @property int|null $variant_id
 * @property string|null $bundle_group_id
 * @property int $qty
 * @property int $refunded_qty
 * @property string|null $status
 * @property int|null $split_box_slot_id
 * @property int|null $split_box_batch_slot_id
 */
class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'variant_id',
        'qty',
        'weight_gram',
        'refunded_qty',
        'status',
        'bundle_group_id',
        'split_box_slot_id',
        'split_box_batch_slot_id',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'weight_gram' => 'integer',
            'refunded_qty' => 'integer',
        ];
    }

    /** Sisa unit yang masih bisa direfund. */
    public function refundableQty(): int
    {
        return max(0, (int) $this->qty - (int) $this->refunded_qty);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    /** @return BelongsTo<SplitBoxSlot, $this> */
    public function splitBoxSlot(): BelongsTo
    {
        return $this->belongsTo(SplitBoxSlot::class);
    }

    public function splitBoxBatchSlot(): BelongsTo
    {
        return $this->belongsTo(SplitBoxBatchSlot::class);
    }

    public function splitAllocations(): HasMany
    {
        return $this->hasMany(OrderItemSplitAllocation::class);
    }

    /** @return HasOne<OrderItemSnapshot, $this> */
    public function snapshot(): HasOne
    {
        return $this->hasOne(OrderItemSnapshot::class);
    }
}
