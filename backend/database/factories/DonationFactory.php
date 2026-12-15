<?php

namespace Database\Factories;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Donation> */
class DonationFactory extends Factory
{
    protected $model = Donation::class;

    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'donor_id' => Donor::factory(),
            'order_id' => 'TKAT-'.now()->format('Ymd').'-'.strtoupper(Str::random(10)),
            'no_ref' => null,
            'amount' => $this->faker->numberBetween(10000, 1000000),
            'type' => DonationType::ONE_TIME,
            'message' => null,
            'status' => DonationStatus::PENDING,
            'is_anonymous' => false,
            'agreement_accepted' => true,
            'agreement_accepted_at' => now(),
        ];
    }

    public function completed(): static
    {
        return $this->state([
            'status' => DonationStatus::COMPLETED,
            'no_ref' => now()->format('ymdHis').random_int(100, 999),
        ]);
    }

    public function failed(): static
    {
        return $this->state(['status' => DonationStatus::FAILED]);
    }

    public function expired(): static
    {
        return $this->state(['status' => DonationStatus::EXPIRED]);
    }

    public function anonymous(): static
    {
        return $this->state([
            'donor_id' => null,
            'is_anonymous' => true,
        ]);
    }

    public function monthly(): static
    {
        return $this->state(['type' => DonationType::MONTHLY]);
    }
}
