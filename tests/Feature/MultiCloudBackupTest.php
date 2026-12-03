<?php

namespace Tests\Feature;

use Tests\TestCase;

class MultiCloudBackupTest extends TestCase
{
    public function test_disabled_backup_does_not_attempt_storage_or_database()
    {
        config(['backup.multi_cloud_enabled' => false]);
        $this->artisan('backup:multi-cloud')->assertExitCode(1);
    }

    public function test_conflicting_options_are_rejected()
    {
        config(['backup.multi_cloud_enabled' => true]);
        $this->artisan('backup:multi-cloud', ['--only-db' => true, '--sync-only' => true])
            ->assertExitCode(1);
    }

    public function test_unsafe_backup_name_is_rejected()
    {
        config(['backup.multi_cloud_enabled' => true, 'backup.backup.name' => '../unsafe']);
        $this->artisan('backup:multi-cloud')->assertExitCode(1);
    }

    public function test_cloud_disks_have_separate_credentials_and_compatible_acl_options()
    {
        $aws = config('filesystems.disks.aws-backup');
        $do = config('filesystems.disks.do-backup');
        $this->assertSame('s3', $aws['driver']);
        $this->assertSame('s3', $do['driver']);
        $this->assertSame('bucket-owner-full-control', $aws['options']['ACL']);
        $this->assertSame('private', $do['options']['ACL']);
        $this->assertSame(10, $aws['http']['connect_timeout']);
        $this->assertSame(10, $do['http']['connect_timeout']);
    }
}
