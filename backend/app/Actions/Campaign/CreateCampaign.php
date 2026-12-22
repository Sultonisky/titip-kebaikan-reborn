<?php

namespace App\Actions\Campaign;

use App\Models\Campaign;
use App\Services\Media\CampaignImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CreateCampaign
{
    public function __construct(private readonly CampaignImageStorage $imageStorage) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(array $validated): Campaign
    {
        $image = $validated['image'] ?? null;
        unset($validated['image']);

        $storedImagePath = null;
        $completed = false;

        try {
            if ($image !== null) {
                if (! $image instanceof UploadedFile) {
                    throw new InvalidArgumentException('Campaign image must be an uploaded file.');
                }

                $storedImagePath = $this->imageStorage->store($image);
                $validated['image_path'] = $storedImagePath;
            }

            $targetAmount = $validated['target_amount'];
            unset($validated['target_amount']);

            if (isset($validated['requirements'])) {
                $validated['requirements'] = array_values(array_filter(
                    $validated['requirements'],
                    static fn (?string $requirement): bool => is_string($requirement) && trim($requirement) !== '',
                ));
            }

            $campaign = DB::transaction(function () use ($validated, $targetAmount): Campaign {
                $validated['slug'] = $this->uniqueSlug($validated['name']);
                $campaign = Campaign::query()->create($validated);
                $campaign->financial()->create(['target_amount' => $targetAmount]);

                return $campaign;
            });

            $completed = true;

            return $campaign;
        } finally {
            if (! $completed && $storedImagePath !== null) {
                $this->imageStorage->delete($storedImagePath);
            }
        }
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
