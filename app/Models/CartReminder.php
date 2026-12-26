<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartReminder extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'followed_up_at',
    ];

    public function product(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    protected function casts(): array
    {
        return [
            'followed_up_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Tandai cart user sudah di-follow-up (anti dobel).
     */
    public static function markFollowedUp(int $userId): self
    {
        return static::updateOrCreate(
            ['user_id' => $userId],
            ['followed_up_at' => now()]
        );
    }
}
