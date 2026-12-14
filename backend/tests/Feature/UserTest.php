<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function createSuperAdmin(): User
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::SUPER_ADMIN->value]);

        return $user;
    }

    private function createAdminWithPermission(string $permission): User
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::ADMIN->value]);
        $user->givePermissionTo($permission);

        return $user;
    }

    public function test_super_admin_can_create_user_and_assign_direct_permissions(): void
    {
        Sanctum::actingAs($this->createSuperAdmin());

        $this->postJson('/api/v1/users', [
            'name' => 'Sample Admin',
            'email' => 'sample.admin@example.com',
            'password' => 'password123',
            'role' => 'admin',
            'permissions' => ['users.view', 'users.update'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.email', 'sample.admin@example.com')
            ->assertJsonPath('data.role', 'admin');

        $created = User::where('email', 'sample.admin@example.com')->firstOrFail();
        $this->assertTrue($created->hasDirectPermission('users.view'));
        $this->assertTrue($created->hasDirectPermission('users.update'));
    }

    public function test_admin_without_permission_is_forbidden(): void
    {
        Sanctum::actingAs($this->createAdminWithPermission('users.view'));

        $this->postJson('/api/v1/users', [
            'name' => 'Sample User',
            'email' => 'sample.user@example.com',
            'password' => 'password123',
            'role' => 'user',
        ])
            ->assertForbidden();
    }

    public function test_admin_with_permission_can_update_user(): void
    {
        $actor = $this->createAdminWithPermission('users.update');
        $target = User::factory()->create(['name' => 'Old Name']);
        $target->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->putJson('/api/v1/users/'.$target->id, [
            'name' => 'New Name',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name');
    }

    public function test_permissions_can_be_updated_per_user(): void
    {
        $actor = $this->createSuperAdmin();
        $target = User::factory()->create();
        $target->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->putJson('/api/v1/users/'.$target->id.'/permissions', [
            'permissions' => ['users.view', 'users.permissions.view'],
        ])
            ->assertOk();

        $this->assertTrue($target->fresh()->hasDirectPermission('users.view'));
        $this->assertTrue($target->fresh()->hasDirectPermission('users.permissions.view'));
    }

    public function test_user_can_be_soft_deleted_and_restored_without_force_delete(): void
    {
        $actor = $this->createSuperAdmin();
        $target = User::factory()->create();
        $target->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->deleteJson('/api/v1/users/'.$target->id)
            ->assertOk();

        $this->assertSoftDeleted('users', ['id' => $target->id]);

        $this->postJson('/api/v1/users/'.$target->id.'/restore')
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'deleted_at' => null,
        ]);
    }
}
