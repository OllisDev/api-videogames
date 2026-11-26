<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Genre;
use App\Models\Platform;
use Illuminate\Database\Seeder;

class GameSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genres = Genre::all();
        $platforms = Platform::all();

        $games = Game::factory(20)->create();

        foreach ($games as $game) {
            $genresRandom = $genres->random(random_int(1, 3));
            $platformsRandom = $platforms->random(random_int(1, 3));

            $game->genres()->attach($genresRandom);
            $game->platforms()->attach($platformsRandom);
        }
    }
}
