<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Ruvelo\StatusPage\Http\Controllers\FeedController;
use Ruvelo\StatusPage\Http\Controllers\Manage;
use Ruvelo\StatusPage\Http\Controllers\StatusController;
use Ruvelo\StatusPage\Http\Controllers\SubscriberController;
use Ruvelo\StatusPage\Http\Middleware\AuthorizeManaging;
use Ruvelo\StatusPage\Http\Middleware\FallBackToOwnPage;

$path = trim((string) config('status-page.path', 'status'), '/');

Route::group([
    'domain' => config('status-page.domain'),
    'middleware' => [...(array) config('status-page.middleware', ['web']), FallBackToOwnPage::class],
    'as' => 'status-page.',
], function () use ($path) {
    // /status.json sits next to the page rather than under it.
    if (config('status-page.json.enabled', true)) {
        Route::get(($path === '' ? 'status' : $path).'.json', [FeedController::class, 'json'])->name('json');
    }

    Route::prefix($path)->group(function () {
        Route::get('/', [StatusController::class, 'index'])->name('index');
        Route::get('/history', [StatusController::class, 'history'])->name('history');
        Route::get('/incidents/{incident}', [StatusController::class, 'incident'])->name('incidents.show');
        Route::get('/maintenance/{maintenance}', [StatusController::class, 'maintenance'])->name('maintenances.show');
        Route::get('/feed.atom', [FeedController::class, 'atom'])->name('feed.atom');
        Route::get('/feed.rss', [FeedController::class, 'rss'])->name('feed.rss');

        // Subscriptions answer 404 while they're off.
        Route::post('/subscribe', [SubscriberController::class, 'store'])->middleware('throttle:status-page-subscribe')->name('subscribe');
        Route::middleware('signed')->group(function () {
            Route::get('/subscribers/{subscriber}/confirm', [SubscriberController::class, 'showConfirm'])->name('subscribers.confirm');
            Route::post('/subscribers/{subscriber}/confirm', [SubscriberController::class, 'confirm']);
            Route::get('/subscribers/{subscriber}/unsubscribe', [SubscriberController::class, 'showUnsubscribe'])->name('subscribers.unsubscribe');
            Route::post('/subscribers/{subscriber}/unsubscribe', [SubscriberController::class, 'unsubscribe']);
        });

        Route::prefix('manage')->as('manage.')
            ->middleware([...(array) config('status-page.manage_middleware', []), AuthorizeManaging::class])
            ->group(function () {
                Route::get('/', fn () => redirect()->route('status-page.manage.incidents'))->name('home');

                Route::get('/incidents', [Manage\IncidentController::class, 'index'])->name('incidents');
                Route::get('/incidents/new', [Manage\IncidentController::class, 'create'])->name('incidents.create');
                Route::post('/incidents', [Manage\IncidentController::class, 'store'])->name('incidents.store');
                Route::get('/incidents/{incident}', [Manage\IncidentController::class, 'edit'])->name('incidents.edit');
                Route::put('/incidents/{incident}', [Manage\IncidentController::class, 'update'])->name('incidents.update');
                Route::post('/incidents/{incident}/updates', [Manage\IncidentController::class, 'postUpdate'])->name('incidents.updates.store');
                Route::post('/incidents/{incident}/resolve', [Manage\IncidentController::class, 'resolve'])->name('incidents.resolve');
                Route::delete('/incidents/{incident}', [Manage\IncidentController::class, 'destroy'])->name('incidents.destroy');

                Route::get('/components', [Manage\ComponentController::class, 'index'])->name('components');
                Route::post('/components', [Manage\ComponentController::class, 'store'])->name('components.store');
                Route::get('/components/{component}', [Manage\ComponentController::class, 'edit'])->name('components.edit');
                Route::put('/components/{component}', [Manage\ComponentController::class, 'update'])->name('components.update');
                Route::delete('/components/{component}', [Manage\ComponentController::class, 'destroy'])->name('components.destroy');

                Route::get('/maintenance', [Manage\MaintenanceController::class, 'index'])->name('maintenances');
                Route::get('/maintenance/new', [Manage\MaintenanceController::class, 'create'])->name('maintenances.create');
                Route::post('/maintenance', [Manage\MaintenanceController::class, 'store'])->name('maintenances.store');
                Route::get('/maintenance/{maintenance}', [Manage\MaintenanceController::class, 'edit'])->name('maintenances.edit');
                Route::put('/maintenance/{maintenance}', [Manage\MaintenanceController::class, 'update'])->name('maintenances.update');
                Route::post('/maintenance/{maintenance}/complete', [Manage\MaintenanceController::class, 'complete'])->name('maintenances.complete');
                Route::post('/maintenance/{maintenance}/cancel', [Manage\MaintenanceController::class, 'cancel'])->name('maintenances.cancel');
                Route::delete('/maintenance/{maintenance}', [Manage\MaintenanceController::class, 'destroy'])->name('maintenances.destroy');

                Route::get('/subscribers', [Manage\SubscriberController::class, 'index'])->name('subscribers');
                Route::delete('/subscribers/{subscriber}', [Manage\SubscriberController::class, 'destroy'])->name('subscribers.destroy');
            });
    });
});
