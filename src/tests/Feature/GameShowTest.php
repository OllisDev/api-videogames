<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Genre;
use App\Models\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_game_returns_game_with_genres_and_platforms(): void
    {
        $playstation = Platform::create([
            'name' => 'PlayStation 5',
            'manufacturer' => 'Sony',
        ]);

        $rpg = Genre::create(['name' => 'RPG']);

        $eldenRing = Game::factory()->create(['title' => 'Elden Ring']);

        $eldenRing->genres()->attach($rpg);

        $eldenRing->platforms()->attach($playstation);

        $response = $this->getJson('/api/games/' . $eldenRing->id);

        $response->assertOk()
            ->assertJsonPath('data.title', 'Elden Ring')
            ->assertJsonPath('data.genres.0.name', 'RPG')
            ->assertJsonPath('data.platforms.0.name', 'PlayStation 5');
    }

    public function test_show_game_nonexistent_game_returns_404(): void
    {
        $response = $this->getJson('/api/games/999');

        $response->assertNotFound();
    }

    public function test_show_game_does_not_expose_owner(): void
    {
        $game = Game::factory()->create();

        $response = $this->getJson('/api/games/' . $game->id);

        $response->assertOk()
            ->assertJsonMissingPath('data.user_id');
    }
}
