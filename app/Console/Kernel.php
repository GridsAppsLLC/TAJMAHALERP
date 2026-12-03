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

        if (config('erp_backup.enabled')) {
            // The 02:15 run is a full backup; other hours are database-only.
            $schedule->command('erp:backup --scheduled')
                ->hourlyAt(15)
                ->withoutOverlapping(180)
                ->appendOutputTo(storage_path('logs/erp-backup-scheduler.log'));

            $schedule->command('erp:backup --check')
                ->everyFifteenMinutes()
                ->withoutOverlapping(15)
                ->appendOutputTo(storage_path('logs/erp-backup-health.log'));
        }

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
