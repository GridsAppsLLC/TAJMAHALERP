<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserRoleSeeder extends Seeder
{
    public function run(bool $bootstrap = false)
    {
        if (!$bootstrap) {
            return;
        }

        $owner = DB::table('roles')->where('id', 1)->where('name', 'Owner')->first();
        $user = DB::table('users')->where('id', 1)->where('email', 'support@admin.com')->first();
        if (!$owner || !$user || DB::table('role_user')->where('user_id', $user->id)->exists()) {
            throw new \RuntimeException('Refusing to replace existing user-role assignments.');
        }

        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => $owner->id]);
    }
}
