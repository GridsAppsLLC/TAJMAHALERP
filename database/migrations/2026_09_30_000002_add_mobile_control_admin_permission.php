<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddMobileControlAdminPermission extends Migration
{
    public function up()
    {
        if (!DB::table('permissions')->where('name', 'mobile_control_admin')->exists()) {
            DB::table('permissions')->insert(['name' => 'mobile_control_admin']);
        }
    }

    public function down()
    {
        $permissionId = DB::table('permissions')
            ->where('name', 'mobile_control_admin')
            ->value('id');

        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
}
