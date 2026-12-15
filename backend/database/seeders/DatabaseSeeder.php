<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Demo data only: fictional Sample… identities. Do not import real donors
     * or application users. Refuse production unless an explicit bootstrap exception
     * is documented in AGENTS.md.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('DatabaseSeeder refused: demo seeders must not run in production.');
        }

        $this->call(RolePermissionSeeder::class);
        $this->call(CategorySeeder::class);

        $password = config('app.sample_super_admin_password');
        if (! is_string($password) || $password === '') {
            throw new \RuntimeException('TST_SUPER_ADMIN_PASSWORD is required for demo database seeding.');
        }

        $superAdmin = User::factory()->create([
            'name' => 'Sample User',
            'email' => 'user.test@example.com',
            'password' => $password,
        ]);
        $superAdmin->syncRoles([UserRole::SUPER_ADMIN->value]);
    }
}
