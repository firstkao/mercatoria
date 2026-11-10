<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'description',
    ];

    /**
     * Invalidate cache settings tiap kali value berubah (di manapun di-update:
     * controller, seeder, command, test) — jangan sampai perubahan gak kebaca.
     */
    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('app_settings_all'));
        static::deleted(fn () => Cache::forget('app_settings_all'));
    }
}
