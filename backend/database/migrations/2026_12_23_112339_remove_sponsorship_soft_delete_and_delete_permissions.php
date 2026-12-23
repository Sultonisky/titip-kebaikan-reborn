<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('sponsorships') && Schema::hasColumn('sponsorships', 'deleted_at')) {
            DB::table('sponsorships')
                ->whereNotNull('deleted_at')
                ->update(['is_active' => false, 'deleted_at' => null]);

            Schema::table('sponsorships', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('sponsorships.update_status', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', ['sponsorships.delete', 'sponsorships.restore'])
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sponsorships') && ! Schema::hasColumn('sponsorships', 'deleted_at')) {
            Schema::table('sponsorships', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('sponsorships.delete', 'web');
            Permission::findOrCreate('sponsorships.restore', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->where('name', 'sponsorships.update_status')
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
