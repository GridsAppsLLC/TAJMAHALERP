<?php

namespace Tests\Feature;

use App\Services\VerifiedBackupRetention;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class VerifiedBackupRetentionTest extends TestCase
{
    private const PASSWORD = 'test-backup-password-with-32-characters';
    private const NAME = 'test-retention';

    protected function setUp(): void
    {
        parent::setUp();
        if (! class_exists(ZipArchive::class) || ! defined('ZipArchive::EM_AES_256') ||
            ! ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, true)) {
            $this->markTestSkipped('AES-capable PHP zip is required.');
        }
        foreach (['local-backup', 'aws-backup', 'do-backup'] as $disk) {
            Storage::fake($disk);
        }
    }

    private function archive(string $type, int $day, bool $encrypted = true): string
    {
        $local = Storage::disk('local-backup');
        $local->makeDirectory(self::NAME);
        $path = sprintf('%s/%s-2026-12-%02d-00-00-00-abcdef12.zip', self::NAME, $type, $day);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($local->path($path), ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('db-dumps/mysql.sql', 'CREATE TABLE example (id INT);');
        if ($encrypted) {
            $this->assertTrue($zip->setEncryptionName('db-dumps/mysql.sql', ZipArchive::EM_AES_256, self::PASSWORD));
        }
        if ($type === 'full') {
            $zip->addFromString('artisan', '<?php // application');
            if ($encrypted) {
                $this->assertTrue($zip->setEncryptionName('artisan', ZipArchive::EM_AES_256, self::PASSWORD));
            }
        }
        $this->assertTrue($zip->close());
        return $path;
    }

    private function replicate(string $path, string $disk): void
    {
        Storage::disk($disk)->put($path, Storage::disk('local-backup')->get($path));
    }

    private function runRetention(string $password = self::PASSWORD): bool
    {
        return (new VerifiedBackupRetention())->prune(
            Storage::disk('local-backup'),
            ['aws-backup' => Storage::disk('aws-backup'), 'do-backup' => Storage::disk('do-backup')],
            self::NAME, $password, 1, 1, function ($deleted, $path) {}
        );
    }

    public function test_prunes_only_old_verified_copies_and_keeps_latest_of_each_type()
    {
        $oldDb = $this->archive('db', 1);
        $newDb = $this->archive('db', 2);
        $oldFull = $this->archive('full', 1);
        $newFull = $this->archive('full', 2);
        foreach ([$oldDb, $newDb, $oldFull, $newFull] as $path) {
            $this->replicate($path, 'aws-backup');
            $this->replicate($path, 'do-backup');
        }
        $unknown = self::NAME . '/manual.zip';
        Storage::disk('local-backup')->put($unknown, 'keep');
        $this->assertTrue($this->runRetention());
        foreach ([$oldDb, $oldFull] as $path) {
            Storage::disk('local-backup')->assertMissing($path);
            Storage::disk('aws-backup')->assertExists($path);
            Storage::disk('do-backup')->assertExists($path);
        }
        foreach ([$newDb, $newFull, $unknown] as $path) {
            Storage::disk('local-backup')->assertExists($path);
        }
    }

    public function test_missing_cloud_copy_prevents_deletion()
    {
        $old = $this->archive('db', 1);
        $this->archive('db', 2);
        $this->replicate($old, 'aws-backup');
        $this->assertFalse($this->runRetention());
        Storage::disk('local-backup')->assertExists($old);
    }

    public function test_same_size_cloud_corruption_prevents_deletion()
    {
        $old = $this->archive('db', 1);
        $this->archive('db', 2);
        $this->replicate($old, 'aws-backup');
        $bytes = Storage::disk('local-backup')->get($old);
        $bytes[10] = chr(ord($bytes[10]) ^ 1);
        Storage::disk('do-backup')->put($old, $bytes);
        $this->assertFalse($this->runRetention());
        Storage::disk('local-backup')->assertExists($old);
    }

    public function test_unencrypted_archive_is_preserved_even_with_identical_remote_copies()
    {
        $old = $this->archive('db', 1, false);
        $this->archive('db', 2);
        $this->replicate($old, 'aws-backup');
        $this->replicate($old, 'do-backup');
        $this->assertFalse($this->runRetention());
        Storage::disk('local-backup')->assertExists($old);
    }

    public function test_wrong_password_prevents_deletion()
    {
        $old = $this->archive('db', 1);
        $this->archive('db', 2);
        $this->replicate($old, 'aws-backup');
        $this->replicate($old, 'do-backup');
        $this->assertFalse($this->runRetention('wrong-password-at-least-24-characters'));
        Storage::disk('local-backup')->assertExists($old);
    }

    public function test_invalid_archive_does_not_block_other_verified_candidates()
    {
        $bad = $this->archive('db', 1, false);
        $good = $this->archive('db', 2);
        $new = $this->archive('db', 3);
        foreach ([$bad, $good] as $path) {
            $this->replicate($path, 'aws-backup');
            $this->replicate($path, 'do-backup');
        }
        $this->assertFalse($this->runRetention());
        Storage::disk('local-backup')->assertExists($bad);
        Storage::disk('local-backup')->assertExists($new);
        Storage::disk('local-backup')->assertMissing($good);
    }

    public function test_direct_package_cleanup_is_blocked_in_multi_cloud_mode()
    {
        config(['backup.multi_cloud_enabled' => true]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Direct backup:clean is disabled');
        event(new \Illuminate\Console\Events\CommandStarting(
            'backup:clean',
            new \Symfony\Component\Console\Input\ArrayInput([]),
            new \Symfony\Component\Console\Output\NullOutput()
        ));
    }

    public function test_legacy_cleanup_is_not_blocked_when_multi_cloud_is_disabled()
    {
        config(['backup.multi_cloud_enabled' => false]);
        event(new \Illuminate\Console\Events\CommandStarting(
            'backup:clean',
            new \Symfony\Component\Console\Input\ArrayInput([]),
            new \Symfony\Component\Console\Output\NullOutput()
        ));
        $this->assertFalse(config('backup.multi_cloud_enabled'));
    }

}
