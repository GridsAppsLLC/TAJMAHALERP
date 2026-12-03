<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

class MultiCloudBackup extends Command
{
    protected $signature = 'backup:multi-cloud {--only-db} {--sync-only}';

    protected $description = 'Create a private local backup and replicate it independently to AWS and DigitalOcean';

    public function handle()
    {
        if (! config('backup.multi_cloud_enabled')) {
            $this->error('Multi-cloud backup is disabled.');
            return 1;
        }

        if ($this->option('only-db') && $this->option('sync-only')) {
            $this->error('Choose either --only-db or --sync-only.');
            return 1;
        }

        $name = config('backup.backup.name');
        if (! is_string($name) || ! preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/D', $name)) {
            $this->error('Invalid BACKUP_NAME; use a non-empty simple directory name.');
            return 1;
        }

        $lock = fopen(storage_path('framework/multi-cloud-backup.lock'), 'c');
        if (! $lock) {
            $this->error('Could not open backup lock.');
            return 1;
        }

        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            $this->warn('Another backup or replication is in progress.');
            return 1;
        }

        try {
            $failed = false;
            $local = Storage::disk('local-backup');

            if (! $this->option('sync-only')) {
                $password = config('backup.backup.password');
                if (! is_string($password) || strlen($password) < 16 || ! defined('ZipArchive::EM_AES_256')) {
                    throw new RuntimeException('Configure a strong BACKUP_ARCHIVE_PASSWORD and AES-capable PHP zip before creating backups.');
                }

                $filename = ($this->option('only-db') ? 'db-' : 'full-')
                    . gmdate('Y-m-d-H-i-s') . '-' . bin2hex(random_bytes(4)) . '.zip';
                $arguments = ['--only-to-disk' => 'local-backup', '--filename' => $filename];
                if ($this->option('only-db')) {
                    $arguments['--only-db'] = true;
                }

                // Spatie 6 emits its encryption event through the notification pipeline.
                // Do not use --disable-notifications; that also suppresses encryption.
                $destinations = config('backup.backup.destination.disks');
                config(['backup.backup.destination.disks' => ['local-backup']]);
                try {
                    $result = $this->call('backup:run', $arguments);
                } finally {
                    config(['backup.backup.destination.disks' => $destinations]);
                }
                $path = $name . '/' . $filename;
                if ($result !== 0 || ! $local->exists($path) || $local->size($path) <= 0) {
                    throw new RuntimeException('Local backup failed or archive is missing.');
                }
                $zip = new ZipArchive();
                if ($zip->open($local->path($path), ZipArchive::CHECKCONS) !== true) {
                    $local->move($path, $path . '.unverified');
                    throw new RuntimeException('Local backup archive could not be opened.');
                }
                try {
                    if ($zip->numFiles < 1) {
                        throw new RuntimeException('Local backup archive is empty.');
                    }
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $entry = $zip->statIndex($i);
                        if ($entry === false) {
                            throw new RuntimeException('Cannot inspect backup archive entry.');
                        }
                        if (substr($entry['name'], -1) !== '/' &&
                            ($entry['encryption_method'] ?? null) !== ZipArchive::EM_AES_256) {
                            throw new RuntimeException('Backup archive contains an entry without AES-256 encryption.');
                        }
                    }
                } catch (Throwable $error) {
                    $zip->close();
                    // Invalid/unverified archives must not be picked up by retry.
                    $local->move($path, $path . '.unverified');
                    throw $error;
                }
                $zip->close();
                $this->info('Verified encrypted local archive: ' . $path);
            }

            $paths = array_values(array_filter($local->files($name), function ($path) {
                return preg_match('~/(db|full)-[0-9]{4}(?:-[0-9]{2}){5}-[a-f0-9]{8}\.zip$~D', $path);
            }));

            if (count($paths) === 0) {
                $this->warn('No multi-cloud archives found locally.');
                return 1;
            }

            foreach (['aws-backup', 'do-backup'] as $diskName) {
                try {
                    $this->replicate($local, $diskName, $name, $paths);
                } catch (Throwable $error) {
                    $failed = true;
                    // Do not log configuration, credentials or signed request URLs.
                    $this->error($diskName . ' replication failed: ' . get_class($error));
                    Log::error('Multi-cloud backup replication failed', [
                        'disk' => $diskName,
                        'exception_type' => get_class($error),
                        'code' => $error->getCode(),
                    ]);
                }
            }

            return $failed ? 1 : 0;
        } catch (Throwable $error) {
            $this->error('Local backup operation failed: ' . get_class($error));
            Log::error('Multi-cloud backup operation failed', ['exception_type' => get_class($error)]);
            return 1;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function replicate($local, $diskName, $name, array $paths)
    {
        foreach (['key', 'secret', 'bucket', 'region'] as $setting) {
            if (! config('filesystems.disks.' . $diskName . '.' . $setting)) {
                throw new RuntimeException('Missing backup disk configuration.');
            }
        }

        $remote = Storage::disk($diskName);
        $remoteSizes = [];
        foreach ($remote->getDriver()->listContents($name, false) as $entry) {
            if (($entry['type'] ?? null) === 'file' && isset($entry['size'])) {
                $remoteSizes[$entry['path']] = (int) $entry['size'];
            }
        }

        $errors = 0;
        foreach ($paths as $path) {
            try {
                $size = $local->size($path);
                if ($size <= 0) {
                    throw new RuntimeException('Empty local archive.');
                }
                if (isset($remoteSizes[$path]) && $remoteSizes[$path] === $size) {
                    continue;
                }

                // Recheck the archive on retries as well. Never upload an unencrypted ZIP.
                $zip = new ZipArchive();
                if ($zip->open($local->path($path), ZipArchive::CHECKCONS) !== true) {
                    throw new RuntimeException('Invalid local archive.');
                }
                try {
                    if ($zip->numFiles < 1) {
                        throw new RuntimeException('Empty local archive.');
                    }
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $entry = $zip->statIndex($i);
                        if ($entry === false || (substr($entry['name'], -1) !== '/' &&
                            ($entry['encryption_method'] ?? null) !== ZipArchive::EM_AES_256)) {
                            throw new RuntimeException('Unencrypted or unreadable backup entry.');
                        }
                    }
                } finally {
                    $zip->close();
                }

                $stream = $local->readStream($path);
                if (! is_resource($stream)) {
                    throw new RuntimeException('Cannot read local backup archive.');
                }
                try {
                    $acl = $diskName === 'aws-backup' ? 'bucket-owner-full-control' : 'private';
                    if (! $remote->put($path, $stream, ['ACL' => $acl])) {
                        throw new RuntimeException('Storage write returned false.');
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }

                if ((int) $remote->size($path) !== $size) {
                    throw new RuntimeException('Remote backup size does not match local archive.');
                }
                $this->info($diskName . ': uploaded and size verified ' . $path);
            } catch (Throwable $error) {
                $errors++;
                $this->error($diskName . ': failed ' . $path . ' (' . get_class($error) . ')');
            }
        }

        if ($errors > 0) {
            throw new RuntimeException('One or more archives failed replication.');
        }

        $this->info($diskName . ': replication complete.');
    }
}
