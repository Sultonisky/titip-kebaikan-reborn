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
        if (Schema::hasTable('campaigns') && Schema::hasTable('categories')) {
            $ids = DB::table('campaigns')
                ->join('categories', 'categories.id', '=', 'campaigns.category_id')
                ->where('categories.slug', 'kotak_amal')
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
            Permission::findOrCreate('kotak_amal.update_status', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', ['kotak_amal.delete', 'kotak_amal.restore'])
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('kotak_amal.delete', 'web');
            Permission::findOrCreate('kotak_amal.restore', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->where('name', 'kotak_amal.update_status')
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
