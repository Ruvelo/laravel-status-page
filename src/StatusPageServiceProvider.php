<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Ruvelo\StatusPage\Console\RunChecks;
use Ruvelo\StatusPage\Events\IncidentCreated;
use Ruvelo\StatusPage\Events\IncidentUpdated;
use Ruvelo\StatusPage\Events\MaintenanceScheduled;
use Ruvelo\StatusPage\Listeners\SendStatusNotifications;

class StatusPageServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/status-page.php', 'status-page');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'status-page');
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'status-page');

        // <x-status-page::badge />
        Blade::componentNamespace('Ruvelo\\StatusPage\\View\\Components', 'status-page');

        View::composer(['status-page::*', 'status-page::*.*'], function ($view): void {
            $view->with('canManage', StatusPage::canManage());
        });

        // The listener checks the config when it runs, so subscriptions and
        // webhooks switched on at runtime (and in tests) are respected.
        Event::listen([IncidentCreated::class, IncidentUpdated::class, MaintenanceScheduled::class], SendStatusNotifications::class);

        RateLimiter::for('status-page-subscribe', function (Request $request): Limit {
            return Limit::perMinute(max(1, (int) config('status-page.subscriptions.rate_limit', 5)))->by('status-page|'.$request->ip());
        });

        if (config('status-page.routes', true)) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        }

        if (config('status-page.run_migrations', true)) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([RunChecks::class]);

            $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
                $every = config('status-page.checks.every');

                if (StatusPage::checksEnabled() && is_numeric($every) && (int) $every > 0) {
                    $schedule->command('status-page:check')
                        ->cron('*/'.min(59, (int) $every).' * * * *')
                        ->withoutOverlapping();
                }
            });

            $this->publishes([
                __DIR__.'/../config/status-page.php' => config_path('status-page.php'),
            ], 'status-page-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/status-page'),
            ], 'status-page-views');

            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/status-page'),
            ], 'status-page-translations');

            $this->publishesMigrations([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'status-page-migrations');
        }
    }
}
