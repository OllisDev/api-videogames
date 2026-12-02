<?php

namespace Tests\Feature;

use App\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_all_games(): void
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
}
