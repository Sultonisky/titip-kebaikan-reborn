<?php

namespace App\Http\Resources\Donation;

use App\Http\Resources\Campaign\CampaignResource;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Donation */
class DonationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'no_ref' => $this->no_ref,
            'amount' => $this->amount,
            'type' => $this->type->value,
            'message' => $this->message,
            'status' => $this->status->value,
            'is_anonymous' => $this->is_anonymous,
            'agreement_accepted' => $this->agreement_accepted,
            'agreement_accepted_at' => $this->agreement_accepted_at,
            'campaign' => new CampaignResource($this->whenLoaded('campaign')),
            'donor' => $this->when(
                $this->relationLoaded('donor'),
                fn () => $this->donor ? new DonorResource($this->donor) : null,
            ),
            'payment_detail' => new PaymentDetailResource($this->whenLoaded('paymentDetail')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
