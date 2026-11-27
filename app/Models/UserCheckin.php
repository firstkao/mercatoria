<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Absen harian user (fitur check-in). Satu baris = satu hari absen,
 * dijaga unique(user_id, checkin_date) — streak dihitung dari baris-baris ini.
 *
 * @property int $id
 * @property int $user_id
 * @property string $checkin_date
 */
class UserCheckin extends Model
{
    protected $fillable = [
        'user_id',
        'checkin_date',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'checkin_date' => 'date:Y-m-d',
        ];
    }
}
