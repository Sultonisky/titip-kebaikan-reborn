<?php

namespace App\Http\Resources\Gallery;

use App\Http\Resources\Campaign\CategoryResource;
use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Gallery */
class GalleryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'date' => $this->date?->toDateString(),
            'type' => $this->type,
            'video_url' => $this->video_url,
            'description' => $this->description,
            'status' => $this->is_active ? 'active' : 'inactive',
            'is_active' => $this->is_active,
            'cover_url' => Storage::disk(config('media.disk'))->url($this->cover_path),
            'category' => new CategoryResource($this->whenLoaded('category')),
            'items_count' => $this->whenCounted('items'),
            'items' => GalleryItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
