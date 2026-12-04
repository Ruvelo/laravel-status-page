<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Listeners;

use Illuminate\Support\Facades\Notification;
use Ruvelo\StatusPage\Events\IncidentCreated;
use Ruvelo\StatusPage\Events\IncidentUpdated;
use Ruvelo\StatusPage\Events\MaintenanceScheduled;
use Ruvelo\StatusPage\Jobs\SendWebhook;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\Notifications\StatusUpdate;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Support\Presenter;

/**
 * Tells confirmed subscribers and your webhooks about new incidents,
 * incident updates and planned maintenance. Does nothing unless
 * subscriptions are on or webhooks are set.
 */
class SendStatusNotifications
{
    public function handle(IncidentCreated|IncidentUpdated|MaintenanceScheduled $event): void
    {
        [$name, $notification, $data] = match (true) {
            $event instanceof IncidentCreated => ['incident.created', new StatusUpdate($event->incident, $event->update), ['incident' => Presenter::incident($event->incident)]],
            $event instanceof IncidentUpdated => [$event->incident->isOpen() ? 'incident.updated' : 'incident.resolved', new StatusUpdate($event->incident, $event->update), ['incident' => Presenter::incident($event->incident)]],
            default => ['maintenance.scheduled', new StatusUpdate(maintenance: $event->maintenance), ['maintenance' => Presenter::maintenance($event->maintenance)]],
        };

        if (StatusPage::subscriptionsEnabled()) {
            Subscriber::query()->confirmed()->chunkById(200, function ($subscribers) use ($notification): void {
                Notification::send($subscribers, $notification);
            });
        }

        $payload = ['event' => $name, 'page' => ['name' => StatusPage::name(), 'url' => route('status-page.index')], ...$data];

        foreach (StatusPage::webhooks() as $url) {
            SendWebhook::dispatch($url, $payload);
        }
    }
}
