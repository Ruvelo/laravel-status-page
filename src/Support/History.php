<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Support;

use Carbon\CarbonImmutable;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\StatusPage;

/**
 * Daily bars for each visible component, worked out from incidents and
 * maintenance. Three queries for the whole page.
 */
final readonly class History
{
    /**
     * @param  list<ComponentHistory>  $components
     */
    public function __construct(
        public int $days,
        public CarbonImmutable $from,
        public array $components,
    ) {}

    public static function build(int $days): self
    {
        $now = CarbonImmutable::now();
        $from = $now->setTimezone(StatusPage::timezone())->startOfDay()->subDays($days - 1);

        $incidents = Incident::query()->overlapping(StatusPage::stored($from), StatusPage::stored($now))->with('components:id')->get();
        $maintenances = Maintenance::query()->overlapping(StatusPage::stored($from), StatusPage::stored($now))->with('components:id')->get();

        $histories = [];

        foreach (StatusPage::components() as $component) {
            /** @var list<array{CarbonImmutable, CarbonImmutable, ComponentStatus, string}> $spans */
            $spans = [];

            foreach ($incidents as $incident) {
                $affected = $incident->components->firstWhere('id', $component->id);
                if ($affected instanceof Component) {
                    $spans[] = [$incident->started_at->toImmutable(), ($incident->resolved_at ?? $now)->toImmutable(), $incident->statusFor($affected), $incident->title];
                }
            }

            foreach ($maintenances as $maintenance) {
                if ($maintenance->components->contains('id', $component->id)) {
                    $spans[] = [$maintenance->starts_at->toImmutable(), $maintenance->endsAt()->toImmutable(), ComponentStatus::Maintenance, $maintenance->title];
                }
            }

            $histories[] = new ComponentHistory($component, self::days($from, $days, $spans), self::uptime($from, $now, $spans));
        }

        return new self($days, $from, $histories);
    }

    /**
     * @param  list<array{CarbonImmutable, CarbonImmutable, ComponentStatus, string}>  $spans
     * @return list<Day>
     */
    private static function days(CarbonImmutable $from, int $count, array $spans): array
    {
        $days = [];

        for ($i = 0; $i < $count; $i++) {
            $start = $from->addDays($i);
            $end = $start->addDay();
            $status = ComponentStatus::Operational;
            $titles = [];

            foreach ($spans as [$spanStart, $spanEnd, $spanStatus, $title]) {
                if ($spanStart->lt($end) && $spanEnd->gt($start)) {
                    $status = ComponentStatus::worst($status, $spanStatus);
                    $titles[] = $title;
                }
            }

            $days[] = new Day($start, $status, array_values(array_unique($titles)));
        }

        return $days;
    }

    /**
     * The share of time from $from to $now without a partial or major
     * outage, with overlapping incidents counted once.
     *
     * @param  list<array{CarbonImmutable, CarbonImmutable, ComponentStatus, string}>  $spans
     */
    private static function uptime(CarbonImmutable $from, CarbonImmutable $now, array $spans): float
    {
        $total = $now->getTimestamp() - $from->getTimestamp();
        if ($total <= 0) {
            return 100.0;
        }

        $outages = [];
        foreach ($spans as [$start, $end, $status]) {
            if ($status->isOutage()) {
                $outages[] = [max($start->getTimestamp(), $from->getTimestamp()), min($end->getTimestamp(), $now->getTimestamp())];
            }
        }

        usort($outages, fn (array $a, array $b) => $a[0] <=> $b[0]);

        $down = 0;
        $cursor = $from->getTimestamp();
        foreach ($outages as [$start, $end]) {
            $start = max($start, $cursor);
            if ($end > $start) {
                $down += $end - $start;
                $cursor = $end;
            }
        }

        return max(0.0, 100 * (1 - $down / $total));
    }
}
