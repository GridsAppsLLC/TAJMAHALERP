<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddHomeCardCashAdditionsPermission extends Migration
{
    public function up()
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'home_card_cash_additions')
            ->value('id');

        if (!$permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => 'home_card_cash_additions',
            ]);
        }

        $cashAdditionPermissionId = DB::table('permissions')
            ->where('name', 'cash_additions_admin')
            ->value('id');

        if ($cashAdditionPermissionId) {
            $roleIds = DB::table('permission_role')
                ->where('permission_id', $cashAdditionPermissionId)
                ->pluck('role_id');

            foreach ($roleIds as $roleId) {
                DB::table('permission_role')->updateOrInsert([
                    'permission_id' => $permissionId,
                    'role_id' => $roleId,
                ]);
            }
        }
    }

    public function down()
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'home_card_cash_additions')
            ->value('id');

        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
}
