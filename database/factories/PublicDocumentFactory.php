<?php

namespace Database\Factories;

use App\Models\PublicDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PublicDocument>
 */
class PublicDocumentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Dokumen '.fake()->words(2, true),
            'category' => 'Lainnya',
            'file_path' => 'public-documents/contoh.pdf',
            'file_name' => 'contoh.pdf',
            'mime' => 'application/pdf',
            'is_published' => true,
        ];
    }
}
