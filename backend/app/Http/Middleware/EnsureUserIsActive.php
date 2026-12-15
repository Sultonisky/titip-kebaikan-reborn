<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            // Re-read so mid-session deactivation takes effect immediately.
            $user->refresh();
            abort_unless($user->is_active, 403, 'Akun ini tidak aktif.');
        }

        return $next($request);
    }
}
