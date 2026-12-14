<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusLog extends Model
{
    use HasFactory;

    public const ACTOR_USER = 'user';

    public const ACTOR_ADMIN = 'admin';

    public const ACTOR_SYSTEM = 'system';

    public const KIND_EVENT = 'event';

    public const KIND_STATUS = 'status';

    public const CODE_ORDER_CREATED = 'order_created';

    public const CODE_PAYMENT_PROOF_UPLOADED = 'payment_proof_uploaded';

    public const CODE_DISCOUNT_FORFEITED = 'discount_forfeited';

    public const CODE_PAYMENT_OPTIONS_CHANGED = 'payment_options_changed';

    public const CODE_ORDER_DATE_CHANGED = 'order_date_changed';

    public const CODE_SHIPPING_PULLED = 'shipping_pulled';

    public const CODE_ITEM_STATUS = 'item_status';

    protected $fillable = [
        'order_id',
        'order_item_id',
        'kind',
        'code',
        'label',
        'status',
        'changed_by',
        'actor_type',
        'actor_id',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'actor_id' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function isEvent(): bool
    {
        return $this->kind === self::KIND_EVENT;
    }

    public function isStatus(): bool
    {
        return $this->kind === self::KIND_STATUS;
    }

    public function scopeTimeline(Builder $query): Builder
    {
        return $query->orderBy('created_at')->orderBy('id');
    }

    public static function statusCode(string $status): string
    {
        return 'status_'.$status;
    }

    public function displayLabel(): string
    {
        if (filled($this->label)) {
            return $this->label;
        }

        if ($this->isStatus()) {
            $status = (string) $this->status;

            if ($status === 'unknown') {
                return 'Tidak Diketahui';
            }

            $label = order_status_label($status);

            return $label !== '' ? $label : 'Tidak Diketahui';
        }

        return ($this->note ?? ucwords(str_replace('_', ' ', (string) $this->code))) ?: 'Tidak Diketahui';
    }
}
