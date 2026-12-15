<?php

namespace App\Policies;

use App\Models\Donation;
use App\Models\User;

class DonationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('donations.view');
    }

    public function view(User $user, Donation $donation): bool
    {
        return $user->can('donations.view');
    }

    public function export(User $user): bool
    {
        return $user->can('donations.export');
    }
}
