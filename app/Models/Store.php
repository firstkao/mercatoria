<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 * @property float $min_belanja_rmb
 * @property float $ongkir_rmb
 */
class Store extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'min_belanja_rmb',
        'ongkir_rmb',
    ];

    protected function casts(): array
    {
        return [
            'min_belanja_rmb' => 'decimal:2',
            'ongkir_rmb' => 'decimal:2',
        ];
    }

    /** @return HasMany<Game, $this> */
    public function games(): HasMany
    {
        return $this->hasMany(Game::class, 'default_store_id');
    }

    /** @return HasMany<Product, $this> */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Ongkir lokal sebesar Rp 0 berarti gratis.
     */
    public function isFreeShipping(): bool
    {
        return (float) $this->ongkir_rmb === 0.0;
    }

    /**
     * True kalau toko punya syarat minimum gratis-ongkir (min > 0). min = 0
     * berarti TANPA minimum → ongkir kena penuh per item (bukan gratis —
     * gratis ditandai ongkir_rmb = 0, lihat isFreeShipping()).
     */
    public function hasMinBelanja(): bool
    {
        return (float) $this->min_belanja_rmb > 0;
    }
}
