<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeederSafetyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Explicit isolated in-memory connection; never run fixture DDL on production.
        config(['database.connections.seeder_safety' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::setDefaultConnection('seeder_safety');

        Schema::create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('label')->nullable();
            $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
        });
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email');
        });
        Schema::create('permission_role', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('permission_id');
            $table->unsignedInteger('role_id');
        });
        Schema::create('role_user', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
        });
    }

    public function testPermissionSeederPreservesExistingIdsAndSoftDeletesAndCanBeRepeated(): void
    {
        DB::table('permissions')->insert([
            ['id' => 1, 'name' => 'home_card_cash_additions', 'label' => 'existing', 'deleted_at' => null],
            ['id' => 2, 'name' => 'mobile_control_admin', 'label' => 'custom', 'deleted_at' => null],
            ['id' => 3, 'name' => 'users_edit', 'label' => 'disabled', 'deleted_at' => '2026-01-01 00:00:00'],
        ]);

        (new \PermissionsSeeder())->run();
        $count = DB::table('permissions')->count();
        (new \PermissionsSeeder())->run();

        $this->assertSame($count, DB::table('permissions')->count());
        $this->assertSame('home_card_cash_additions', DB::table('permissions')->where('id', 1)->value('name'));
        $this->assertSame('custom', DB::table('permissions')->where('id', 2)->value('label'));
        $this->assertSame('2026-01-01 00:00:00', DB::table('permissions')->where('id', 3)->value('deleted_at'));
        foreach (\PermissionsSeeder::definitions() as $name) {
            $this->assertSame(1, DB::table('permissions')->where('name', $name)->count());
        }
    }

    public function testExistingInstallationDoesNotCreateOrChangeRoleAssignments(): void
    {
        DB::table('roles')->insert(['id' => 1, 'name' => 'Cashier']);
        DB::table('users')->insert(['id' => 1, 'email' => 'existing@example.test']);
        DB::table('permissions')->insert(['id' => 1, 'name' => 'legacy']);
        DB::table('role_user')->insert(['id' => 7, 'user_id' => 1, 'role_id' => 1]);
        DB::table('permission_role')->insert(['id' => 8, 'permission_id' => 1, 'role_id' => 1]);

        $seeder = (new \DatabaseSeeder())->setContainer($this->app);
        $seeder->run();
        $seeder->run();
        (new \PermissionRoleSeeder())->run();
        (new \UserRoleSeeder())->run();

        $this->assertSame('Cashier', DB::table('roles')->where('id', 1)->value('name'));
        $this->assertSame('existing@example.test', DB::table('users')->where('id', 1)->value('email'));
        $this->assertSame(1, DB::table('role_user')->count());
        $this->assertSame(1, DB::table('permission_role')->count());
        $this->assertSame(1, (int) DB::table('permission_role')->where('id', 8)->value('permission_id'));
        $this->assertTrue(DB::table('permissions')->where('name', 'users_view')->exists());
    }

    public function testFreshOwnerGrantsUseActualActivePermissionIds(): void
    {
        DB::table('roles')->insert(['id' => 1, 'name' => 'Owner']);
        DB::table('users')->insert(['id' => 1, 'email' => 'support@admin.com']);
        DB::table('permissions')->insert([
            ['id' => 1, 'name' => 'mobile_control_admin', 'deleted_at' => null],
            ['id' => 2, 'name' => 'retired', 'deleted_at' => '2026-01-01 00:00:00'],
        ]);
        (new \PermissionsSeeder())->run();

        (new \UserRoleSeeder())->run(true);
        (new \PermissionRoleSeeder())->run(true);

        $this->assertSame(1, DB::table('role_user')->count());
        $this->assertTrue(DB::table('permission_role')->where('permission_id', 1)->exists());
        $this->assertFalse(DB::table('permission_role')->where('permission_id', 2)->exists());
        $this->assertSame(DB::table('permissions')->whereNull('deleted_at')->count(), DB::table('permission_role')->count());
    }

    public function testPartialAuthSetupFailsWithoutCommittingCatalogChanges(): void
    {
        DB::table('roles')->insert(['id' => 1, 'name' => 'Cashier']);
        $seeder = (new \DatabaseSeeder())->setContainer($this->app);
        try {
            $seeder->run();
            $this->fail('Partial auth setup should fail.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Partial user/role setup', $e->getMessage());
        }
        $this->assertSame(0, DB::table('permissions')->count());
        $this->assertSame(1, DB::table('roles')->count());
    }
}
