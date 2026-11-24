<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddReportsOnlinePermission extends Migration
{
    public function up()
    {
        if (DB::table('permissions')->where('name', 'Reports_online')->exists()) {
            return;
        }

        $permissionId = DB::table('permissions')->insertGetId(['name' => 'Reports_online']);

        // Roles that saw the online report through Reports_sales keep access.
        $salesId = DB::table('permissions')->where('name', 'Reports_sales')->value('id');
        if ($salesId) {
            $roleIds = DB::table('permission_role')->where('permission_id', $salesId)->pluck('role_id');
            foreach ($roleIds as $roleId) {
                DB::table('permission_role')->insert(['permission_id' => $permissionId, 'role_id' => $roleId]);
            }
        }
    }

    public function down()
    {
        $permissionId = DB::table('permissions')->where('name', 'Reports_online')->value('id');

        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
}
