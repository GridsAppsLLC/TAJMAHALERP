<?php

namespace App\Console;

use App\Console\Commands\DatabaseBackUp;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Http\Controllers\BaseController;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
        DatabaseBackUp::class,
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {

        if (config('backup.multi_cloud_enabled')) {
            $log = storage_path('logs/multi-cloud-backup.log');
            $schedule->command('backup:multi-cloud --only-db')->everyFifteenMinutes()
                ->withoutOverlapping()->runInBackground()->appendOutputTo($log);
            $schedule->command('backup:multi-cloud')->dailyAt('03:39')
                ->withoutOverlapping()->runInBackground()->appendOutputTo($log);
            $schedule->command('backup:multi-cloud --sync-only')->cron('2-59/5 * * * *')
                ->withoutOverlapping()->runInBackground()->appendOutputTo($log);
            $schedule->command('backup:monitor')->hourly()->withoutOverlapping()
                ->runInBackground()->appendOutputTo($log);
            return;
        }

        $schedule->command('database:backup')->weekly();
        $schedule->command('backup:run')->monthly();

    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
