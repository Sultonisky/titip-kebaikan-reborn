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

    public function test_users_can_be_searched_by_name_or_email(): void
    {
        $actor = $this->createSuperAdmin();
        $nameMatch = User::factory()->create([
            'name' => 'Sample Searchable Name',
            'email' => 'sample.name@example.com',
        ]);
        $nameMatch->syncRoles([UserRole::USER->value]);

        $emailMatch = User::factory()->create([
            'name' => 'Sample Contact',
            'email' => 'sample.lookup-target@example.com',
        ]);
        $emailMatch->syncRoles([UserRole::USER->value]);

        $other = User::factory()->create([
            'name' => 'Sample Other',
            'email' => 'sample.other@example.com',
        ]);
        $other->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->getJson('/api/v1/users?search=searchable')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $nameMatch->id);

        $this->getJson('/api/v1/users?search=lookup-target')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $emailMatch->id);
    }

    public function test_user_search_is_applied_before_pagination(): void
    {
        $actor = $this->createSuperAdmin();

        foreach (User::factory()->count(25)->create() as $user) {
            $user->syncRoles([UserRole::USER->value]);
        }

        $match = User::factory()->create([
            'name' => 'Zulu Searchable Sample',
            'email' => 'sample.searchable@example.com',
        ]);
        $match->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->getJson('/api/v1/users?search=Searchable&page=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_users_can_be_sorted_by_email(): void
    {
        $actor = $this->createSuperAdmin();

        $zeta = User::factory()->create([
            'name' => 'Sample Sort Zeta',
            'email' => 'sample.sort.zeta@example.com',
        ]);
        $zeta->syncRoles([UserRole::USER->value]);

        $alpha = User::factory()->create([
            'name' => 'Sample Sort Alpha',
            'email' => 'sample.sort.alpha@example.com',
        ]);
        $alpha->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->getJson('/api/v1/users?search=sample.sort&sort_by=email&sort_direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.email', 'sample.sort.alpha@example.com');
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

    public function test_permission_catalog_includes_gallery_permissions(): void
    {
        Sanctum::actingAs($this->createSuperAdmin());
        $target = User::factory()->create();
        $target->syncRoles([UserRole::USER->value]);

        $permissions = $this->getJson('/api/v1/users/'.$target->id.'/permissions')
            ->assertOk()
            ->json('permissions');

        foreach ([
            'galleries.view',
            'galleries.create',
            'galleries.update',
            'galleries.update_status',
        ] as $permission) {
            $this->assertContains($permission, $permissions);
        }
    }

    public function test_permission_targets_exclude_super_admin_accounts(): void
    {
        $actor = $this->createSuperAdmin();
        $admin = User::factory()->create(['name' => 'Sample Admin Target']);
        $admin->syncRoles([UserRole::ADMIN->value]);
        $user = User::factory()->create(['name' => 'Sample User Target']);
        $user->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->getJson('/api/v1/users/permission-targets')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $admin->id)
            ->assertJsonPath('data.0.role', UserRole::ADMIN->value)
            ->assertJsonPath('data.1.id', $user->id)
            ->assertJsonPath('data.1.role', UserRole::USER->value);
    }

    public function test_permission_targets_require_view_permission(): void
    {
        Sanctum::actingAs($this->createAdminWithPermission('users.view'));

        $this->getJson('/api/v1/users/permission-targets')
            ->assertForbidden();
    }

    public function test_super_admin_cannot_be_a_permission_assignment_target(): void
    {
        Sanctum::actingAs($this->createSuperAdmin());
        $target = $this->createSuperAdmin();

        $this->getJson('/api/v1/users/'.$target->id.'/permissions')
            ->assertNotFound();

        $this->putJson('/api/v1/users/'.$target->id.'/permissions', [
            'permissions' => ['users.view'],
        ])->assertNotFound();
    }

    public function test_user_delete_and_restore_routes_are_not_available(): void
    {
        $actor = $this->createSuperAdmin();
        $target = User::factory()->create();
        $target->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->deleteJson('/api/v1/users/'.$target->id)
            ->assertStatus(405);

        $this->postJson('/api/v1/users/'.$target->id.'/restore')
            ->assertNotFound();
    }

    public function test_admin_can_deactivate_and_activate_user(): void
    {
        $actor = $this->createAdminWithPermission('users.update_status');
        $target = User::factory()->create(['is_active' => true]);
        $target->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->patchJson('/api/v1/users/'.$target->id.'/status', [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($target->fresh()->is_active);

        $this->patchJson('/api/v1/users/'.$target->id.'/status', [
            'is_active' => true,
        ])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.is_active', true);
    }

    public function test_update_permission_does_not_grant_account_status_toggle(): void
    {
        $actor = $this->createAdminWithPermission('users.update');
        $target = User::factory()->create(['is_active' => true]);
        $target->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->patchJson('/api/v1/users/'.$target->id.'/status', [
            'is_active' => false,
        ])->assertForbidden();
    }

    public function test_update_status_permission_does_not_grant_user_data_update(): void
    {
        $actor = $this->createAdminWithPermission('users.update_status');
        $target = User::factory()->create(['name' => 'Old Name']);
        $target->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->putJson('/api/v1/users/'.$target->id, [
            'name' => 'New Name',
            'email' => $target->email,
            'role' => 'user',
        ])->assertForbidden();
    }

    public function test_user_cannot_change_own_account_status(): void
    {
        $actor = $this->createAdminWithPermission('users.update_status');

        Sanctum::actingAs($actor);

        $this->patchJson('/api/v1/users/'.$actor->id.'/status', [
            'is_active' => false,
        ])->assertForbidden();
    }

    public function test_users_can_be_filtered_by_active_status(): void
    {
        $actor = $this->createSuperAdmin();

        $active = User::factory()->create([
            'name' => 'Sample Active User',
            'is_active' => true,
        ]);
        $active->syncRoles([UserRole::USER->value]);

        $inactive = User::factory()->inactive()->create([
            'name' => 'Sample Inactive User',
        ]);
        $inactive->syncRoles([UserRole::USER->value]);

        Sanctum::actingAs($actor);

        $this->getJson('/api/v1/users?is_active=1&search=Sample')
            ->assertOk()
            ->assertJsonFragment(['id' => $active->id])
            ->assertJsonMissing(['id' => $inactive->id]);

        $this->getJson('/api/v1/users?is_active=0&search=Sample')
            ->assertOk()
            ->assertJsonFragment(['id' => $inactive->id])
            ->assertJsonMissing(['id' => $active->id]);
    }
}
