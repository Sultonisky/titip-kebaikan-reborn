<?php

namespace App\Actions\Campaign;

use App\Models\Campaign;
use App\Models\CampaignLedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReverseCampaignLedgerEntry
{
    public function execute(
        Campaign $campaign,
        CampaignLedgerEntry $entry,
        User $actor,
        string $description,
    ): CampaignLedgerEntry {
        return DB::transaction(function () use ($campaign, $entry, $actor, $description): CampaignLedgerEntry {
            $original = $campaign->ledgerEntries()
                ->lockForUpdate()
                ->findOrFail($entry->getKey());

            if ($original->reversal_of_id !== null) {
                throw ValidationException::withMessages([
                    'entry' => 'Entri pembalik tidak dapat dibalik kembali.',
                ]);
            }

            if ($original->reversals()->exists()) {
                throw ValidationException::withMessages([
                    'entry' => 'Entri ledger ini sudah dibalik.',
                ]);
            }

            return $campaign->ledgerEntries()->create([
                'created_by' => $actor->id,
                'entry_type' => $original->entry_type,
                'amount' => '-'.ltrim((string) $original->amount, '-'),
                'description' => $description,
                'reversal_of_id' => $original->id,
            ]);
        });
    }
}
