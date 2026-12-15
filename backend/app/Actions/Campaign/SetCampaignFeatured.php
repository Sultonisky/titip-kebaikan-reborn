<?php

namespace App\Actions\Campaign;

use App\Models\Campaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetCampaignFeatured
{
    public function execute(Campaign $campaign, bool $isFeatured): Campaign
    {
        return DB::transaction(function () use ($campaign, $isFeatured): Campaign {
            if ($isFeatured) {
                // Serialize featured changes even when there is no featured row to lock.
                Campaign::withTrashed()
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['id']);

                $campaign = Campaign::withTrashed()->findOrFail($campaign->getKey());

                if ($campaign->status() !== 'active') {
                    throw ValidationException::withMessages([
                        'is_featured' => 'Hanya kampanye aktif yang dapat dijadikan unggulan.',
                    ]);
                }

                Campaign::query()
                    ->where('is_featured', true)
                    ->where('id', '!=', $campaign->id)
                    ->lockForUpdate()
                    ->get()
                    ->each(static fn (Campaign $featured): bool => $featured->update(['is_featured' => false]));
            }

            $campaign->update(['is_featured' => $isFeatured]);

            return $campaign->refresh();
        });
    }
}
