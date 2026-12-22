<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\User\CreateUser;
use App\Actions\User\UpdateUser;
use App\Actions\User\UpdateUserStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\IndexUsersRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserPermissionsRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\UpdateUserStatusRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Support\AppliesListSorting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;

class UserController extends Controller
{
    public function index(IndexUsersRequest $request)
    {
        Gate::authorize('users.view');
        $filters = $request->validated();
        $search = trim((string) ($filters['search'] ?? ''));
        $trashed = $request->boolean('trashed');

        $users = User::query()
            ->with(['roles', 'permissions'])
            ->when($trashed, fn ($query) => $query->onlyTrashed())
            ->when(
                ! $trashed && array_key_exists('is_active', $filters),
                fn ($query) => $query->where('is_active', $request->boolean('is_active')),
            )
            ->when($search !== '', static function (Builder $query) use ($search): void {
                $pattern = '%'.$search.'%';

                $query->where(static function (Builder $query) use ($pattern): void {
                    $query->whereLike('name', $pattern)
                        ->orWhereLike('email', $pattern);
                });
            });

        AppliesListSorting::apply($users, $filters, [
            'number' => 'id',
            'name' => 'name',
            'email' => 'email',
            'created_at' => 'created_at',
            'status' => 'is_active',
        ], 'number', 'asc');

        $users = $users->paginate(25);

        return UserResource::collection($users);
    }

    public function permissionTargets(): JsonResponse
    {
        Gate::authorize('users.permissions.view');

        $users = User::query()
            ->whereDoesntHave('roles', static fn (Builder $query) => $query->where('name', UserRole::SUPER_ADMIN->value))
            ->with('roles')
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(static fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->roleName(),
            ]);

        return response()->json(['data' => $users]);
    }

    public function store(StoreUserRequest $request, CreateUser $action): JsonResponse
    {
        Gate::authorize('users.create');

        return (new UserResource($action->execute($request->validated())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(User $user): UserResource
    {
        Gate::authorize('users.view');

        return new UserResource($user->load(['roles', 'permissions']));
    }

    public function update(UpdateUserRequest $request, User $user, UpdateUser $action): UserResource
    {
        Gate::authorize('users.update');

        return new UserResource($action->execute($user, $request->validated())->load(['roles', 'permissions']));
    }

    public function updateStatus(
        UpdateUserStatusRequest $request,
        User $user,
        UpdateUserStatus $action,
    ): UserResource {
        Gate::authorize('users.update');

        return new UserResource(
            $action->execute($request->user(), $user, $request->boolean('is_active')),
        );
    }

    public function destroy(User $user): JsonResponse
    {
        Gate::authorize('users.delete');
        $user->delete();

        return response()->json(['ok' => true]);
    }

    public function restore(int $id): UserResource
    {
        Gate::authorize('users.restore');
        $user = User::onlyTrashed()->findOrFail($id);
        $user->restore();

        return new UserResource($user->load(['roles', 'permissions']));
    }

    public function permissions(User $user): JsonResponse
    {
        Gate::authorize('users.permissions.view');
        abort_if($user->hasRole(UserRole::SUPER_ADMIN->value), 404);

        return response()->json([
            'direct_permissions' => $user->getDirectPermissions()->pluck('name')->values(),
            'permissions' => Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->pluck('name')
                ->values(),
        ]);
    }

    public function updatePermissions(
        UpdateUserPermissionsRequest $request,
        User $user,
    ): UserResource {
        Gate::authorize('users.permissions.update');
        abort_if($user->hasRole(UserRole::SUPER_ADMIN->value), 404);

        $permissions = $request->validated('permissions');
        $user->syncPermissions($permissions);

        activity('users')
            ->causedBy($request->user())
            ->performedOn($user)
            ->withProperties([
                'permissions' => $permissions,
            ])
            ->event('permissions.updated')
            ->log('Hak akses pengguna diperbarui');

        return new UserResource($user->fresh()->load(['roles', 'permissions']));
    }
}
