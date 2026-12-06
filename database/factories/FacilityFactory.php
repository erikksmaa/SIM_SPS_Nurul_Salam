<?php

namespace Database\Factories;

use App\Models\Facility;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Facility>
 */
class FacilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Ruang kelas', 'Area bermain', 'Perpustakaan mini', 'Toilet anak', 'Dapur sehat', 'Musala']),
            'group' => fake()->randomElement(['fasilitas', 'prasarana', 'sarana']),
            'description' => fake()->sentence(),
            'units' => fake()->numberBetween(1, 4),
            'condition' => 'baik',
            'sort' => fake()->numberBetween(1, 20),
            'is_published' => true,
        ];
    }
}
