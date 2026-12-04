<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Models\Component;

/**
 * @extends Factory<Component>
 */
class ComponentFactory extends Factory
{
    protected $model = Component::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->randomElement(['API', 'Dashboard', 'Emails', 'Webhooks', 'Search', 'Billing', 'File uploads', 'Login']),
            'status' => ComponentStatus::Operational,
            'visible' => true,
        ];
    }

    public function status(ComponentStatus $status): static
    {
        return $this->state(['status' => $status]);
    }

    public function inGroup(string $group): static
    {
        return $this->state(['group' => $group]);
    }

    public function hidden(): static
    {
        return $this->state(['visible' => false]);
    }

    public function checking(string $url, int $expectedStatus = 200): static
    {
        return $this->state(['check_url' => $url, 'check_expected_status' => $expectedStatus]);
    }
}
