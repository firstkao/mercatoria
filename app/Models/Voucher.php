<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $code
 * @property string|null $name
 * @property string $type
 * @property float $nominal
 * @property float $min_belanja
 * @property int|null $valid_days
 * @property \Illuminate\Support\Carbon|null $valid_from
 * @property \Illuminate\Support\Carbon|null $valid_until
 * @property bool $is_active
 * @property bool $is_public
 */
class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'type',
        'nominal',
        'min_belanja',
        'valid_days',
        'valid_from',
        'valid_until',
        'is_active',
        'is_public',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'min_belanja' => 'decimal:2',
            'valid_days' => 'integer',
            'valid_from' => 'date',
            'valid_until' => 'date',
            'is_active' => 'boolean',
            'is_public' => 'boolean',
        ];
    }

    /** @return HasMany<UserVoucher, $this> */
    public function userVouchers(): HasMany
    {
        return $this->hasMany(UserVoucher::class);
    }
}
