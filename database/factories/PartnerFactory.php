<?php

namespace Database\Factories;

use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'kind' => fake()->randomElement(['Kesehatan anak', 'Pendampingan parenting', 'Program literasi']),
            'description' => fake()->sentence(),
            'period' => fake()->numberBetween(2020, 2025).' – sekarang',
            'sort' => fake()->numberBetween(1, 20),
            'is_published' => true,
        ];
    }
}
