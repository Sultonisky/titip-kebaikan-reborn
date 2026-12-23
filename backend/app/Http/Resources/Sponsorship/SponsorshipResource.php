<?php

namespace App\Http\Resources\Sponsorship;

use App\Models\Sponsorship;
use App\Services\Media\SponsorshipImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Sponsorship */
class SponsorshipResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $imageStorage = app(SponsorshipImageStorage::class);

        return [
            'id' => $this->id,
            'title' => $this->title,
            'phone' => $this->phone,
            'image_url' => $this->image_path !== null ? $imageStorage->url($this->image_path) : null,
            'is_active' => $this->is_active,
            'status' => $this->is_active ? 'active' : 'inactive',
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
