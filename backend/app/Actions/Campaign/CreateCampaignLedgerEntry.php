<?php

namespace App\Actions\Campaign;

use App\Enums\CampaignLedgerEntryType;
use App\Models\Campaign;
use App\Models\CampaignLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateCampaignLedgerEntry
{
    /** @param array{entry_type: string, amount: string, description: string} $validated */
    public function execute(Campaign $campaign, User $actor, array $validated): CampaignLedgerEntry
    {
        return DB::transaction(fn (): CampaignLedgerEntry => $campaign->ledgerEntries()->create([
            'created_by' => $actor->id,
            'entry_type' => $validated['entry_type'],
            'amount' => $validated['amount'],
            'description' => $validated['description'],
        ]));
    }
}
