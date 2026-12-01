<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            ['name' => 'Pablo', 'email' => 'pablo@example.com'],
            ['name' => 'Lucía', 'email' => 'lucia@example.com'],
            ['name' => 'Iker', 'email' => 'iker@example.com']
        ];

        foreach ($users as $user) {
            User::factory()->create($user);
        }

        $this->call([GenreSeeder::class, PlatformSeeder::class, GameSeeder::class]);
    }
}
