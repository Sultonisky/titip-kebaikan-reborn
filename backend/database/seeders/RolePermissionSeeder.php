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
            'users.update_status',
            'users.permissions.view',
            'users.permissions.update',
            'campaigns.view',
            'campaigns.create',
            'campaigns.update',
            'campaigns.update_status',
            'campaigns.reactivate',
            'campaigns.feature',
            'campaigns.ledger.view',
            'campaigns.ledger.create',
            'kotak_amal.view',
            'kotak_amal.create',
            'kotak_amal.update',
            'kotak_amal.update_status',
            'donations.view',
            'donors.view',
            'galleries.view',
            'galleries.create',
            'galleries.update',
            'galleries.update_status',
            'sponsorships.view',
            'sponsorships.create',
            'sponsorships.update',
            'sponsorships.update_status',
            'audit_logs.view',
            'lpya.students.view',
            'lpya.students.create',
            'lpya.students.update',
            'lpya.students.update_status',
            'lpya.saw.view',
            'lpya.saw.create',
            'lpya.saw.update',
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
