<?php

namespace App\Actions\Campaign;

use App\Enums\CampaignCompletionReason;
use App\Models\Campaign;
use Illuminate\Support\Facades\DB;

class UpdateCampaign
{
    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(Campaign $campaign, array $validated): Campaign
    {
        $targetAmount = $validated['target_amount'];
        unset($validated['target_amount']);

        if (isset($validated['requirements'])) {
            $validated['requirements'] = array_values(array_filter(
                $validated['requirements'],
                static fn (?string $requirement): bool => is_string($requirement) && trim($requirement) !== '',
            ));
        }

        return DB::transaction(function () use ($campaign, $validated, $targetAmount): Campaign {
            $campaign->update($validated);
            $campaign->financial()->updateOrCreate(
                ['campaign_id' => $campaign->id],
                ['target_amount' => $targetAmount],
            );

            if ($campaign->is_active
                && $campaign->completion_reason === null
                && $campaign->expires_at?->isBefore(today())) {
                $campaign->update([
                    'is_active' => false,
                    'is_featured' => false,
                    'completion_reason' => CampaignCompletionReason::EXPIRED,
                    'completed_at' => now(),
                ]);
            }

            return $campaign->refresh();
        });
    }
}
