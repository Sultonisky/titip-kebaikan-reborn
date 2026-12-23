<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('campaigns.update_status', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->where('name', 'campaigns.reactivate')
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('campaigns.reactivate', 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
