<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('campaigns') && Schema::hasColumn('campaigns', 'deleted_at')) {
            $ids = DB::table('campaigns')
                ->join('categories', 'categories.id', '=', 'campaigns.category_id')
                ->where('categories.slug', '!=', 'kotak_amal')
                ->whereNotNull('campaigns.deleted_at')
                ->pluck('campaigns.id');

            DB::table('campaigns')
                ->whereIn('id', $ids)
                ->update([
                    'is_active' => false,
                    'deleted_at' => null,
                ]);
        }

        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('campaigns.update_status', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', ['campaigns.delete', 'campaigns.restore'])
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('campaigns.delete', 'web');
            Permission::findOrCreate('campaigns.restore', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->where('name', 'campaigns.update_status')
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
