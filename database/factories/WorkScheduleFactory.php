<?php

namespace Database\Factories;

use App\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkSchedule>
 */
class WorkScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Jadwal '.fake()->word(),
            'days' => [1, 2, 3, 4, 5, 6],
            'check_in_start' => '06:30:00',
            'check_in_time' => '07:15:00',
            'late_tolerance_minutes' => 10,
            'check_out_time' => '11:30:00',
            'min_work_minutes' => 240,
            'is_default' => false,
        ];
    }
}
