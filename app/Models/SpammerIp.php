<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpammerIp extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_address',
        'device_fingerprint',
        'attempt_count',
        'last_attempt_at',
        'expires_at',
        'spammer_id',
    ];

    protected function casts(): array
    {
        return [
            'attempt_count' => 'integer',
            'last_attempt_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Identitas spammer yang memicu percobaan ini, bila diketahui (P1 #17).
     * Nullable: baris lama dan percobaan tanpa identitas tetap sah.
     */
    public function spammer(): BelongsTo
    {
        return $this->belongsTo(Spammer::class);
    }

    /**
     * IP masih aktif ter-ban (TTL 30 hari belum lewat, atau tanpa batas).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    /**
     * Catat percobaan dari identitas ter-block (PRD 10.5): attempt_count +1, TTL 30 hari.
     * $spammerId opsional: login/daftar hanya mengetahui email/no HP — pemanggil yang
     * sudah resolve baris spammers-nya meneruskan id-nya supaya admin bisa menautkan IP.
     */
    public static function recordAttempt(string $ip, ?string $userAgent = null, ?int $spammerId = null): void
    {
        $row = static::firstOrCreate(
            ['ip_address' => $ip],
            ['device_fingerprint' => $userAgent ? substr(md5($userAgent), 0, 64) : null]
        );

        $row->increment('attempt_count');
        $row->update([
            'last_attempt_at' => now(),
            'expires_at' => now()->addDays(30),
            'spammer_id' => $spammerId ?? $row->spammer_id,
        ]);
    }
}
