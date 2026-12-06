<?php

namespace Database\Factories;

use App\Models\FeedbackTicket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeedbackTicket>
 */
class FeedbackTicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $phone = '08'.fake()->numerify('##########');

        return [
            'code' => FeedbackTicket::generateCode(),
            'category' => fake()->randomElement(array_keys(FeedbackTicket::CATEGORIES)),
            'is_anonymous' => false,
            'name' => fake()->name(),
            'phone' => $phone,
            'phone_last4' => FeedbackTicket::lastDigits($phone),
            'message' => fake()->paragraph(),
            'status' => 'baru',
        ];
    }

    /** Pengirim anonim: nama & nomor HP lengkap tidak disimpan. */
    public function anonymous(): static
    {
        return $this->state(fn () => ['is_anonymous' => true, 'name' => null, 'phone' => null]);
    }
}
