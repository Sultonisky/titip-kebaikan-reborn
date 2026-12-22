<?php

namespace App\Actions\Gallery;

use App\Models\Gallery;

class RestoreGallery
{
    public function execute(Gallery $gallery): Gallery
    {
        $gallery->restore();

        return $gallery->refresh();
    }
}
