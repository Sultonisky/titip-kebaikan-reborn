<?php

namespace Database\Factories;

use App\Models\Donor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Donor> */
class DonorFactory extends Factory
{
    protected $model = Donor::class;

    public function definition(): array
    {
        return [
            'name' => 'Sample '.$this->faker->name(),
            'email' => 'sample.'.$this->faker->unique()->safeEmail(),
            'phone' => '08'.$this->faker->numerify('#########'),
        ];
    }

    public function anonymous(): static
    {
        return $this->state(['name' => 'Hamba Allah', 'email' => null, 'phone' => null]);
    }
}
