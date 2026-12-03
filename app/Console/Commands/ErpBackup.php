<?php

namespace App\Console\Commands;

use Aws\Exception\AwsException;
use Aws\Exception\MultipartUploadException;
use Aws\S3\MultipartUploader;
use Aws\S3\S3Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;
use ZipArchive;

class ErpBackup extends Command
{
    protected $signature = 'erp:backup {--full : Include project files} {--scheduled : Full at 02:15 application time} {--check : Verify freshness of both remote backup types}';
    protected $description = 'Create and verify encrypted ERP backups in private local storage and Amazon S3';

    public function handle()
    {
        if (!config('erp_backup.enabled')) {
            $this->error('ERP_BACKUP_ENABLED is false.');
            return 1;
        }

        $oldUmask = umask(0077);
        $lock = null;
        $local = null;
        $stage = 'configuration';

        try {
            $disk = config('filesystems.disks.s3');
            foreach (['key', 'secret', 'region', 'bucket'] as $field) {
                if (empty($disk[$field])) {
                    throw new RuntimeException('Missing S3 backup configuration.');
                }
            }

            $prefix = trim((string) config('erp_backup.prefix'), '/');
            $name = (string) config('backup.backup.name');
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/D', $prefix) ||
                !preg_match('/^[A-Za-z0-9][A-Za-z0-9.-]*$/D', $name)) {
                throw new RuntimeException('Invalid backup name or prefix.');
            }

            $client = new S3Client([
                'version' => 'latest',
                'region' => $disk['region'],
                'credentials' => ['key' => $disk['key'], 'secret' => $disk['secret']],
                'retries' => 3,
                'http' => ['connect_timeout' => 10, 'timeout' => 180],
            ]);
            $bucket = $disk['bucket'];

            if ($this->option('check')) {
                $stage = 'remote-health';
                $this->checkRemote($client, $bucket, $prefix);
                return 0;
            }

            $password = (string) config('backup.backup.password');
            if (strlen($password) < 24 || !class_exists(ZipArchive::class) ||
                !defined('ZipArchive::EM_AES_256') ||
                !ZipArchive::isEncryptionMethodSupported(ZipArchive::EM_AES_256, true)) {
                throw new RuntimeException('A strong archive password and AES-256 ZIP support are required.');
            }

            $root = storage_path('app/backups');
            File::ensureDirectoryExists($root, 0700);
            if (!is_dir($root) || is_link($root) || !chmod($root, 0700)) {
                throw new RuntimeException('Backup root is not private.');
            }
            $temp = storage_path('app/backup-temp');
            File::ensureDirectoryExists($temp, 0700);
            if (is_link($temp) || !chmod($temp, 0700)) {
                throw new RuntimeException('Backup temporary directory is not private.');
            }
            $lock = fopen($root . '/.erp-backup.lock', 'c');
            if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
                $this->error('Another ERP backup is already running.');
                return 1;
            }

            $full = $this->option('full') || ($this->option('scheduled') && now()->hour === 2);
            if ($full && (is_link(storage_path()) || is_link(storage_path('app')) || is_link(storage_path('app/public')))) {
                throw new RuntimeException('Shared storage is symlinked; review explicit backup paths before a full backup.');
            }
            $kind = $full ? 'full' : 'database';
            $filename = $kind . '-' . gmdate('Y-m-d-His') . '-' . bin2hex(random_bytes(4)) . '.zip';
            $local = $root . '/' . $name . '/' . $filename;

            $stage = 'local-archive';
            // Force a private local archive first. Spatie v6 can swallow individual
            // destination errors; never trust its exit status alone.
            config([
                'backup.backup.destination.disks' => ['local-backup'],
                'backup.backup.destination.filename_prefix' => '',
                'backup.backup.encryption' => ZipArchive::EM_AES_256,
            ]);
            $options = ['--only-to-disk' => 'local-backup', '--filename' => $filename, '--disable-notifications' => true];
            if (!$full) {
                $options['--only-db'] = true;
            }
            if ($this->callSilent('backup:run', $options) !== 0 ||
                !is_file($local) || filesize($local) <= 0) {
                throw new RuntimeException('Archive creation failed.');
            }
            if (!chmod($local, 0600)) {
                throw new RuntimeException('Could not protect local archive.');
            }

            $stage = 'archive-verification';
            $this->verifyArchive($local, $password, $full);
            $size = filesize($local);
            $sha256 = hash_file('sha256', $local);
            if (!$sha256) {
                throw new RuntimeException('Could not calculate archive hash.');
            }

            $key = $prefix . '/' . $kind . '/' . $filename;
            $stage = 's3-upload';
            $metadata = ['sha256' => $sha256, 'backup-type' => $kind];
            if ($size < 64 * 1024 * 1024) {
                $client->putObject([
                    'Bucket' => $bucket, 'Key' => $key, 'SourceFile' => $local,
                    'ServerSideEncryption' => 'AES256', 'ContentType' => 'application/zip',
                    'Metadata' => $metadata,
                ]);
            } else {
                try {
                    (new MultipartUploader($client, $local, [
                        'bucket' => $bucket, 'key' => $key, 'concurrency' => 2,
                        'before_initiate' => function ($command) use ($metadata) {
                            $command['ServerSideEncryption'] = 'AES256';
                            $command['ContentType'] = 'application/zip';
                            $command['Metadata'] = $metadata;
                        },
                    ]))->upload();
                } catch (MultipartUploadException $error) {
                    $id = $error->getState()->getId();
                    if (!empty($id['UploadId'])) {
                        try {
                            $client->abortMultipartUpload($id);
                        } catch (Throwable $ignored) {
                            // Bucket lifecycle should also abort incomplete uploads.
                        }
                    }
                    throw $error;
                }
            }

            $stage = 's3-verification';
            $head = $client->headObject(['Bucket' => $bucket, 'Key' => $key]);
            if ((int) $head['ContentLength'] !== $size ||
                ($head['Metadata']['sha256'] ?? null) !== $sha256 ||
                ($head['ServerSideEncryption'] ?? null) !== 'AES256') {
                throw new RuntimeException('Remote archive verification failed.');
            }
            if (file_put_contents($local . '.uploaded', $sha256 . PHP_EOL, LOCK_EX) === false) {
                throw new RuntimeException('Could not persist upload marker.');
            }
            chmod($local . '.uploaded', 0600);

            $stage = 'local-retention';
            $this->pruneLocal(dirname($local));
            Log::info('ERP backup uploaded and verified.', ['type' => $kind, 'key' => $key, 'bytes' => $size]);
            $this->info('Verified ' . $kind . ' backup: s3://' . $bucket . '/' . $key . ' (' . $size . ' bytes)');
            return 0;
        } catch (Throwable $error) {
            // Never retain a potentially unencrypted or invalid generated archive.
            if ($local && in_array($stage, ['local-archive', 'archive-verification'], true) && is_file($local)) {
                @unlink($local);
            }
            $this->reportFailure($stage, $error);
            return 1;
        } finally {
            if (is_resource($lock)) {
                flock($lock, LOCK_UN);
                fclose($lock);
            }
            umask($oldUmask);
        }
    }

    private function verifyArchive(string $path, string $password, bool $full): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CHECKCONS) !== true) {
            throw new RuntimeException('Invalid ZIP archive.');
        }
        try {
            $zip->setPassword($password);
            $hasDatabase = false;
            $hasApplication = false;
            $required = [];
            if ($full) {
                foreach (['.env', 'storage/oauth-private.key', 'storage/oauth-public.key'] as $file) {
                    if (is_file(base_path($file))) {
                        $required[$file] = false;
                    }
                }
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = $zip->statIndex($i);
                if (!$entry || substr($entry['name'], -1) === '/') {
                    continue;
                }
                if (($entry['encryption_method'] ?? null) !== ZipArchive::EM_AES_256) {
                    throw new RuntimeException('An archive entry is not AES-256 encrypted.');
                }
                if (strpos($entry['name'], 'db-dumps/') === 0 &&
                    preg_match('/\.sql(?:\.gz)?$/', $entry['name']) &&
                    $entry['size'] > 0) {
                    $stream = $zip->getStream($entry['name']);
                    if (!$stream) {
                        throw new RuntimeException('Database dump cannot be decrypted.');
                    }
                    try {
                        if (fread($stream, 2) === false || feof($stream)) {
                            throw new RuntimeException('Database dump cannot be read.');
                        }
                    } finally {
                        fclose($stream);
                    }
                    $hasDatabase = true;
                }
                if (array_key_exists($entry['name'], $required)) {
                    $required[$entry['name']] = true;
                }
                if ($entry['name'] === 'artisan') {
                    $hasApplication = true;
                }
            }
            if (!$hasDatabase || ($full && (!$hasApplication || in_array(false, $required, true)))) {
                throw new RuntimeException('Expected database or application files missing from archive.');
            }
        } finally {
            $zip->close();
        }
    }

    private function checkRemote(S3Client $client, string $bucket, string $prefix): void
    {
        // Full backups also contain the database and satisfy the hourly RPO.
        $latest = [];
        foreach (['database', 'full'] as $kind) {
            $latest[$kind] = 0;
            foreach ($client->getPaginator('ListObjectsV2', [
                'Bucket' => $bucket, 'Prefix' => $prefix . '/' . $kind . '/',
            ]) as $page) {
                foreach ($page['Contents'] ?? [] as $object) {
                    if (substr($object['Key'], -4) === '.zip' && $object['Size'] > 0) {
                        $latest[$kind] = max($latest[$kind], $object['LastModified']->getTimestamp());
                    }
                }
            }
        }
        if (max($latest['database'], $latest['full']) < time() - 90 * 60 ||
            $latest['full'] < time() - 26 * 3600) {
            throw new RuntimeException('Remote backups are missing or stale.');
        }
        $this->info('Remote database and full backups are fresh.');
    }

    private function pruneLocal(string $directory): void
    {
        // Never delete an archive without a successful remote verification marker.
        // S3 retention is controlled in AWS; application credentials need no DeleteObject.
        foreach (['database' => 'local_database_days', 'full' => 'local_full_days'] as $kind => $setting) {
            $days = max(1, (int) config('erp_backup.' . $setting));
            foreach (glob($directory . '/' . $kind . '-*.zip') ?: [] as $file) {
                if (is_file($file . '.uploaded') && filemtime($file) < time() - $days * 86400) {
                    if (@unlink($file)) {
                        @unlink($file . '.uploaded');
                    }
                }
            }
        }
    }

    private function reportFailure(string $stage, Throwable $error): void
    {
        // Do not log SDK request details or exception strings containing credentials.
        $context = ['stage' => $stage, 'exception_type' => get_class($error)];
        if ($error instanceof AwsException) {
            $context['aws_error'] = $error->getAwsErrorCode();
        }
        Log::error('ERP backup failed.', $context);
        $this->error('ERP backup failed at ' . $stage . '. Check the application log and backup configuration.');
        try {
            $recipient = config('erp_backup.alert_email');
            if ($recipient && Cache::add('erp-backup-alert-' . $stage, true, 3600)) {
                Mail::raw('ERP backup failed at ' . $stage . '. Check the server logs.', function ($mail) use ($recipient) {
                    $mail->to($recipient)->subject('TajMahal ERP backup failure');
                });
            }
        } catch (Throwable $ignored) {
            Log::warning('ERP backup alert could not be delivered.');
        }
    }
}
