<?php

namespace Tests\Feature;

use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_all_genres(): void
    {
        Genre::create(['name' => 'RPG']);
        Genre::create(['name' => 'Aventura']);
        Genre::create(['name' => 'Acción']);

        $response = $this->getJson('/api/genres');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'RPG');
    }

    public function test_list_genres_returns_empty_list(): void
    {

        $response = $this->getJson('/api/genres');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_genre_resource_structure(): void
    {
        Genre::create(['name' => 'RPG']);

        $response = $this->getJson('/api/genres');

        $response->assertOk()
            ->assertJsonStructure(['data' => ['*' => ['id', 'name']]]);
    }
}
