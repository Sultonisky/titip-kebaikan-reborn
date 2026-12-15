<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\CampaignFinancial;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'category_id' => Category::factory(),
            'slug' => Str::slug(fake()->unique()->sentence(3)),
            'name' => fake()->words(3, true),
            'description' => fake()->paragraph(),
            'is_active' => true,
            'is_featured' => false,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(static function (Campaign $campaign): void {
            $campaign->financial()->firstOrCreate([], ['target_amount' => 0]);
        });
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
            'completion_reason' => 'expired',
            'completed_at' => now(),
        ]);
    }

    public function withTarget(float $amount): static
    {
        return $this->afterCreating(static function (Campaign $campaign) use ($amount): void {
            CampaignFinancial::query()->updateOrCreate(
                ['campaign_id' => $campaign->id],
                ['target_amount' => $amount],
            );
        });
    }
}
