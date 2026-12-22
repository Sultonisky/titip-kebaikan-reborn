<?php

namespace App\Http\Resources\Campaign;

use App\Models\Campaign;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Campaign */
class CampaignResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var Campaign $campaign */
        $campaign = $this->resource;

        return [
            'id' => $campaign->id,
            'slug' => $campaign->slug,
            'name' => $campaign->name,
            'address' => $campaign->address,
            'description' => $campaign->description,
            'image_url' => $campaign->image_path !== null
                ? Storage::disk(config('media.disk'))->url($campaign->image_path)
                : null,
            'goal' => $campaign->goal,
            'requirements' => $campaign->requirements ?? [],
            'category' => new CategoryResource($this->whenLoaded('category')),
            'status' => $campaign->status(),
            'is_active' => $campaign->is_active,
            'is_featured' => $campaign->is_featured,
            'expires_at' => $campaign->expires_at?->toDateString(),
            'completion_reason' => $campaign->completion_reason?->value,
            'completed_at' => $campaign->completed_at,
            'financials' => [
                'target_amount' => $campaign->financial?->target_amount ?? '0.00',
                'collected_amount' => null,
                'disbursed_amount' => $this->formatAmount($campaign->disbursed_amount),
                'operational_amount' => $this->formatAmount($campaign->operational_amount),
                'volunteer_amount' => $this->formatAmount($campaign->volunteer_amount),
            ],
            'created_at' => $campaign->created_at,
            'updated_at' => $campaign->updated_at,
        ];
    }

    private function formatAmount(mixed $amount): string
    {
        $value = (string) ($amount ?? '0');
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');

        return $whole.'.'.str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
