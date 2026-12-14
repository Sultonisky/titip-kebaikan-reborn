<?php

namespace Database\Seeders;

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
     * or operators. Refuse production unless an explicit bootstrap exception
     * is documented in AGENTS.md.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('DatabaseSeeder refused: demo seeders must not run in production.');
        }

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Sample User',
            'email' => 'user.test@example.com',
        ]);
    }
}
