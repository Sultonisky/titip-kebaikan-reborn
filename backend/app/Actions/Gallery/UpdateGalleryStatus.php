<?php

namespace App\Actions\Gallery;

use App\Models\Gallery;

class UpdateGalleryStatus
{
    public function execute(Gallery $gallery, bool $isActive): Gallery
    {
        $gallery->update(['is_active' => $isActive]);

        return $gallery->refresh();
    }
}
