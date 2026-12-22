<?php

namespace App\Actions\Gallery;

use App\Models\GalleryItem;
use App\Services\Media\GalleryFileStorage;

class DeleteGalleryItem
{
    public function __construct(private readonly GalleryFileStorage $fileStorage) {}

    public function execute(GalleryItem $item): void
    {
        $this->fileStorage->delete([$item->file_path]);
        $item->delete();
    }
}
