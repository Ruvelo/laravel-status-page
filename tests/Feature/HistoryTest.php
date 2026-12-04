<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class HistoryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-04 12:00:00'));
    }

    public function test_each_component_gets_one_bar_per_day_oldest_first(): void
    {
        Component::factory()->create(['name' => 'API']);

        $history = StatusPage::history();

        $this->assertSame(90, $history->days);
        $this->assertCount(1, $history->components);
        $days = $history->components[0]->days;
        $this->assertCount(90, $days);
        $this->assertSame('2026-09-06', $days[0]->date->toDateString());
        $this->assertSame('2026-12-04', $days[89]->date->toDateString());
        $this->assertSame(100.0, $history->components[0]->uptime);
        $this->assertSame('100%', $history->components[0]->uptimeLabel());
    }

    public function test_a_day_shows_the_worst_incident_that_touched_it(): void
    {
        $api = Component::factory()->create(['name' => 'API']);
        $web = Component::factory()->create(['name' => 'Dashboard']);

        Incident::factory()->impact(ComponentStatus::Degraded)->startedAt(Carbon::parse('2026-12-01 09:00'))->resolved(Carbon::parse('2026-12-01 10:00'))->affecting($api)->create(['title' => 'Slow']);
        Incident::factory()->impact(ComponentStatus::MajorOutage)->startedAt(Carbon::parse('2026-12-01 23:00'))->resolved(Carbon::parse('2026-12-02 01:00'))->affecting($api)->create(['title' => 'Down']);
        Maintenance::factory()->affecting($web)->create(['starts_at' => Carbon::parse('2026-11-30 02:00'), 'ends_at' => Carbon::parse('2026-11-30 03:00')]);

        $rows = StatusPage::history()->components;
        $api = collect($rows[0]->days)->keyBy(fn ($d) => $d->date->toDateString());
        $web = collect($rows[1]->days)->keyBy(fn ($d) => $d->date->toDateString());

        $this->assertSame(ComponentStatus::MajorOutage, $api['2026-12-01']->status);
        $this->assertSame(['Slow', 'Down'], $api['2026-12-01']->incidents);
        $this->assertSame(ComponentStatus::MajorOutage, $api['2026-12-02']->status, 'An incident over midnight marks both days.');
        $this->assertSame(ComponentStatus::Operational, $api['2026-12-03']->status);
        $this->assertSame(ComponentStatus::Maintenance, $web['2026-11-30']->status);
        $this->assertSame(ComponentStatus::Operational, $web['2026-12-01']->status);
        $this->assertSame(2, $rows[0]->daysWithIncidents());
        $this->assertStringContainsString('Major outage (Slow, Down)', $api['2026-12-01']->summary());
    }

    public function test_uptime_counts_outages_once_and_ignores_degraded(): void
    {
        $api = Component::factory()->create();

        // Two overlapping outages, 3 hours in all, and a degraded day that doesn't count.
        Incident::factory()->impact(ComponentStatus::MajorOutage)->startedAt(Carbon::parse('2026-12-01 10:00'))->resolved(Carbon::parse('2026-12-01 12:00'))->affecting($api)->create();
        Incident::factory()->impact(ComponentStatus::PartialOutage)->startedAt(Carbon::parse('2026-12-01 11:00'))->resolved(Carbon::parse('2026-12-01 13:00'))->affecting($api)->create();
        Incident::factory()->impact(ComponentStatus::Degraded)->startedAt(Carbon::parse('2026-11-20 10:00'))->resolved(Carbon::parse('2026-11-20 20:00'))->affecting($api)->create();

        $row = StatusPage::history()->components[0];
        $total = Carbon::parse('2026-12-04 12:00')->getTimestamp() - Carbon::parse('2026-09-06 00:00')->getTimestamp();

        $this->assertEqualsWithDelta(100 * (1 - 3 * 3600 / $total), $row->uptime, 0.0001);
        $this->assertSame('99.86%', $row->uptimeLabel());
    }

    public function test_an_open_incident_counts_until_now(): void
    {
        $api = Component::factory()->create();
        Incident::factory()->impact(ComponentStatus::MajorOutage)->startedAt(Carbon::parse('2026-12-04 11:00'))->affecting($api)->create();

        $row = StatusPage::history()->components[0];

        $this->assertSame(ComponentStatus::MajorOutage, $row->days[89]->status);
        $this->assertLessThan(100.0, $row->uptime);
    }

    public function test_days_follow_the_status_page_timezone(): void
    {
        config(['status-page.timezone' => 'America/New_York']);
        $api = Component::factory()->create();
        // 02:00 UTC on the 3rd is still the 2nd in New York.
        Incident::factory()->startedAt(Carbon::parse('2026-12-03 02:00'))->resolved(Carbon::parse('2026-12-03 03:00'))->affecting($api)->create();

        $days = collect(StatusPage::history()->components[0]->days)->keyBy(fn ($d) => $d->date->toDateString());

        $this->assertSame(ComponentStatus::Degraded, $days['2026-12-02']->status);
        $this->assertSame(ComponentStatus::Operational, $days['2026-12-03']->status);
    }

    public function test_the_page_draws_the_bars(): void
    {
        Component::factory()->create(['name' => 'API']);
        config(['status-page.history_days' => 30]);

        $html = $this->get('/status')->assertOk()->getContent();

        $this->assertSame(30, substr_count((string) $html, 'class="sp-bar-day'));
        $this->assertStringContainsString('API over the last 30 days: 100% uptime. Days with incidents: 0.', (string) $html);
    }
}
