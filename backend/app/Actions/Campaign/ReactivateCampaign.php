<?php

namespace App\Actions\Campaign;

use App\Enums\CampaignCompletionReason;
use App\Models\Campaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReactivateCampaign
{
    public function execute(Campaign $campaign): Campaign
    {
        if (! in_array($campaign->completion_reason, [
            CampaignCompletionReason::EXPIRED,
            CampaignCompletionReason::TARGET_REACHED,
        ], true)) {
            throw ValidationException::withMessages([
                'campaign' => 'Kampanye ini tidak dapat direaktivasi melalui tindakan ini.',
            ]);
        }

        if (
            $campaign->completion_reason !== null
            && $campaign->expires_at?->isBefore(today())
        ) {
            throw ValidationException::withMessages([
                'expires_at' => 'Perbarui atau hapus tanggal kedaluwarsa sebelum reaktivasi.',
            ]);
        }

        return DB::transaction(function () use ($campaign): Campaign {
            $campaign->update([
                'is_active' => true,
                'completion_reason' => null,
                'completed_at' => null,
            ]);

            return $campaign->refresh();
        });
    }
}
