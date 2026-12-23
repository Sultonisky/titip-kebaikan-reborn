<?php

namespace Database\Factories;

use App\Models\Sponsorship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sponsorship>
 */
class SponsorshipFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'Sample Sponsorship '.$this->faker->unique()->numberBetween(1, 99999),
            'phone' => '+62 800-0000-0000',
            'image_path' => null,
            'is_active' => true,
        ];
    }
}
