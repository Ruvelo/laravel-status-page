<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Maintenance;

/**
 * @extends Factory<Maintenance>
 */
class MaintenanceFactory extends Factory
{
    protected $model = Maintenance::class;

    public function definition(): array
    {
        return [
            'title' => 'Database upgrade',
            'body' => 'We are upgrading our primary database.',
            'starts_at' => Carbon::now()->addDay(),
            'ends_at' => Carbon::now()->addDay()->addHours(2),
        ];
    }

    public function inProgress(): static
    {
        return $this->state(['starts_at' => Carbon::now()->subMinutes(30), 'ends_at' => Carbon::now()->addMinutes(90)]);
    }

    public function completed(): static
    {
        return $this->state(['starts_at' => Carbon::now()->subDays(2), 'ends_at' => Carbon::now()->subDays(2)->addHours(2)]);
    }

    public function affecting(Component ...$components): static
    {
        return $this->afterCreating(function (Maintenance $maintenance) use ($components): void {
            $maintenance->components()->attach(array_map(fn (Component $c) => $c->id, $components));
        });
    }
}
