<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;

class GenreSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genres = ['RPG', 'Aventuras', 'Acción', 'Estrategia', 'Simulación', 'Deportes', 'Puzzles'];

        foreach ($genres as $genre) {
            Genre::firstOrCreate([
                'name' => $genre
            ]);
        }
    }
}
