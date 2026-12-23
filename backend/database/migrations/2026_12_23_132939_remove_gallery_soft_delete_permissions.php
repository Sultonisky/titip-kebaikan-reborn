<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('galleries')) {
            if (! Schema::hasColumn('galleries', 'is_active')) {
                Schema::table('galleries', function (Blueprint $table): void {
                    $table->boolean('is_active')->default(true)->after('description');
                });
            }

            if (Schema::hasColumn('galleries', 'deleted_at')) {
                DB::table('galleries')
                    ->whereNotNull('deleted_at')
                    ->update(['is_active' => false, 'deleted_at' => null]);

                Schema::table('galleries', function (Blueprint $table): void {
                    $table->dropSoftDeletes();
                });
            }
        }

        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('galleries.update_status', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', ['galleries.delete', 'galleries.restore'])
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('galleries')) {
            if (! Schema::hasColumn('galleries', 'deleted_at')) {
                Schema::table('galleries', function (Blueprint $table): void {
                    $table->softDeletes();
                });
            }

            if (Schema::hasColumn('galleries', 'is_active')) {
                Schema::table('galleries', function (Blueprint $table): void {
                    $table->dropColumn('is_active');
                });
            }
        }

        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('galleries.delete', 'web');
            Permission::findOrCreate('galleries.restore', 'web');
            Permission::query()
                ->where('guard_name', 'web')
                ->where('name', 'galleries.update_status')
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
