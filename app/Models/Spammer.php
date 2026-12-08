<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Spammer extends Model
{
    use HasFactory;

    public const REASON_NO_PURCHASE_3X = 'no_purchase_3x';

    /** Identitas yang 3x kena purge Sócio (tanpa order) → spammer permanen. */
    public const MAX_PURGE_STRIKES = 3;

    public const REASON_MANUAL = 'manual';

    public const REASON_AUTO_BAN = 'auto_ban';

    public const STATUS_BLOCKED = 'blocked';

    public const STATUS_WATCHLIST = 'watchlist';

    /**
     * PRD 10.4: maksimal 2x buka blokir. Setelah itu Blocked Permanen —
     * identitas tetap terkunci dan admin tidak bisa membuka lagi.
     */
    public const MAX_UNBLOCK = 2;

    protected $fillable = [
        'email',
        'no_hp',
        'reason',
        'status',
        'unblock_count',
        'purge_strikes',
        'banned_at',
    ];

    protected function casts(): array
    {
        return [
            'unblock_count' => 'integer',
            'purge_strikes' => 'integer',
            'banned_at' => 'datetime',
        ];
    }

    /**
     * Identitas (email / no HP) yang diblokir permanen dari register & login.
     */
    public static function blocksIdentity(?string $email, ?string $noHp): bool
    {
        return static::query()
            ->where('status', self::STATUS_BLOCKED)
            ->where(function ($query) use ($email, $noHp) {
                $query->where('email', $email);

                if ($noHp !== null) {
                    $query->orWhere('no_hp', $noHp);
                }
            })
            ->exists();
    }

    /**
     * Batas buka blokir sudah habis. Data tetap disimpan, tapi status tidak
     * boleh kembali ke watchlist lagi (PRD 10.4).
     */
    public function isPermanent(): bool
    {
        return $this->unblock_count >= self::MAX_UNBLOCK;
    }

    /**
     * Percobaan dari jaringan yang memakai identitas ini (P1 #17).
     * Nullable di sisi IP: baris lama tanpa penautan tetap sah.
     */
    /** @return HasMany<SpammerIp, $this> */
    public function ips(): HasMany
    {
        return $this->hasMany(SpammerIp::class);
    }
}
