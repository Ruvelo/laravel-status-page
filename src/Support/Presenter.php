<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Support;

use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\IncidentUpdate;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\StatusPage;

/**
 * The JSON shapes of /status.json and the webhooks. Only what the public
 * page shows: no check URLs, no subscriber data.
 */
final class Presenter
{
    /**
     * @return array<string, mixed>
     */
    public static function summary(): array
    {
        $overall = StatusPage::overall();

        return [
            'page' => [
                'name' => StatusPage::name(),
                'url' => route('status-page.index'),
                'updated_at' => now()->toIso8601String(),
            ],
            'status' => self::status($overall, $overall->headline()),
            'components' => StatusPage::components()->map(fn (Component $c) => self::component($c))->values()->all(),
            'incidents' => StatusPage::activeIncidents()->map(fn (Incident $i) => self::incident($i))->values()->all(),
            'maintenances' => StatusPage::upcomingMaintenance()->map(fn (Maintenance $m) => self::maintenance($m))->values()->all(),
        ];
    }

    /**
     * @return array{indicator: string, description: string}
     */
    public static function status(ComponentStatus $status, ?string $description = null): array
    {
        return ['indicator' => $status->value, 'description' => $description ?? $status->label()];
    }

    /**
     * @return array<string, mixed>
     */
    public static function component(Component $component): array
    {
        $status = $component->getAttribute('current_status');
        $status = $status instanceof ComponentStatus ? $status : StatusPage::statusOf($component);

        return [
            'id' => $component->id,
            'name' => $component->name,
            'description' => $component->description,
            'group' => $component->group,
            'status' => $status->value,
            'status_label' => $status->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function incident(Incident $incident): array
    {
        return [
            'id' => $incident->id,
            'title' => $incident->title,
            'impact' => $incident->impact->value,
            'state' => $incident->state->value,
            'state_label' => $incident->state->label(),
            'started_at' => $incident->started_at->toIso8601String(),
            'resolved_at' => $incident->resolved_at?->toIso8601String(),
            'url' => $incident->url(),
            'components' => $incident->publicComponents()->map(fn (Component $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'status' => $incident->statusFor($c)->value,
            ])->values()->all(),
            'updates' => $incident->updates->map(fn (IncidentUpdate $u) => [
                'state' => $u->state->value,
                'body' => $u->body,
                'created_at' => $u->created_at->toIso8601String(),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function maintenance(Maintenance $maintenance): array
    {
        return [
            'id' => $maintenance->id,
            'title' => $maintenance->title,
            'body' => $maintenance->body,
            'state' => $maintenance->state()->value,
            'starts_at' => $maintenance->starts_at->toIso8601String(),
            'ends_at' => $maintenance->endsAt()->toIso8601String(),
            'url' => $maintenance->url(),
            'components' => $maintenance->publicComponents()->map(fn (Component $c) => ['id' => $c->id, 'name' => $c->name])->values()->all(),
        ];
    }
}
