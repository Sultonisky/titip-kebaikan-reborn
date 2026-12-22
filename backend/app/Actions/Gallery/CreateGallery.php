<?php

namespace App\Actions\Gallery;

use App\Models\Gallery;
use App\Services\Media\GalleryFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CreateGallery
{
    public function __construct(private readonly GalleryFileStorage $fileStorage) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(array $validated): Gallery
    {
        $cover = $validated['image'] ?? null;
        if (! $cover instanceof UploadedFile) {
            throw new InvalidArgumentException('A Gallery cover image is required.');
        }

        $itemImages = $validated['items'] ?? [];
        unset($validated['image'], $validated['items']);

        $storedPaths = [];
        $completed = false;

        try {
            $coverPath = $this->fileStorage->store($cover);
            $storedPaths[] = $coverPath;

            $itemPaths = [];
            foreach ($itemImages as $itemImage) {
                if (! $itemImage instanceof UploadedFile) {
                    throw new InvalidArgumentException('Gallery item uploads must be image files.');
                }

                $itemPath = $this->fileStorage->store($itemImage);
                $storedPaths[] = $itemPath;
                $itemPaths[] = $itemPath;
            }

            $validated['slug'] = $this->uniqueSlug($validated['title']);
            $validated['cover_path'] = $coverPath;
            if ($validated['type'] !== 'video') {
                $validated['video_url'] = null;
            }

            $gallery = DB::transaction(function () use ($validated, $itemPaths): Gallery {
                $gallery = Gallery::query()->create($validated);

                foreach ($itemPaths as $sortOrder => $filePath) {
                    $gallery->items()->create([
                        'file_path' => $filePath,
                        'sort_order' => $sortOrder,
                    ]);
                }

                return $gallery;
            });

            $completed = true;

            return $gallery;
        } finally {
            if (! $completed) {
                $this->fileStorage->delete($storedPaths);
            }
        }
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'gallery';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (Gallery::withTrashed()->where('slug', $slug)->exists());

        return $slug;
    }
}
