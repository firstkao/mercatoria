<?php

namespace Database\Seeders;

use App\Models\MerchCategory;
use Illuminate\Database\Seeder;

class MerchCategorySeeder extends Seeder
{
    /**
     * 20 kategori merch — DIRANCANG DARI DATA NYATA: 2.937 nama produk di
     * doc/produk.csv mengikuti pola "[GAME] [Nama Series] [Tipe Produk] [Varian]".
     * Frekuensi tipe (simulasi 13 Des): Badge 501, Keychain 283, Figure 280,
     * Standee 219, Card 183, Plush 174, Shikishi 111, Apparel 91, Pendant 69,
     * Bag 62, Ticket 47, Stationery 42, Drinkware 35, Magnet 32, Quicksand 28,
     * Mousepad 19, Poster 17, Light 11, Sticker 5, Tape 3 — sisanya (25%)
     * panjang ekor beneran (Pillow, Gift Box, Ornament, ...) masuk Other.
     *
     * Aturan yang terverifikasi dari data:
     * - "acrylic" MODIFIER, bukan kategori (acrylic badge, acrylic stand,
     *   acrylic keychain semua ada) — tidak ada kategori "Acrylic".
     * - "doll" & "plush" satu keluarga → kategori Plush.
     * - "nendoroid" & "pvc" → Figure.
     * - 'stand' tunggal DIBUANG dari keyword Standee — substring/batas kata
     *   memicu "Sleeping Doll"/"Plush Doll" tidak, tapi "Walking Stand" dsb.
     *   ambigu; cukup 'standee' + 'acrylic stand'.
     * - Typo export nyata "Acrylic Pedant" → alias 'pedant' di Pendant.
     * - 'brooch' → Badge (dijepit, satu keluarga pin).
     * - 'blister' → Figure ("Blister Pack Toys" = figur mainan kecil).
     *
     * Urutan array = prioritas match (pertama menang). Keyword dicek sebagai
     * KATA UTUH (lihat MerchCategoryService fase 1). Slug lama dipertahankan
     * ('stand' dsb) agar URL /{game}/kategori/{cat} tidak rusak.
     *
     * @var array<int, array{name: string, slug: string, keywords: array<int, string>}>
     */
    private const CATEGORIES = [
        ['name' => 'Shikishi', 'slug' => 'shikishi', 'keywords' => [
            'shikishi', 'acrylic shikishi', 'folding shikishi',
        ]],
        ['name' => 'Standee', 'slug' => 'stand', 'keywords' => [
            'standee', 'acrylic stand', 'acrylic diorama', 'diorama', 'acrylic panel',
        ]],
        ['name' => 'Figure', 'slug' => 'figure', 'keywords' => [
            'figure', 'figurine', 'nendoroid', 'pvc figure', 'scale figure',
            'prize figure', 'pop up parade', 'vinyl figure', 'vinyl', 'blister',
        ]],
        ['name' => 'Quicksand', 'slug' => 'quicksand', 'keywords' => [
            'quicksand',
        ]],
        ['name' => 'Magnet', 'slug' => 'magnet', 'keywords' => [
            'magnet',
        ]],
        ['name' => 'Badge', 'slug' => 'badge', 'keywords' => [
            'badge', 'can badge', 'pin badge', 'brooch',
        ]],
        ['name' => 'Keychain', 'slug' => 'keychain', 'keywords' => [
            'keychain', 'key chain', 'acrylic charm', 'charm',
        ]],
        ['name' => 'Card', 'slug' => 'card', 'keywords' => [
            'card', 'photocard', 'postcard', 'tarot',
        ]],
        ['name' => 'Ticket', 'slug' => 'ticket', 'keywords' => [
            'ticket',
        ]],
        ['name' => 'Poster', 'slug' => 'poster', 'keywords' => [
            'poster', 'wall painting',
        ]],
        ['name' => 'Pendant', 'slug' => 'pendant', 'keywords' => [
            'pendant', 'pedant', 'necklace', 'bracelet', 'earring', 'ring',
        ]],
        ['name' => 'Plush', 'slug' => 'plush', 'keywords' => [
            'plush', 'plushie', 'doll', 'chibigurumi', 'stuffed',
        ]],
        ['name' => 'Light', 'slug' => 'light', 'keywords' => [
            'ambient light', 'led light', 'night light', 'lamp', 'light display',
        ]],
        ['name' => 'Apparel', 'slug' => 'apparel', 'keywords' => [
            't-shirt', 'shirt', 'hoodie', 'jacket', 'sweater', 'scarf', 'socks', 'cap',
        ]],
        ['name' => 'Bag', 'slug' => 'bag', 'keywords' => [
            'tote bag', 'bag', 'pouch', 'purse',
        ]],
        ['name' => 'Mousepad', 'slug' => 'mousepad', 'keywords' => [
            'mousepad', 'mouse pad', 'desk mat',
        ]],
        ['name' => 'Stationery', 'slug' => 'stationery', 'keywords' => [
            'pen holder', 'pencil', 'notebook', 'diary', 'journal', 'sticky note',
            'memo pad', 'folder', 'photo book', 'photobook', 'bookmark', 'stamp', 'pen',
        ]],
        ['name' => 'Drinkware', 'slug' => 'drinkware', 'keywords' => [
            'cup', 'mug', 'bottle', 'tumbler', 'coaster',
        ]],
        ['name' => 'Sticker', 'slug' => 'sticker', 'keywords' => [
            'sticker',
        ]],
        ['name' => 'Tape', 'slug' => 'tape', 'keywords' => [
            'tape',
        ]],
        ['name' => 'Other', 'slug' => 'other', 'keywords' => []],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $index => $category) {
            MerchCategory::updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    // priority = urutan match: pertama menang.
                    'priority' => $index + 1,
                    'keywords' => $category['keywords'],
                ]
            );
        }
    }
}
