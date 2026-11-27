<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $split_box_id
 * @property int $batch_no
 * @property string $status
 * @property Carbon|null $closes_at
 * @property bool $is_auto_opened
 * @property Carbon|null $opened_at
 * @property Carbon|null $closed_at
 */
class SplitBoxBatch extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';

    public const STATUS_FULL = 'full';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'split_box_id',
        'batch_no',
        'status',
        'closes_at',
        'is_auto_opened',
    ];

    protected function casts(): array
    {
        return [
            'batch_no' => 'integer',
            'closes_at' => 'datetime',
            'is_auto_opened' => 'boolean',
        ];
    }

    /** @return BelongsTo<SplitBox, $this> */
    public function splitBox(): BelongsTo
    {
        return $this->belongsTo(SplitBox::class);
    }

    /** @return HasMany<SplitBoxBatchSlot, $this> */
    public function batchSlots(): HasMany
    {
        return $this->hasMany(SplitBoxBatchSlot::class, 'batch_id');
    }
}
