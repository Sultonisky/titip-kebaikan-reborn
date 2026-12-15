<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Sanctum stateful session/CSRF stack (same as first-party Nuxt).
        $this->withHeader('Origin', 'http://localhost:3000');
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_user_can_login_and_read_session(): void
    {
        $user = User::factory()->create([
            'email' => 'sample.user@example.com',
            'password' => 'password123',
        ]);
        $user->syncRoles([UserRole::USER->value]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'sample.user@example.com',
            'password' => 'password123',
        ]);

        $login->assertOk()
            ->assertJsonPath('data.email', 'sample.user@example.com')
            ->assertJsonPath('data.roles.0', 'user');

        $this->getJson('/api/v1/auth/user')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'notfound@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_inactive_user_cannot_sign_in_or_use_authenticated_routes(): void
    {
        $user = User::factory()->inactive()->create([
            'email' => 'sample.inactive@example.com',
            'password' => 'password123',
        ]);
        $user->syncRoles([UserRole::USER->value]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'sample.inactive@example.com',
            'password' => 'password123',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->actingAs($user)
            ->getJson('/api/v1/auth/user')
            ->assertForbidden()
            ->assertJsonPath('message', 'Akun ini tidak aktif.');
    }

    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();
        $user->syncRoles([UserRole::USER->value]);

        $this->actingAs($user)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertGuest('web');
    }
}
