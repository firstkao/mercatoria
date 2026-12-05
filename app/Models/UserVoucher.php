<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $user_id
 * @property int $voucher_id
 * @property int|null $order_id
 * @property string $status
 * @property Carbon|null $used_at
 * @property Carbon|null $expires_at
 */
class UserVoucher extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_USED_AT_CHECKOUT = 'used_at_checkout';

    public const STATUS_HANGUS = 'hangus';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'user_id',
        'voucher_id',
        'order_id',
        'status',
        'used_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Voucher, $this> */
    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function isUsable(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && $this->voucher?->is_active === true
            // Kalender (umpan pemilik 5 Des): voucher belum boleh dipakai
            // sebelum tanggal mulai-nya.
            && ($this->voucher->valid_from === null || $this->voucher->valid_from->isPast())
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }
}
