<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Database\Factories;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Enums\IncidentState;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;

/**
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    protected $model = Incident::class;

    public function definition(): array
    {
        return [
            'title' => 'Elevated error rates',
            'impact' => ComponentStatus::Degraded,
            'state' => IncidentState::Investigating,
            'started_at' => Carbon::now()->subHour(),
        ];
    }

    public function impact(ComponentStatus $impact): static
    {
        return $this->state(['impact' => $impact]);
    }

    public function startedAt(DateTimeInterface $at): static
    {
        return $this->state(['started_at' => $at]);
    }

    public function resolved(?DateTimeInterface $at = null): static
    {
        return $this->state(fn (array $attributes) => [
            'state' => IncidentState::Resolved,
            'resolved_at' => $at ?? Carbon::now(),
        ]);
    }

    /**
     * Affects these components, each with the incident's impact.
     */
    public function affecting(Component ...$components): static
    {
        return $this->afterCreating(function (Incident $incident) use ($components): void {
            foreach ($components as $component) {
                $incident->components()->attach($component->id, ['status' => $incident->impact->value]);
            }
        });
    }

    /**
     * With a first update in its timeline.
     */
    public function withUpdate(string $body = 'We are looking into it.'): static
    {
        return $this->afterCreating(function (Incident $incident) use ($body): void {
            $incident->updates()->create(['state' => $incident->state, 'body' => $body, 'created_at' => $incident->started_at, 'updated_at' => $incident->started_at]);
        });
    }
}
