<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Genre;
use App\Models\Platform;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GameStoreTest extends TestCase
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

    public function test_store_game_requires_authentication(): void
    {
        $response = $this->postJson('/api/games');

        $response->assertUnauthorized();

        $this->assertDatabaseCount('games', 0);
    }

    public function test_store_game_creates_game(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $payload = $this->validPayload();

        $response = $this->postJson('/api/games', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.title', $payload['title'])
            ->assertJsonPath('data.release_date', $payload['release_date'])
            ->assertJsonPath('data.genres.0.id', $payload['genre_ids'][0])
            ->assertJsonPath('data.platforms.0.id', $payload['platform_ids'][0]);

        $this->assertDatabaseHas('games', ['title' => 'Elden Ring']);
    }

    public function test_store_game_assigns_authenticated_user_as_owner(): void
    {
        User::factory()->create();

        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $payload = $this->validPayload();

        $response = $this->postJson('/api/games', $payload);

        $response->assertCreated();

        $this->assertDatabaseHas('games', [
            'title' => $payload['title'],
            'user_id' => $user->id,
        ]);
    }

    public function test_store_game_requires_fields(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/games', []);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'release_date', 'genre_ids', 'platform_ids']);

        $this->assertDatabaseCount('games', 0);
    }

    public function test_store_game_attaches_genres_and_platforms(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $payload = $this->validPayload();

        $response = $this->postJson('/api/games', $payload);

        $gameId = $response->json('data.id');

        $response->assertCreated();

        $this->assertDatabaseHas('game_genre', [
            'game_id' => $gameId,
            'genre_id' => $payload['genre_ids'][0],
        ]);

        $this->assertDatabaseHas('game_platform', [
            'game_id' => $gameId,
            'platform_id' => $payload['platform_ids'][0],
        ]);
    }

    public function test_store_game_generates_slug(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $payload = array_merge($this->validPayload(), [
            'title' => 'The Legend of Zelda: Breath of the Wild',
        ]);

        $response = $this->postJson('/api/games', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.slug', 'the-legend-of-zelda-breath-of-the-wild');

        $this->assertDatabaseHas('games', ['slug' => 'the-legend-of-zelda-breath-of-the-wild']);
    }

    public function test_store_game_rejects_nonexistent_genre(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $payload = array_merge($this->validPayload(), [
            'genre_ids' => [999],
        ]);

        $response = $this->postJson('/api/games', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('genre_ids.0');

        $this->assertDatabaseCount('games', 0);
    }

    public function test_store_game_rejects_duplicate_title(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        Game::factory()->create([
            'title' => 'Elden Ring',
        ]);

        $payload = $this->validPayload();

        $response = $this->postJson('/api/games', $payload);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('title');

        $this->assertDatabaseCount('games', 1);
    }
}
