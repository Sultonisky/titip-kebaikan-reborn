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
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'deleted_at')) {
            DB::table('users')
                ->whereNotNull('deleted_at')
                ->update(['is_active' => false, 'deleted_at' => null]);

            Schema::table('users', function (Blueprint $table): void {
                $table->dropSoftDeletes();
            });
        }

        if (Schema::hasTable('permissions')) {
            Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', ['users.delete', 'users.restore'])
                ->get()
                ->each(static fn (Permission $permission) => $permission->delete());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'deleted_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->softDeletes();
            });
        }

        if (Schema::hasTable('permissions')) {
            Permission::findOrCreate('users.delete', 'web');
            Permission::findOrCreate('users.restore', 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
