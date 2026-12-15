<?php

namespace App\Http\Resources\Donation;

use App\Models\Donation;
use App\Models\Donor;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Donor */
class DonorResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'donations_count' => $this->whenCounted('donations'),
            'stats' => $this->when(
                array_key_exists('completed_donations_count', $this->resource->getAttributes()),
                fn (): array => $this->statsPayload(),
            ),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }

    /** @return array<string, mixed> */
    private function statsPayload(): array
    {
        return [
            'donations_count' => (int) ($this->donations_count ?? 0),
            'completed_donations_count' => (int) ($this->completed_donations_count ?? 0),
            'one_time_donations_count' => (int) ($this->one_time_donations_count ?? 0),
            'monthly_donations_count' => (int) ($this->monthly_donations_count ?? 0),
            'completed_amount_total' => number_format((float) ($this->completed_amount_total ?? 0), 2, '.', ''),
            'has_monthly' => (int) ($this->monthly_donations_count ?? 0) > 0,
            'last_donation' => $this->lastDonationPayload(),
            'top_campaign' => $this->resource->getAttribute('top_campaign'),
        ];
    }

    /** @return array<string, mixed>|null */
    private function lastDonationPayload(): ?array
    {
        if (! $this->relationLoaded('latestDonation')) {
            return null;
        }

        /** @var Donation|null $donation */
        $donation = $this->latestDonation;

        if ($donation === null) {
            return null;
        }

        return [
            'id' => $donation->id,
            'order_id' => $donation->order_id,
            'amount' => (string) $donation->amount,
            'type' => $donation->type->value,
            'status' => $donation->status->value,
            'created_at' => $donation->created_at,
            'campaign' => $donation->relationLoaded('campaign') && $donation->campaign !== null
                ? [
                    'id' => $donation->campaign->id,
                    'name' => $donation->campaign->name,
                    'slug' => $donation->campaign->slug,
                ]
                : null,
        ];
    }
}
