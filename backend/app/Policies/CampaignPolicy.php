<?php

namespace App\Policies;

use App\Models\Campaign;
use App\Models\User;

class CampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('campaigns.view');
    }

    public function view(User $user, Campaign $campaign): bool
    {
        return ! $this->isKotakAmal($campaign) && $user->can('campaigns.view');
    }

    public function create(User $user): bool
    {
        return $user->can('campaigns.create');
    }

    public function update(User $user, Campaign $campaign): bool
    {
        return ! $this->isKotakAmal($campaign) && $user->can('campaigns.update');
    }

    public function delete(User $user, Campaign $campaign): bool
    {
        return ! $this->isKotakAmal($campaign) && $user->can('campaigns.delete');
    }

    public function restore(User $user, Campaign $campaign): bool
    {
        return ! $this->isKotakAmal($campaign) && $user->can('campaigns.restore');
    }

    public function reactivate(User $user, Campaign $campaign): bool
    {
        return ! $this->isKotakAmal($campaign) && $user->can('campaigns.reactivate');
    }

    public function feature(User $user, Campaign $campaign): bool
    {
        return ! $this->isKotakAmal($campaign) && $user->can('campaigns.feature');
    }

    public function viewLedger(User $user, Campaign $campaign): bool
    {
        return ! $this->isKotakAmal($campaign) && $user->can('campaigns.ledger.view');
    }

    public function createLedgerEntry(User $user, Campaign $campaign): bool
    {
        return ! $this->isKotakAmal($campaign) && $user->can('campaigns.ledger.create');
    }

    private function isKotakAmal(Campaign $campaign): bool
    {
        return $campaign->category()->where('slug', 'kotak_amal')->exists();
    }
}
