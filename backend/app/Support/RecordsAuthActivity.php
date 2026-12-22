<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

final class RecordsAuthActivity
{
    public static function loginSucceeded(User $user, Request $request): void
    {
        activity('auth')
            ->causedBy($user)
            ->withProperties([
                'email' => $user->email,
                'ip' => $request->ip(),
            ])
            ->event('login.succeeded')
            ->log('Login berhasil');
    }

    public static function loginFailed(Request $request): void
    {
        $email = $request->input('email');

        activity('auth')
            ->withProperties([
                'email' => is_string($email) ? $email : null,
                'ip' => $request->ip(),
            ])
            ->event('login.failed')
            ->log('Login gagal');
    }

    public static function logout(User $user, Request $request): void
    {
        activity('auth')
            ->causedBy($user)
            ->withProperties([
                'email' => $user->email,
                'ip' => $request->ip(),
            ])
            ->event('logout')
            ->log('Logout');
    }
}
