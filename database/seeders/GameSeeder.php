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
	    'Aether Gazer',
	    'Arknights',
	    'Arknights: Endfield',
            'Azur Lane',
	    'Beyond The World',
	    'Duet Night Abyss',
            'Genshin Impact',
	    'Goddess of Victory: Nikke',
	    'Honkai Impact 3',
	    'Honkai: Nexus Anima',
            'Honkai: Star Rail',
	    'Light And Night',
	    'Love And Deepspace',
	    'Lovebrush Chronicles',
	    'Mr Love: Queen\'s Choice',
	    'Path To Nowhere',
	    'Punishing: Gray Raven',
            'Reverse: 1999',
	    'Tears of Themis',
	    'Where Winds Meet',
            'Wuthering Waves',
	    'Zenless Zone Zero',           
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
