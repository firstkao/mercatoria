<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $user_id
 * @property string $email
 * @property string $no_hp
 * @property string $current_state
 * @property int $unblock_count
 * @property Carbon|null $unblock_grace_until
 * @property string $tier
 * @property float $total_belanja
 * @property string $reseller_status none|pending|aktif|ditangguhkan (PRD §52)
 * @property string|null $reseller_tier
 * @property Carbon|null $reseller_acc_at
 * @property Carbon|null $state_updated_at
 */
class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'email',
        'no_hp',
        'current_state',
        'unblock_count',
        'unblock_grace_until',
        'tier',
        'total_belanja',
        'view_quota_period',
        'view_quota_reset_at',
        'reseller_status',
        'reseller_tier',
        'reseller_acc_at',
        'state_updated_at',
    ];

    protected function casts(): array
    {
        return [
            'unblock_count' => 'integer',
            'unblock_grace_until' => 'datetime',
            'total_belanja' => 'decimal:2',
            'view_quota_reset_at' => 'datetime',
            'reseller_acc_at' => 'datetime',
            'state_updated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** PRD §52: harga khusus & treatment reseller hanya berlaku saat AKTIF. */
    /**
     * Akun Sócio dalam status apa pun (pending/aktif/ditangguhkan). Benefit buyer
     * (koin, voucher, split box, DP, absen, gift) MATI untuk semua status ini
     * (PRD §52.3 v4.21); sementara harga khusus baru berlaku saat aktif.
     */
    public function isSocio(): bool
    {
        return $this->reseller_status !== null && $this->reseller_status !== 'none';
    }

    public function isResellerAktif(): bool
    {
        return $this->reseller_status === 'aktif';
    }
}
