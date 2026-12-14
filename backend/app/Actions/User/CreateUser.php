<?php

namespace App\Actions\User;

use App\Models\User;

class CreateUser
{
    public function execute(array $validated): User
    {
        $permissions = $validated['permissions'] ?? [];
        unset($validated['permissions']);

        $user = User::query()->create($validated);
        $user->syncRoles([$validated['role']]);
        $user->syncPermissions($permissions);

        return $user->fresh();
    }
}
