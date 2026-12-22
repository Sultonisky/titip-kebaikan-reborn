<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withHeader('Origin', 'http://localhost:3000');
        $this->seed(RolePermissionSeeder::class);
    }

    private function viewer(): User
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::ADMIN->value]);
        $user->givePermissionTo('audit_logs.view');

        return $user;
    }

    public function test_unauthenticated_cannot_list_audit_logs(): void
    {
        $this->getJson('/api/v1/audit-logs')->assertUnauthorized();
    }

    public function test_user_without_permission_cannot_list_audit_logs(): void
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::USER->value]);

        $this->actingAs($user)
            ->getJson('/api/v1/audit-logs')
            ->assertForbidden();
    }

    public function test_authorized_user_can_list_audit_logs(): void
    {
        $viewer = $this->viewer();

        activity('auth')
            ->withProperties(['email' => 'sample.actor@example.com'])
            ->event('login.failed')
            ->log('Login gagal');

        $this->actingAs($viewer)
            ->getJson('/api/v1/audit-logs')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'log_name',
                    'event',
                    'description',
                    'action',
                    'causer',
                    'subject_type',
                    'subject_id',
                    'changes',
                    'properties',
                    'created_at',
                ]],
                'meta',
            ])
            ->assertJsonPath('data.0.action', 'auth.login.failed');
    }

    public function test_audit_logs_can_be_filtered_by_log_name_and_event(): void
    {
        activity('auth')->event('login.failed')->log('Login gagal');
        activity('users')->event('updated')->log('updated');

        $this->actingAs($this->viewer())
            ->getJson('/api/v1/audit-logs?log_name=auth&event=login.failed')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.log_name', 'auth');
    }

    public function test_login_and_logout_write_auth_activities(): void
    {
        $user = User::factory()->create([
            'email' => 'sample.audit@example.com',
            'password' => 'password123',
        ]);
        $user->syncRoles([UserRole::USER->value]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'wrong@example.com',
            'password' => 'bad',
        ])->assertUnprocessable();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'auth',
            'event' => 'login.failed',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'sample.audit@example.com',
            'password' => 'password123',
        ])->assertOk();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'auth',
            'event' => 'login.succeeded',
            'causer_id' => $user->id,
        ]);

        $this->postJson('/api/v1/auth/logout')->assertOk();

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'auth',
            'event' => 'logout',
            'causer_id' => $user->id,
        ]);
    }

    public function test_user_update_logs_model_activity_without_password(): void
    {
        $actor = User::factory()->create();
        $actor->syncRoles([UserRole::SUPER_ADMIN->value]);

        $target = User::factory()->create([
            'name' => 'Sample Before',
            'email' => 'sample.before@example.com',
            'password' => 'password123',
        ]);
        $target->syncRoles([UserRole::USER->value]);

        $this->actingAs($actor)
            ->putJson('/api/v1/users/'.$target->id, [
                'name' => 'Sample After',
                'email' => 'sample.after@example.com',
                'role' => UserRole::USER->value,
                'password' => 'new-password-456',
            ])
            ->assertOk();

        $activity = Activity::query()
            ->where('log_name', 'users')
            ->where('subject_id', $target->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($activity);
        $changes = $activity->attribute_changes?->toArray() ?? [];
        $attributes = $changes['attributes'] ?? [];
        $this->assertArrayHasKey('name', $attributes);
        $this->assertArrayNotHasKey('password', $attributes);
    }

    public function test_events_and_log_names_endpoints(): void
    {
        activity('auth')->event('login.failed')->log('Login gagal');
        activity('users')->event('updated')->log('updated');

        $this->actingAs($this->viewer())
            ->getJson('/api/v1/audit-logs/log-names')
            ->assertOk()
            ->assertJsonFragment(['auth'])
            ->assertJsonFragment(['users']);

        $this->getJson('/api/v1/audit-logs/events?log_name=auth')
            ->assertOk()
            ->assertJsonPath('data.0', 'login.failed');
    }

    public function test_audit_log_sort_rejects_unknown_keys(): void
    {
        $this->actingAs($this->viewer())
            ->getJson('/api/v1/audit-logs?sort_by=password&sort_direction=sideways')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sort_by', 'sort_direction']);
    }
}
