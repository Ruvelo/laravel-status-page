<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Support;

use Ruvelo\StatusPage\Models\Component;

/**
 * A component's daily bars and its uptime over the same days.
 */
final readonly class ComponentHistory
{
    /**
     * @param  list<Day>  $days  oldest first
     * @param  float  $uptime  percent of the time without a partial or major outage
     */
    public function __construct(
        public Component $component,
        public array $days,
        public float $uptime,
    ) {}

    /**
     * "99.95%", never rounded up to 100 when there was downtime.
     */
    public function uptimeLabel(): string
    {
        $value = $this->uptime >= 100 ? 100 : floor($this->uptime * 100) / 100;

        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.').'%';
    }

    public function daysWithIncidents(): int
    {
        return count(array_filter($this->days, fn (Day $day) => $day->incidents !== []));
    }
}
