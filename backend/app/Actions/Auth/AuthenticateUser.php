<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class AuthenticateUser
{
    public function execute(array $credentials, bool $remember = false): ?User
    {
        if (! Auth::guard('web')->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $remember)) {
            return null;
        }

        return User::query()->where('email', $credentials['email'])->first();
    }
}
