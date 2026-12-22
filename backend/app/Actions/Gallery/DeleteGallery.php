<?php

namespace App\Actions\Gallery;

use App\Models\Gallery;

class DeleteGallery
{
    public function execute(Gallery $gallery): void
    {
        $gallery->delete();
    }
}
