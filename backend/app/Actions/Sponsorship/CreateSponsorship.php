<?php

namespace App\Actions\Sponsorship;

use App\Models\Sponsorship;
use App\Services\Media\SponsorshipImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreateSponsorship
{
    public function __construct(private readonly SponsorshipImageStorage $imageStorage) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(array $validated): Sponsorship
    {
        $image = $validated['image'] ?? null;
        unset($validated['image']);
        $storedImagePath = null;
        $completed = false;

        try {
            if ($image !== null) {
                if (! $image instanceof UploadedFile) {
                    throw new InvalidArgumentException('Sponsorship image must be an uploaded file.');
                }

                $storedImagePath = $this->imageStorage->store($image);
                $validated['image_path'] = $storedImagePath;
            }

            $sponsorship = DB::transaction(
                static fn (): Sponsorship => Sponsorship::query()->create($validated),
            );
            $completed = true;

            return $sponsorship;
        } finally {
            if (! $completed && $storedImagePath !== null) {
                $this->imageStorage->delete($storedImagePath);
            }
        }
    }
}
