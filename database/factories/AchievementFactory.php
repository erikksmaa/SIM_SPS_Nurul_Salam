<?php

namespace Database\Factories;

use App\Models\Achievement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Achievement>
 */
class AchievementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Juara '.fake()->numberBetween(1, 3).' '.fake()->randomElement(['Lomba Mewarnai', 'Lomba Menyanyi', 'Lomba Hafalan Doa']),
            'year' => fake()->numberBetween(2022, (int) date('Y')),
            'level' => fake()->randomElement(['kecamatan', 'kabupaten']),
            'achiever' => fake()->firstName().' (Kelompok B)',
            'description' => fake()->sentence(),
            'is_published' => true,
        ];
    }
}
