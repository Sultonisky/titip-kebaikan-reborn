<?php

namespace App\Actions\Campaign;

use App\Enums\CampaignCompletionReason;
use App\Models\Campaign;
use App\Services\Media\CampaignImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateCampaign
{
    public function __construct(private readonly CampaignImageStorage $imageStorage) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(Campaign $campaign, array $validated): Campaign
    {
        $image = $validated['image'] ?? null;
        unset($validated['image']);

        $oldImagePath = $campaign->image_path;
        $newImagePath = null;
        $completed = false;

        try {
            if ($image !== null) {
                if (! $image instanceof UploadedFile) {
                    throw new InvalidArgumentException('Campaign image must be an uploaded file.');
                }

                $newImagePath = $this->imageStorage->store($image);
                $validated['image_path'] = $newImagePath;
            }

            $targetAmount = $validated['target_amount'];
            unset($validated['target_amount']);

            if (isset($validated['requirements'])) {
                $validated['requirements'] = array_values(array_filter(
                    $validated['requirements'],
                    static fn (?string $requirement): bool => is_string($requirement) && trim($requirement) !== '',
                ));
            }

            $updatedCampaign = DB::transaction(function () use ($campaign, $validated, $targetAmount): Campaign {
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

            $completed = true;
        } finally {
            if (! $completed && $newImagePath !== null) {
                $this->imageStorage->delete($newImagePath);
            }
        }

        if ($newImagePath !== null && $oldImagePath !== null) {
            $this->imageStorage->delete($oldImagePath);
        }

        return $updatedCampaign;
    }
}
