<?php

namespace App\Actions\User;

use App\Models\User;

class UpdateUser
{
    public function execute(User $user, array $validated): User
    {
        if (array_key_exists('password', $validated) && empty($validated['password'])) {
            unset($validated['password']);
        }

        if (isset($validated['role'])) {
            $role = $validated['role'];
            unset($validated['role']);
            $user->syncRoles([$role]);
        }

        $user->update($validated);

        return $user->fresh();
    }
}
