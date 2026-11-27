<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $user_id
 * @property int|null $order_id
 * @property string $type
 * @property int $amount
 * @property int $balance_after
 * @property Carbon|null $expired_at
 * @property string|null $note
 */
class CoinTransaction extends Model
{
    use HasFactory;

    /**
     * Tipe transaksi koin.
     * `expired_at` diisi saat earned (PRD 9.3: expired 1 tahun sejak didapat).
     */
    public const TYPE_USED_AT_CHECKOUT = 'used_at_checkout';

    public const TYPE_FORFEIT_AT_CHECKOUT = 'forfeit_at_checkout';

    public const TYPE_EARNED_REFERRAL_REFERRER = 'earned_referral_referrer';

    public const TYPE_EARNED_REFERRAL_REFEREE = 'earned_referral_referee';

    public const TYPE_EARNED_ORDER = 'earned_order';

    public const TYPE_EARNED_SHARE = 'earned_share';

    public const TYPE_EARNED_BIRTHDAY = 'earned_birthday';

    public const TYPE_EARNED_CHECKIN = 'earned_checkin';

    public const TYPE_EARNED_CHECKIN_BONUS = 'earned_checkin_bonus';

    public const TYPE_HANGUS_PAYMENT_FAILED = 'hangus_payment_failed';

    public const TYPE_REFUND_RETURNED = 'refund_returned';

    public const TYPE_EXPIRED = 'expired';

    public const TYPE_ADMIN_GIFT = 'admin_gift';

    protected $fillable = [
        'user_id',
        'order_id',
        'type',
        'amount',
        'balance_after',
        'expired_at',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'balance_after' => 'integer',
            'expired_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Label ramah user untuk riwayat koin di /profile/koin. */
    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_USED_AT_CHECKOUT => 'Dipakai di Checkout',
            self::TYPE_FORFEIT_AT_CHECKOUT => 'Hangus di Checkout',
            self::TYPE_EARNED_REFERRAL_REFERRER => 'Koin Referral (Pengundang)',
            self::TYPE_EARNED_REFERRAL_REFEREE => 'Koin Referral (Diundang)',
            self::TYPE_EARNED_ORDER => 'Koin dari Pesanan',
            self::TYPE_EARNED_SHARE => 'Koin dari Bagikan',
            self::TYPE_EARNED_BIRTHDAY => 'Koin Ulang Tahun',
            self::TYPE_EARNED_CHECKIN => 'Koin Absen Harian',
            self::TYPE_EARNED_CHECKIN_BONUS => 'Bonus Absen 7 Hari',
            self::TYPE_HANGUS_PAYMENT_FAILED => 'Hangus (Pembayaran Gagal)',
            self::TYPE_REFUND_RETURNED => 'Koin Refund',
            self::TYPE_EXPIRED => 'Koin Hangus (Expired)',
            self::TYPE_ADMIN_GIFT => 'Hadiah Admin',
            default => str_replace('_', ' ', ucfirst($this->type)),
        };
    }

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
