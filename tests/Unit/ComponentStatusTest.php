<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Ruvelo\StatusPage\Enums\ComponentStatus;

class ComponentStatusTest extends TestCase
{
    public function test_the_worst_status_wins(): void
    {
        $this->assertSame(ComponentStatus::Operational, ComponentStatus::worst());
        $this->assertSame(ComponentStatus::Maintenance, ComponentStatus::worst(ComponentStatus::Operational, ComponentStatus::Maintenance));
        $this->assertSame(ComponentStatus::Degraded, ComponentStatus::worst(ComponentStatus::Maintenance, ComponentStatus::Degraded));
        $this->assertSame(ComponentStatus::MajorOutage, ComponentStatus::worst(ComponentStatus::MajorOutage, ComponentStatus::PartialOutage, ComponentStatus::Operational));
    }

    public function test_only_partial_and_major_outages_count_as_downtime(): void
    {
        $this->assertSame(
            [ComponentStatus::PartialOutage, ComponentStatus::MajorOutage],
            array_values(array_filter(ComponentStatus::cases(), fn (ComponentStatus $s) => $s->isOutage())),
        );
    }

    public function test_every_status_has_a_tone(): void
    {
        $this->assertSame(['success', 'info', 'warning', 'orange', 'danger'], array_map(fn (ComponentStatus $s) => $s->tone(), ComponentStatus::cases()));
    }
}
