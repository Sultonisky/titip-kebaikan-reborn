<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class GalleryFileStorage
{
    public function store(UploadedFile $file): string
    {
        $path = $file->storePublicly('galleries', $this->diskName());

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Unable to store the uploaded Gallery image.');
        }

        return $path;
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function delete(array $paths): void
    {
        if ($paths !== [] && ! Storage::disk($this->diskName())->delete($paths)) {
            throw new RuntimeException('Unable to delete Gallery media files.');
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
