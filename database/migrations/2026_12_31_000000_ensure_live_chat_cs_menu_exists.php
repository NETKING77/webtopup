<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('menus')) {
            return;
        }

        $roleIds = DB::table('roles')
            ->whereIn('name', ['superadmin', 'admin'])
            ->pluck('id');

        $now = now();

        foreach ($roleIds as $roleId) {
            $exists = DB::table('menus')
                ->where('role_id', $roleId)
                ->where('url', '/cms/support/chats')
                ->exists();

            if (! $exists) {
                DB::table('menus')->insert([
                    'role_id' => $roleId,
                    'name' => 'Live Chat CS',
                    'url' => '/cms/support/chats',
                    'icon' => 'Headphones',
                    'order' => 4,
                    'active_pattern' => '/cms/support',
                    'status' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            HandleInertiaRequests::forgetRoleMenusCache((int) $roleId);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('roles') || ! Schema::hasTable('menus')) {
            return;
        }

        $roleIds = DB::table('roles')
            ->whereIn('name', ['superadmin', 'admin'])
            ->pluck('id');

        DB::table('menus')
            ->whereIn('role_id', $roleIds)
            ->where('url', '/cms/support/chats')
            ->delete();

        foreach ($roleIds as $roleId) {
            HandleInertiaRequests::forgetRoleMenusCache((int) $roleId);
        }
    }
};
