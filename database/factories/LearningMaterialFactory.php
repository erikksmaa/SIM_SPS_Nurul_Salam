<?php

namespace Database\Factories;

use App\Models\ClassGroup;
use App\Models\LearningMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningMaterial>
 */
class LearningMaterialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_group_id' => ClassGroup::query()->value('id'),
            'semester' => 1,
            'type' => 'modul',
            'title' => 'Modul '.fake()->words(2, true),
            'visibility' => 'publik',
        ];
    }
}
