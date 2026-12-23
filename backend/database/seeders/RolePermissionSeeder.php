<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            'users.restore',
            'users.permissions.view',
            'users.permissions.update',
            'campaigns.view',
            'campaigns.create',
            'campaigns.update',
            'campaigns.delete',
            'campaigns.restore',
            'campaigns.reactivate',
            'campaigns.feature',
            'campaigns.ledger.view',
            'campaigns.ledger.create',
            'kotak_amal.view',
            'kotak_amal.create',
            'kotak_amal.update',
            'kotak_amal.delete',
            'kotak_amal.restore',
            'donations.view',
            'donors.view',
            'galleries.view',
            'galleries.create',
            'galleries.update',
            'galleries.delete',
            'galleries.restore',
            'sponsorships.view',
            'sponsorships.create',
            'sponsorships.update',
            'sponsorships.update_status',
            'audit_logs.view',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (UserRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
