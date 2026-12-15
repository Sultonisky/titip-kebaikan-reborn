<?php

namespace App\Actions\Campaign;

use App\Enums\CampaignCompletionReason;
use App\Models\Campaign;
use Illuminate\Support\Facades\DB;

class ExpireCampaigns
{
    public function execute(): int
    {
        $completed = 0;

        Campaign::query()
            ->where('is_active', true)
            ->whereNull('completion_reason')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', today())
            ->orderBy('id')
            ->chunkById(100, function ($campaigns) use (&$completed): void {
                DB::transaction(function () use ($campaigns, &$completed): void {
                    foreach ($campaigns as $campaign) {
                        $campaign->update([
                            'is_active' => false,
                            'is_featured' => false,
                            'completion_reason' => CampaignCompletionReason::EXPIRED,
                            'completed_at' => now(),
                        ]);
                        $completed++;
                    }
                });
            });

        return $completed;
    }
}
