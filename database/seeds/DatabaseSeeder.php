<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $this->call(PermissionsSeeder::class);

            // Existing installations only receive missing permission definitions.
            // Never restore default accounts, settings or grants on an existing ERP.
            $hasUsers = DB::table('users')->exists();
            $hasRoles = DB::table('roles')->exists();
            if ($hasUsers && $hasRoles) {
                return;
            }
            if ($hasUsers || $hasRoles || DB::table('role_user')->exists() ||
                DB::table('permission_role')->exists()) {
                throw new \RuntimeException('Partial user/role setup: review existing accounts and roles before bootstrapping.');
            }

            $this->call([
                ClientSeeder::class,
                CurrencySeeder::class,
                SettingSeeder::class,
                ServerSeeder::class,
                RoleSeeder::class,
                UserSeeder::class,
            ]);

            // Grants are allowed only as part of the fresh-install transaction.
            $this->callWith(UserRoleSeeder::class, ['bootstrap' => true]);
            $this->callWith(PermissionRoleSeeder::class, ['bootstrap' => true]);
        });
    }
}
