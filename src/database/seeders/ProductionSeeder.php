<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Datos imprescindibles para que la API funcione en producción.
 *
 * - Solo llama a seeders idempotentes (se puede ejecutar en cada arranque sin duplicar datos).
 * - No usa factories: Faker está en require-dev y no existe en la imagen de producción.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GenreSeeder::class,
            PlatformSeeder::class,
        ]);
    }
}
