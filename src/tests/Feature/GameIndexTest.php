<?php

namespace Tests\Feature;

use App\Models\Game;
use App\Models\Genre;
use App\Models\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameIndexTest extends TestCase
{
    use RefreshDatabase;

    private function createGames(): void
    {
        $games =
            [
                [
                    'title' => 'The Legend of Zelda: Breath of the Wild',
                    'release_date' => '2017-03-03',
                ],
                [
                    'title' => 'Hollow Knight',
                    'release_date' => '2017-02-24',
                ],
                [
                    'title' => 'Elden Ring',
                    'release_date' => '2022-02-25',
                ],
            ];

        foreach ($games as $game) {
            Game::factory()->create($game);
        }
    }

    public function test_list_all_games(): void
    {
        $this->createGames();

        $response = $this->getJson('/api/games');

        $response->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_games_are_paginated(): void
    {
        Game::factory(15)->create();

        $response = $this->getJson('/api/games');

        $response->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 15);
    }

    public function test_list_games_in_order_by_title(): void
    {
        $this->createGames();

        $response = $this->getJson('/api/games');

        $response->assertOk()
            ->assertJsonPath('data.0.title', 'Elden Ring')
            ->assertJsonPath('data.1.title', 'Hollow Knight')
            ->assertJsonPath('data.2.title', 'The Legend of Zelda: Breath of the Wild');
    }

    public function test_list_games_by_search(): void
    {
        $this->createGames();

        $response = $this->getJson('/api/games?search=a');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'The Legend of Zelda: Breath of the Wild');
    }

    public function test_list_games_by_genre(): void
    {
        $rpg = Genre::create(['name' => 'RPG']);
        $metroidvania = Genre::create(['name' => 'Metroidvania']);

        $eldenRing = Game::factory()->create(['title' => 'Elden Ring']);
        $hollowKnight = Game::factory()->create(['title' => 'Hollow Knight']);

        $eldenRing->genres()->attach($rpg);
        $hollowKnight->genres()->attach($metroidvania);

        $response = $this->getJson('/api/games?genre=' . $rpg->id);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Elden Ring');
    }

    public function test_list_games_by_platform(): void
    {
        $playstation = Platform::create([
            'name' => 'PlayStation 5',
            'manufacturer' => 'Sony'
        ]);

        $nintendo = Platform::create([
            'name' => 'Nintendo Switch',
            'manufacturer' => 'Nintendo'
        ]);

        $eldenRing = Game::factory()->create(['title' => 'Elden Ring']);
        $zelda = Game::factory()->create(['title' => 'The Legend of Zelda: Breath of the Wild']);

        $eldenRing->platforms()->attach($playstation);
        $zelda->platforms()->attach($nintendo);

        $response = $this->getJson('/api/games?platform=' . $playstation->id);

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Elden Ring');
    }

    public function test_invalid_genre_filter_returns_422(): void
    {
        $response = $this->getJson('/api/games?genre=999');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('genre');
    }

    public function test_invalid_platform_filter_returns_422(): void
    {
        $response = $this->getJson('/api/games?platform=999');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('platform');
    }


}
