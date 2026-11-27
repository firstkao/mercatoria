<?php

namespace Database\Seeders;

use App\Models\MerchCategory;
use Illuminate\Database\Seeder;

class MerchCategorySeeder extends Seeder
{
    /**
     * 8 kategori auto-group sesuai PRD 14 — urutan = prioritas cek.
     * Keyword = daftar PRD + beberapa istilah umum tambahan (admin bisa
     * menghapus via CRUD). Slug dipertahankan ('stand', 'plush') agar URL
     * /{game}/kategori/{cat} dan menu lama tidak rusak; nama mengikuti PRD.
     *
     * @var array<int, array{name: string, slug: string, priority: int, keywords: array<int, string>}>
     */
    private const CATEGORIES = [
        ['name' => 'Shikishi', 'slug' => 'shikishi', 'priority' => 1, 'keywords' => [
            'shikishi', 'shikisi', 'art board', 'mini shikishi', 'folding shikishi', 'illustration board',
        ]],
        ['name' => 'Standee', 'slug' => 'stand', 'priority' => 2, 'keywords' => [
            'standee', 'acrylic stand', 'akrilik', 'stand', 'acrylic diorama', 'chara stand',
        ]],
        ['name' => 'Pendant', 'slug' => 'pendant', 'priority' => 3, 'keywords' => [
            'pendant', 'acrylic pendant', 'necklace',
        ]],
        ['name' => 'Plush', 'slug' => 'plush', 'priority' => 4, 'keywords' => [
            'plush', 'plushie', 'boneka', 'nui', 'doll', 'nuigurumi', 'chibigurumi', 'stuffed', 'mascot plush',
        ]],
        ['name' => 'Keychain', 'slug' => 'keychain', 'priority' => 5, 'keywords' => [
            'keychain', 'key chain', 'gantungan', 'keyring', 'key ring', 'acrylic charm', 'key holder',
        ]],
        ['name' => 'Badge', 'slug' => 'badge', 'priority' => 6, 'keywords' => [
            'badge', 'pin', 'can badge', 'oval badge', 'square badge', 'round badge',
            'big badge', 'button badge', 'pinback', 'tin badge',
        ]],
        ['name' => 'Apparel', 'slug' => 'apparel', 'priority' => 7, 'keywords' => [
            'apparel', 't-shirt', 'tshirt', 'kaos', 'hoodie', 'jaket', 'jacket',
            'impression wear', 'shirt', 'sweater', 'cap', 'socks', 'scarf', 'tote bag', 'pouch',
        ]],
        ['name' => 'Other', 'slug' => 'other', 'priority' => 8, 'keywords' => []],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $category) {
            MerchCategory::updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'priority' => $category['priority'],
                    'keywords' => $category['keywords'],
                ]
            );
        }
    }
}
