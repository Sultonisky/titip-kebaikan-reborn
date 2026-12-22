<?php

namespace App\Actions\Gallery;

use App\Models\Gallery;
use App\Services\Media\GalleryFileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class UpdateGallery
{
    public function __construct(private readonly GalleryFileStorage $fileStorage) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function execute(Gallery $gallery, array $validated): Gallery
    {
        $cover = $validated['image'] ?? null;
        if ($cover !== null && ! $cover instanceof UploadedFile) {
            throw new InvalidArgumentException('Gallery cover must be an image file.');
        }

        $itemImages = $validated['items'] ?? [];
        unset($validated['image'], $validated['items']);

        $oldCoverPath = $gallery->cover_path;
        $newCoverPath = null;
        $storedPaths = [];
        $completed = false;

        try {
            if ($cover instanceof UploadedFile) {
                $newCoverPath = $this->fileStorage->store($cover);
                $storedPaths[] = $newCoverPath;
            }

            $itemPaths = [];
            foreach ($itemImages as $itemImage) {
                if (! $itemImage instanceof UploadedFile) {
                    throw new InvalidArgumentException('Gallery item uploads must be image files.');
                }

                $itemPath = $this->fileStorage->store($itemImage);
                $storedPaths[] = $itemPath;
                $itemPaths[] = $itemPath;
            }

            if ($gallery->title !== $validated['title']) {
                $validated['slug'] = $this->uniqueSlug($validated['title'], $gallery->id);
            }
            if ($newCoverPath !== null) {
                $validated['cover_path'] = $newCoverPath;
            }
            if ($validated['type'] !== 'video') {
                $validated['video_url'] = null;
            }

            $updatedGallery = DB::transaction(function () use ($gallery, $validated, $itemPaths): Gallery {
                $gallery->update($validated);
                $sortOrder = (int) ($gallery->items()->max('sort_order') ?? -1) + 1;

                foreach ($itemPaths as $offset => $filePath) {
                    $gallery->items()->create([
                        'file_path' => $filePath,
                        'sort_order' => $sortOrder + $offset,
                    ]);
                }

                return $gallery->refresh();
            });

            $completed = true;
        } finally {
            if (! $completed) {
                $this->fileStorage->delete($storedPaths);
            }
        }

        if ($newCoverPath !== null) {
            $this->fileStorage->delete([$oldCoverPath]);
        }

        return $updatedGallery;
    }

    private function uniqueSlug(string $title, int $exceptId): string
    {
        $base = Str::slug($title) ?: 'gallery';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (Gallery::withTrashed()
            ->where('slug', $slug)
            ->where('id', '!=', $exceptId)
            ->exists());

        return $slug;
    }
}
