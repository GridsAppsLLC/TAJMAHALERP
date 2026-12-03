<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionRoleSeeder extends Seeder
{
    public function run(bool $bootstrap = false)
    {
        if (!$bootstrap) {
            return;
        }

        $owner = DB::table('roles')->where('id', 1)->where('name', 'Owner')->first();
        if (!$owner || DB::table('permission_role')->where('role_id', $owner->id)->exists()) {
            throw new \RuntimeException('Refusing to replace existing Owner permissions.');
        }

        // A new Owner gets the active permission catalog, including permissions
        // created by migrations with different IDs from the historical seeder.
        foreach (DB::table('permissions')->whereNull('deleted_at')->pluck('id') as $id) {
            DB::table('permission_role')->insert([
                'role_id' => $owner->id,
                'permission_id' => $id,
            ]);
        }
    }
}
