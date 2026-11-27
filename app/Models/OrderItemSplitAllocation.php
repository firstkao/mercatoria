<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItemSplitAllocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_item_id',
        'split_box_batch_slot_id',
        'qty',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
        ];
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /** @return BelongsTo<SplitBoxBatchSlot, $this> */
    public function batchSlot(): BelongsTo
    {
        return $this->belongsTo(SplitBoxBatchSlot::class, 'split_box_batch_slot_id');
    }
}
