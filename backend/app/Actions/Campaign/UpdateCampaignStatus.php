<?php

namespace App\Actions\Campaign;

use App\Models\Campaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateCampaignStatus
{
    public function execute(Campaign $campaign, bool $isActive): Campaign
    {
        return DB::transaction(function () use ($campaign, $isActive): Campaign {
            if ($isActive && $campaign->completion_reason !== null) {
                throw ValidationException::withMessages([
                    'is_active' => 'Kampanye selesai harus diaktifkan melalui tindakan reaktivasi.',
                ]);
            }

            if ($isActive && $campaign->expires_at?->isBefore(today())) {
                throw ValidationException::withMessages([
                    'is_active' => 'Perbarui tanggal kedaluwarsa sebelum mengaktifkan kampanye.',
                ]);
            }

            $campaign->update([
                'is_active' => $isActive,
                'is_featured' => $isActive ? $campaign->is_featured : false,
            ]);

            return $campaign->refresh();
        });
    }
}
