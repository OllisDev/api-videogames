<?php

namespace Tests\Feature;

use App\Models\Platform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_all_platforms(): void
    {
        Platform::create(['name' => 'PlayStation 1', 'manufacturer' => 'Sony']);
        Platform::create(['name' => 'PlayStation 2', 'manufacturer' => 'Sony']);
        Platform::create(['name' => 'PlayStation 3', 'manufacturer' => 'Sony']);

        $response = $this->getJson('/api/platforms');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'PlayStation 1')
            ->assertJsonPath('data.0.manufacturer', 'Sony');
    }

    public function test_list_platforms_returns_empty_list(): void
    {

        $response = $this->getJson('/api/platforms');

        $response->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_platform_resource_structure(): void
    {
        Platform::create(['name' => 'PlayStation 1', 'manufacturer' => 'Sony']);

        $response = $this->getJson('/api/platforms');

        $response->assertOk()
            ->assertJsonStructure(['data' => ['*' => ['id', 'name', 'manufacturer']]]);
    }
}
