<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;
use Spatie\DbDumper\Compressors\GzipCompressor;
use Throwable;

class DatabaseBackUp extends Command
{
    protected $signature = 'database:backup';
    protected $description = 'Create a private on-demand SQL export for authorized administrators';

    public function handle()
    {
        $directory = storage_path('app/private/database-backups');
        $oldUmask = umask(0077);
        $temporary = null;

        try {
            File::ensureDirectoryExists($directory, 0700);
            if (is_link($directory) || !chmod($directory, 0700)) {
                throw new \RuntimeException('Manual backup directory is not private.');
            }
            $filename = 'backup-' . now()->format('Y-m-d-His') . '-' . bin2hex(random_bytes(4)) . '.sql.gz';
            // The temporary dump is outside the list/download directory.
            $staging = storage_path('app/private/database-backup-tmp');
            File::ensureDirectoryExists($staging, 0700);
            if (is_link($staging) || !chmod($staging, 0700)) {
                throw new \RuntimeException('Manual backup staging is not private.');
            }
            $temporary = $staging . DIRECTORY_SEPARATOR . $filename;
            DbDumperFactory::createFromConnection('mysql')
                ->useCompressor(new GzipCompressor())
                ->dumpToFile($temporary);
            if (!is_file($temporary) || filesize($temporary) <= 0) {
                throw new \RuntimeException('Empty database export.');
            }

            chmod($temporary, 0600);
            if (!rename($temporary, $directory . DIRECTORY_SEPARATOR . $filename)) {
                throw new \RuntimeException('Could not finalize database export.');
            }
            $this->info('Database backup created successfully.');
            return 0;
        } catch (Throwable $error) {
            Log::error('Manual database export failed.', ['exception_type' => get_class($error)]);
            $this->error('Database backup failed. Check database access, dump binary and private storage permissions.');
            return 1;
        } finally {
            if ($temporary && is_file($temporary)) {
                @unlink($temporary);
            }
            umask($oldUmask);
        }
    }
}
