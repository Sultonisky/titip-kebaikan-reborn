<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\CampaignLedgerEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampaignLedgerEntry>
 */
class CampaignLedgerEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'campaign_id' => Campaign::factory(),
            'created_by' => User::factory(),
            'entry_type' => 'operational',
            'amount' => fake()->randomFloat(2, 1, 100000),
            'description' => fake()->sentence(),
        ];
    }
}
