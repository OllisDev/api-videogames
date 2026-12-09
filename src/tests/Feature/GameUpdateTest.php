<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GameUpdateTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(): array
    {
        $rpg = Genre::create(['name' => 'RPG']);

        $playstation = Platform::create(
            [
                'name' => 'PlayStation 5',
                'manufacturer' => 'Sony',
            ]
        );

        return [
            'title' => 'Elden Ring',
            'release_date' => '2022-02-25',
            'genre_ids' => [$rpg->id],
            'platform_ids' => [$playstation->id],
        ];
    }

    public function test_update_game_requires_authentication(): void
    {
        $game = Game::factory()->create(['title' => 'Elden Ring']);

        $response = $this->putJson('/api/games/'.$game->id, [
            'title' => 'The Legend of Zelda: Breath of the Wild',
        ]);

        $response->assertUnauthorized();

        $this->assertDatabaseHas('games', [
            'id' => $game->id,
            'title' => 'Elden Ring',
        ]);
    }

    public function test_update_game_forbidden_for_non_owner(): void
    {
        $owner = User::factory()->create();
        $game = Game::factory()->create([
            'title' => 'Elden Ring',
            'user_id' => $owner->id,
        ]);

        $other = User::factory()->create();
        Sanctum::actingAs($other);

        $payload = array_merge($this->validPayload(), [
            'title' => 'The Legend of Zelda: Breath of the Wild',
        ]);

        $response = $this->putJson('/api/games/'.$game->id, $payload);

        $response->assertForbidden();

        $this->assertDatabaseHas('games', [
            'id' => $game->id,
            'title' => 'Elden Ring',
        ]);
    }

    public function test_owner_can_update_game(): void
    {
        $owner = User::factory()->create();
        $game = Game::factory()->create([
            'title' => 'Elden Ring',
            'user_id' => $owner->id,
        ]);

        Sanctum::actingAs($owner);

        $payload = array_merge($this->validPayload(), [
            'title' => 'The Legend of Zelda: Breath of the Wild',
        ]);

        $response = $this->putJson('/api/games/'.$game->id, $payload);

        $response->assertOk()
            ->assertJsonPath('data.title', $payload['title'])
            ->assertJsonPath('data.slug', 'the-legend-of-zelda-breath-of-the-wild');

        $this->assertDatabaseHas('games', [
            'id' => $game->id,
            'title' => 'The Legend of Zelda: Breath of the Wild',
        ]);
    }

    public function test_update_game_requires_fields(): void
    {
        $owner = User::factory()->create();
        $game = Game::factory()->create([
            'title' => 'Elden Ring',
            'user_id' => $owner->id,
        ]);

        Sanctum::actingAs($owner);

        $response = $this->putJson('/api/games/'.$game->id, []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'release_date', 'genre_ids', 'platform_ids']);

        $this->assertDatabaseHas('games', [
            'id' => $game->id,
            'title' => 'Elden Ring',
        ]);
    }

    public function test_update_noexistent_game_returns_404(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->putJson('/api/games/999');

        $response->assertNotFound();
    }
}
