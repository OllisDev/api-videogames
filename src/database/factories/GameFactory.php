<?php

namespace Database\Factories;

use App\Models\Game;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;


/**
 * @extends Factory<Game>
 */
class GameFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->words(3, true),
            'slug' => fn(array $attributes) => Str::slug($attributes['title']),
            'description' => fake()->optional(0.8)->realText(),
            'release_date' => fake()->date(),
            'cover_url' => fake()->optional(0.8)->imageUrl(),
            'user_id' => User::factory()
        ];
    }
}
