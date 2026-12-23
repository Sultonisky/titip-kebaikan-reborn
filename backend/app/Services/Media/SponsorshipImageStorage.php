<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SponsorshipImageStorage
{
    public function store(UploadedFile $file): string
    {
        $path = $file->storePublicly('sponsorships', $this->diskName());

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store the Sponsorship image.');
        }

        return $path;
    }

    public function delete(string $path): void
    {
        if (! Storage::disk($this->diskName())->delete($path)) {
            throw new RuntimeException('Unable to delete the Sponsorship image.');
        }
    }

    public function url(string $path): string
    {
        return Storage::disk($this->diskName())->url($path);
    }

    private function diskName(): string
    {
        $disk = config('media.disk');

        if (! is_string($disk) || $disk === '') {
            throw new RuntimeException('The MEDIA_DISK configuration must name a filesystem disk.');
        }

        return $disk;
    }
}
