<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       // Insert some stuff
        if (DB::table('users')->exists()) {
            return;
        }

        $password = (string) config('erp_bootstrap.admin_password');
        if (strlen($password) < 16) {
            throw new \RuntimeException('Set ERP_BOOTSTRAP_ADMIN_PASSWORD (at least 16 characters) before creating the initial admin.');
        }
        if (!DB::table('roles')->where('id', 1)->where('name', 'Owner')->exists()) {
            throw new \RuntimeException('Initial Owner role is missing.');
        }

        DB::table('users')->insert(
            array(
                'id' => 1,
                'firstname' => 'Support',
                'lastname' => 'Admin',
                'username' => 'support',
                'email' => 'support@admin.com',
                'password' => \Illuminate\Support\Facades\Hash::make($password),
                'avatar' => 'no_avatar.png',
                'phone' => '0123456789',
                'role_id' => 1,
                'statut' => 1,
            )
        );
    }
}
