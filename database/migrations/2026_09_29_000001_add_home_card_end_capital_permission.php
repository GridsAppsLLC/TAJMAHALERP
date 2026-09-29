<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddHomeCardEndCapitalPermission extends Migration
{
    public function up()
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'home_card_end_capital')
            ->value('id');

        if (!$permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => 'home_card_end_capital',
            ]);
        }

        $profitPermissionId = DB::table('permissions')
            ->where('name', 'home_card_profit')
            ->value('id');

        $roleIds = collect([1]);
        if ($profitPermissionId) {
            $roleIds = $roleIds->merge(
                DB::table('permission_role')
                    ->where('permission_id', $profitPermissionId)
                    ->pluck('role_id')
            );
        }

        foreach ($roleIds->unique() as $roleId) {
            if (!DB::table('roles')->where('id', $roleId)->exists()) {
                continue;
            }
            DB::table('permission_role')->updateOrInsert([
                'permission_id' => $permissionId,
                'role_id' => $roleId,
            ]);
        }
    }

    public function down()
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'home_card_end_capital')
            ->value('id');

        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
}
