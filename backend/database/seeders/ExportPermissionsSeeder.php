<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ExportPermissionsSeeder extends Seeder
{
    /**
     * Seed export permissions for donations and donors.
     *
     * Run this seeder to add export permissions:
     * php artisan db:seed --class=ExportPermissionsSeeder
     */
    public function run(): void
    {
        // Create export permissions
        $donationsExport = Permission::firstOrCreate(['name' => 'donations.export']);
        $donorsExport = Permission::firstOrCreate(['name' => 'donors.export']);

        // Assign to Super Admin role if it exists
        $superAdmin = Role::where('name', 'Super Admin')->first();
        if ($superAdmin) {
            $superAdmin->givePermissionTo([$donationsExport, $donorsExport]);
            $this->command->info('✓ Export permissions assigned to Super Admin role');
        }

        // Assign to Admin role if it exists
        $admin = Role::where('name', 'Admin')->first();
        if ($admin) {
            $admin->givePermissionTo([$donationsExport, $donorsExport]);
            $this->command->info('✓ Export permissions assigned to Admin role');
        }

        $this->command->info('✓ Export permissions created successfully');
    }
}
