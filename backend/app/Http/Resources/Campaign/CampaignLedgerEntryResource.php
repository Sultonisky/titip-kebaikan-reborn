<?php

namespace App\Http\Resources\Campaign;

use App\Models\CampaignLedgerEntry;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CampaignLedgerEntry */
class CampaignLedgerEntryResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var CampaignLedgerEntry $entry */
        $entry = $this->resource;

        return [
            'id' => $entry->id,
            'campaign_id' => $entry->campaign_id,
            'entry_type' => $entry->entry_type->value,
            'amount' => $entry->amount,
            'description' => $entry->description,
            'created_by' => $entry->created_by,
            'creator' => $this->whenLoaded('creator', fn (): array => [
                'id' => $entry->creator->id,
                'name' => $entry->creator->name,
            ]),
            'reversal_of_id' => $entry->reversal_of_id,
            'is_reversed' => (bool) ($entry->reversals_count ?? 0),
            'created_at' => $entry->created_at,
        ];
    }
}
