<?php

namespace Database\Factories;

use App\Models\SchoolProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolProgram>
 */
class SchoolProgramFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['Circle time', 'Bermain bebas', 'Senam pagi', 'Kunjungan kebun']),
            'frequency' => fake()->randomElement(['harian', 'mingguan', 'bulanan', 'tahunan']),
            'description' => fake()->sentence(),
            'sort' => fake()->numberBetween(1, 20),
            'is_published' => true,
        ];
    }
}
