<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthenticateUser
{
    public function execute(array $credentials, bool $remember = false): ?User
    {
        // Credentials must match and the account must be active (sibling Sanctum pattern).
        if (! Auth::guard('web')->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $remember)) {
            return null;
        }

        return User::query()->where('email', $credentials['email'])->first();
    }
}
