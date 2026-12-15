<?php

namespace App\Http\Resources\User;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        /** @var User $user */
        $user = $this->resource;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->roleName(),
            'roles' => $user->getRoleNames()->values(),
            'status' => $user->is_active ? 'active' : 'inactive',
            'is_active' => $user->is_active,
            'direct_permissions' => $user->getDirectPermissions()->pluck('name')->values(),
            'permissions' => $user->permissionNames(),
            'created_at' => $user->created_at,
        ];
    }
}
