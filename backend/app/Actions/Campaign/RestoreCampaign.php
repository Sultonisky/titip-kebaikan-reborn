<?php

namespace App\Actions\Campaign;

use App\Enums\CampaignCompletionReason;
use App\Models\Campaign;
use Illuminate\Support\Facades\DB;

class RestoreCampaign
{
    public function execute(Campaign $campaign): Campaign
    {
        return DB::transaction(function () use ($campaign): Campaign {
            $campaign->restore();

            if ($campaign->expires_at?->isBefore(today())) {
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
