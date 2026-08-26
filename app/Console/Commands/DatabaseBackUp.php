<?php



namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;


class DatabaseBackUp extends Command

{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */

    protected $signature = 'database:backup';




    /**
     * The console command description.
     *
     * @var string
     */

    protected $description = 'Command description';



    /**
     * Create a new command instance.
     *
     * @return void
     */

    public function __construct()

    {
        parent::__construct();
    }



    /**
     * Execute the console command.
     *
     * @return int
     */

    public function handle()
    {
        $backupDirectory = storage_path('app/public/backup');

        if (! File::isDirectory($backupDirectory)) {
            File::makeDirectory($backupDirectory, 0755, true);
        }

        $dumpPath = $this->resolveDumpPath();
        $database = config('database.connections.mysql.database');
        $username = config('database.connections.mysql.username');
        $password = config('database.connections.mysql.password');
        $host = config('database.connections.mysql.host');
        $port = config('database.connections.mysql.port');
        $filename = "backup-" . Carbon::now()->format('Y-m-d') . time() . ".sql";
        $backupPath = $backupDirectory . DIRECTORY_SEPARATOR . $filename;

        if (! $dumpPath || (! File::exists($dumpPath) && $dumpPath !== 'mysqldump')) {
            Log::error('Database backup failed: mysqldump binary was not found.', [
                'dump_path' => $dumpPath,
                'database' => $database,
                'host' => $host,
                'port' => $port,
            ]);

            $this->error('mysqldump was not found. Set DUMP_PATH to the full mysqldump.exe path.');

            return 1;
        }

        $command = [
            $dumpPath,
            '--user=' . $username,
            '--host=' . $host,
            '--port=' . $port,
        ];

        if ($password !== null && $password !== '') {
            $command[] = '--password=' . $password;
        }

        $command[] = $database;

        $exitCode = $this->runDumpCommand($command, $backupPath, $errorOutput);
        $fileExists = File::exists($backupPath);
        $fileSize = $fileExists ? File::size($backupPath) : 0;

        if ($exitCode !== 0 || ! $fileExists || $fileSize <= 0) {
            if ($fileExists) {
                File::delete($backupPath);
            }

            Log::error('Database backup failed.', [
                'exit_code' => $exitCode,
                'file_exists' => $fileExists,
                'file_size' => $fileSize,
                'dump_path' => $dumpPath,
                'database' => $database,
                'host' => $host,
                'port' => $port,
                'error' => trim($errorOutput),
            ]);

            $this->error('Database backup failed: ' . trim($errorOutput));

            return 1;
        }

        Log::info('Database backup created successfully.', [
            'file' => $filename,
            'file_size' => $fileSize,
            'exit_code' => $exitCode,
            'database' => $database,
            'host' => $host,
            'port' => $port,
        ]);

        $this->info('Database backup created successfully.');

        return 0;
    }

    private function resolveDumpPath()
    {
        $configuredPath = env('DUMP_PATH', 'mysqldump');

        if ($configuredPath && $configuredPath !== 'mysqldump') {
            return $configuredPath;
        }

        $laragonMatches = glob('C:/laragon/bin/mysql/mysql-*/bin/mysqldump.exe');

        if (! empty($laragonMatches)) {
            rsort($laragonMatches);

            return $laragonMatches[0];
        }

        return $configuredPath ?: 'mysqldump';
    }

    private function runDumpCommand(array $command, $backupPath, &$errorOutput)
    {
        $commandLine = implode(' ', array_map('escapeshellarg', $command));
        $descriptorSpec = [
            1 => ['file', $backupPath, 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = proc_open($commandLine, $descriptorSpec, $pipes);

        if (! is_resource($process)) {
            $errorOutput = 'Could not start mysqldump process.';

            return 1;
        }

        $errorOutput = stream_get_contents($pipes[2]);
        fclose($pipes[2]);

        return proc_close($process);
    }

}
