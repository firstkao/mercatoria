<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $games = [
            'Genshin Impact',
            'Honkai: Star Rail',
            'Zenless Zone Zero',
            'Wuthering Waves',
            'Arknights',
            'Blue Archive',
            'Goddess of Victory: Nikke',
            'Punishing: Gray Raven',
            'Azur Lane',
            'Reverse: 1999',
        ];

        foreach ($games as $name) {
            $slug = Str::slug($name);

            Game::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'slug' => $slug,
                    'logo_path' => null,
                    'is_active' => true,
                ]
            );
        }
    }
}
