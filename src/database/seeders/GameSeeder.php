<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\User;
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
        $users = User::all();

        for ($i = 1; $i <= 20; $i++) {
            $game = Game::factory()->create([
                'user_id' => $users->random()->id
            ]);

            $genresRandom = $genres->random(random_int(1, 3));
            $platformsRandom = $platforms->random(random_int(1, 3));

            $game->genres()->attach($genresRandom);
            $game->platforms()->attach($platformsRandom);
        }
    }
}
