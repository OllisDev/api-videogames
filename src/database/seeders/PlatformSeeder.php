<?php

namespace Database\Seeders;

use App\Models\Platform;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $platforms = [
            ['name' => 'PlayStation 1', 'manufacturer' => 'Sony'],
            ['name' => 'PlayStation 2', 'manufacturer' => 'Sony'],
            ['name' => 'PlayStation 3', 'manufacturer' => 'Sony'],
            ['name' => 'PlayStation 4', 'manufacturer' => 'Sony'],
            ['name' => 'PlayStation 5', 'manufacturer' => 'Sony'],
            ['name' => 'Xbox', 'manufacturer' => 'Microsoft'],
            ['name' => 'Xbox 360', 'manufacturer' => 'Microsoft'],
            ['name' => 'Xbox One', 'manufacturer' => 'Microsoft'],
            ['name' => 'Xbox Series X/S', 'manufacturer' => 'Microsoft'],
            ['name' => 'Nintendo 64', 'manufacturer' => 'Nintendo'],
            ['name' => 'Nintendo GameCube', 'manufacturer' => 'Nintendo'],
            ['name' => 'Wii', 'manufacturer' => 'Nintendo'],
            ['name' => 'Wii U', 'manufacturer' => 'Nintendo'],
            ['name' => 'Nintendo Switch', 'manufacturer' => 'Nintendo'],
            ['name' => 'Nintendo Switch 2', 'manufacturer' => 'Nintendo'],
            ['name' => 'PC', 'manufacturer' => null]
        ];

        foreach ($platforms as $platform) {
            Platform::updateOrCreate(
                ['name' => $platform['name']],
                ['manufacturer' => $platform['manufacturer']]
            );
        }
    }
}
