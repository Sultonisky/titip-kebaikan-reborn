<?php

namespace App\Actions\Campaign;

use App\Models\Campaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateCampaign
{
    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(array $validated): Campaign
    {
        $targetAmount = $validated['target_amount'];
        unset($validated['target_amount']);

        if (isset($validated['requirements'])) {
            $validated['requirements'] = array_values(array_filter(
                $validated['requirements'],
                static fn (?string $requirement): bool => is_string($requirement) && trim($requirement) !== '',
            ));
        }

        return DB::transaction(function () use ($validated, $targetAmount): Campaign {
            $validated['slug'] = $this->uniqueSlug($validated['name']);
            $campaign = Campaign::query()->create($validated);
            $campaign->financial()->create(['target_amount' => $targetAmount]);

            return $campaign;
        });
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'campaign';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (Campaign::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
