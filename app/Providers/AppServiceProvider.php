<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Support\Facades\Event;
use Laravel\Passport\Console\ClientCommand;
use Laravel\Passport\Console\InstallCommand;
use Laravel\Passport\Console\KeysCommand;
use Laravel\Passport\Passport;
use Illuminate\Support\Facades\Schema;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
        if ($this->app->environment('local')) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);

        // Guard direct Artisan invocations as well as the external cron wrapper.
        // Read-only diagnostics and schedule:finish remain available.
        Event::listen(CommandStarting::class, function (CommandStarting $event) {
            $command = (string) $event->command;
            $protected = in_array($command, [
                'schedule:run', 'schedule:work',
                'queue:work', 'queue:listen', 'queue:retry',
                'reservations:expire', 'erp:backup', 'backup:multi-cloud',
                'backup:monitor', 'backup:run', 'backup:clean',
                'passport:install', 'passport:keys', 'passport:client',
                'db:seed', 'db:wipe',
            ], true) || $command === 'migrate'
                || (strpos($command, 'migrate:') === 0 && $command !== 'migrate:status');

            if ($protected && !$this->app->make(\App\Support\HaRoleGuard::class)->allowsPrimaryWork()) {
                throw new \RuntimeException('Taj Mahal HA: command blocked on inactive or unsafe node.');
            }
        });

        // The package cleanup strategy has no knowledge of cloud verification.
        // Block direct cleanup in multi-cloud mode; the shared-lock command is
        // the only supported local retention path.
        Event::listen(CommandStarting::class, function (CommandStarting $event) {
            if ($event->command === 'backup:clean' && config('backup.multi_cloud_enabled')) {
                throw new \RuntimeException('Direct backup:clean is disabled in multi-cloud mode; use backup:multi-cloud --sync-only.');
            }
        });
         /*ADD THIS LINES*/
        $this->commands([
            InstallCommand::class,
            ClientCommand::class,
            KeysCommand::class,
        ]);
    }
}
