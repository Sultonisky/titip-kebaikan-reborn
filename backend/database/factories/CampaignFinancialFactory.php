<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\CampaignFinancial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampaignFinancial>
 */
class CampaignFinancialFactory extends Factory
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
            'target_amount' => 0,
        ];
    }
}
