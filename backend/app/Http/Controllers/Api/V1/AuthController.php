<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\AuthenticateUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\UserSessionResource;
use App\Models\User;
use App\Support\RecordsAuthActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request, AuthenticateUser $action): UserSessionResource
    {
        $user = $action->execute(
            $request->safe()->only(['email', 'password']),
            $request->boolean('remember'),
        );

        if (! $user) {
            RecordsAuthActivity::loginFailed($request);

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
        }

        $request->session()->regenerate();
        RecordsAuthActivity::loginSucceeded($user, $request);

        return new UserSessionResource($user);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            RecordsAuthActivity::logout($user, $request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }
}
