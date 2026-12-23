<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'lpya.students.view',
            'lpya.students.create',
            'lpya.students.update',
            'lpya.students.update_status',
            'lpya.saw.view',
            'lpya.saw.create',
            'lpya.saw.update',
        ] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()
            ->where('guard_name', 'web')
            ->whereIn('name', [
                'lpya.students.view',
                'lpya.students.create',
                'lpya.students.update',
                'lpya.students.update_status',
                'lpya.saw.view',
                'lpya.saw.create',
                'lpya.saw.update',
            ])
            ->get()
            ->each(static fn (Permission $permission) => $permission->delete());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
