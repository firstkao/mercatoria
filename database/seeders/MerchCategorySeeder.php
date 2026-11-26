<?php

namespace Database\Seeders;

use App\Models\MerchCategory;
use Illuminate\Database\Seeder;

class MerchCategorySeeder extends Seeder
{
    /**
     * 8 kategori auto-group sesuai PRD 14 — urutan = prioritas cek.
     *
     * @var array<int, array{name: string, slug: string, priority: int, keywords: array<int, string>}>
     */
    private const CATEGORIES = [
        ['name' => 'Shikishi', 'slug' => 'shikishi', 'priority' => 1, 'keywords' => [
            'shikishi', 'shikishi board', 'folding shikishi', 'shikishi art',
            'art board', 'board collection', 'colored paper', 'illustration board',
        ]],
        ['name' => 'Stand', 'slug' => 'stand', 'priority' => 2, 'keywords' => [
            'standee', 'acrylic stand', 'stand', 'acrylic diorama', 'diorama',
            'desk stand', 'base stand', 'chara stand', 'character stand',
        ]],
        ['name' => 'Pendant', 'slug' => 'pendant', 'priority' => 3, 'keywords' => [
            'pendant', 'acrylic pendant', 'necklace', 'necklace pendant',
            'pendant necklace', 'charm pendant', 'rubber pendant',
        ]],
        ['name' => 'Plushie', 'slug' => 'plush', 'priority' => 4, 'keywords' => [
            'plush', 'plushie', 'chibigurumi', 'doll', 'stuffed',
            'stuffed animal', 'plush toy', 'mascot plush', 'mascot', 'bean doll',
        ]],
        ['name' => 'Keychain', 'slug' => 'keychain', 'priority' => 5, 'keywords' => [
            'keychain', 'acrylic charm', 'acrylic keychain', 'key ring', 'keyring',
            'key chain', 'metal charm', 'key holder', 'key case',
        ]],
        ['name' => 'Badge', 'slug' => 'badge', 'priority' => 6, 'keywords' => [
            'badge', 'pin', 'big badge', 'oval badge', 'square badge', 'can badge',
            'button badge', 'pin badge', 'tin badge', 'pinback', 'trading badge',
        ]],
        ['name' => 'Apparel', 'slug' => 'apparel', 'priority' => 7, 'keywords' => [
            't-shirt', 'shirt', 'hoodie', 'jacket', 'shoes', 'sweater', 'tshirt',
            'long sleeve', 'longsleeve', 'tee shirt', 'cap', 'socks', 'scarf',
            'gloves', 'pants', 'skirt', 'coat', 'uniform', 'jersey', 'cardigan',
            'sweatshirt', 'shorts', 'sneakers', 'slippers', 'tote bag', 'pouch',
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
