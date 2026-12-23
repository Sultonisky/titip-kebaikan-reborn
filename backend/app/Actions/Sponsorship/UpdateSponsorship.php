<?php

namespace App\Actions\Sponsorship;

use App\Models\Sponsorship;
use App\Services\Media\SponsorshipImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateSponsorship
{
    public function __construct(private readonly SponsorshipImageStorage $imageStorage) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(Sponsorship $sponsorship, array $validated): Sponsorship
    {
        $image = $validated['image'] ?? null;
        unset($validated['image']);
        $oldImagePath = $sponsorship->image_path;
        $newImagePath = null;
        $completed = false;

        try {
            if ($image !== null) {
                if (! $image instanceof UploadedFile) {
                    throw new InvalidArgumentException('Sponsorship image must be an uploaded file.');
                }

                $newImagePath = $this->imageStorage->store($image);
                $validated['image_path'] = $newImagePath;
            }

            $updatedSponsorship = DB::transaction(function () use ($sponsorship, $validated): Sponsorship {
                $sponsorship->update($validated);

                return $sponsorship->refresh();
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

        return $updatedSponsorship;
    }
}
