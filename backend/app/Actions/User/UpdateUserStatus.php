<?php

namespace App\Actions\User;

use App\Enums\UserRole;
use App\Models\User;

class UpdateUserStatus
{
    public function execute(User $actor, User $user, bool $isActive): User
    {
        abort_unless(! $actor->is($user), 403, 'Anda tidak dapat mengubah status akun sendiri.');

        abort_unless(
            ! $user->hasRole(UserRole::SUPER_ADMIN->value)
                || $actor->hasRole(UserRole::SUPER_ADMIN->value),
            403,
            'Hanya Super Admin yang dapat mengubah status Super Admin.',
        );

        $user->update(['is_active' => $isActive]);

        return $user->refresh()->load(['roles', 'permissions']);
    }
}
