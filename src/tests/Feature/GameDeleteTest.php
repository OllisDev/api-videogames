<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GameDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_delete_game_requires_authentication(): void
    {
        $game = Game::factory()->create(['title' => 'Elden Ring']);

        $response = $this->deleteJson('/api/games/'.$game->id);

        $response->assertUnauthorized();

        $this->assertModelExists($game);
    }

    public function test_delete_game_forbidden_for_non_owner(): void
    {
        $owner = User::factory()->create();
        $game = Game::factory()->create([
            'title' => 'Elden Ring',
            'user_id' => $owner->id,
        ]);

        $other = User::factory()->create();
        Sanctum::actingAs($other);

        $response = $this->deleteJson('/api/games/'.$game->id);

        $response->assertForbidden();

        $this->assertModelExists($game);
    }

    public function test_owner_can_delete_game(): void
    {
        $owner = User::factory()->create();
        $game = Game::factory()->create([
            'title' => 'Elden Ring',
            'user_id' => $owner->id,
        ]);

        Sanctum::actingAs($owner);

        $response = $this->deleteJson('/api/games/'.$game->id);

        $response->assertNoContent();

        $this->assertModelMissing($game);
    }

    public function test_delete_nonexistent_game_returns_404(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/games/999');

        $response->assertNotFound();
    }

    public function test_delete_game_removes_pivot_rows(): void
    {
        $owner = User::factory()->create();
        $game = Game::factory()->create([
            'title' => 'Elden Ring',
            'user_id' => $owner->id,
        ]);

        $rpg = Genre::create(['name' => 'RPG']);

        $playstation = Platform::create(
            [
                'name' => 'PlayStation 5',
                'manufacturer' => 'Sony',
            ]
        );

        $game->genres()->attach($rpg);
        $game->platforms()->attach($playstation);

        Sanctum::actingAs($owner);

        $this->assertDatabaseHas('game_genre', ['game_id' => $game->id]);

        $this->assertDatabaseHas('game_platform', ['game_id' => $game->id]);

        $response = $this->deleteJson('/api/games/'.$game->id);

        $response->assertNoContent();

        $this->assertDatabaseMissing('game_genre', [
            'game_id' => $game->id,
        ]);

        $this->assertDatabaseMissing('game_platform', [
            'game_id' => $game->id,
        ]);
    }
}
