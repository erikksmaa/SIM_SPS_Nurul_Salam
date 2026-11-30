<?php

namespace Database\Factories;

use App\Models\AttendanceKiosk;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceKiosk>
 */
class AttendanceKioskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Kios '.fake()->word(),
            'location' => 'Ruang guru',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
