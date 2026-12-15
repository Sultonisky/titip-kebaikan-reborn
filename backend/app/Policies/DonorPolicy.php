<?php

namespace App\Policies;

use App\Models\Donor;
use App\Models\User;

class DonorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('donors.view');
    }

    public function view(User $user, Donor $donor): bool
    {
        return $user->can('donors.view');
    }

    public function export(User $user): bool
    {
        return $user->can('donors.export');
    }
}
