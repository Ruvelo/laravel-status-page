<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Enums\MaintenanceState;
use Ruvelo\StatusPage\Events\MaintenanceScheduled;
use Ruvelo\StatusPage\Events\MaintenanceUpdated;
use Ruvelo\StatusPage\Exceptions\InvalidSchedule;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class MaintenanceTest extends TestCase
{
    public function test_a_window_moves_from_scheduled_to_in_progress_to_completed_on_its_own(): void
    {
        Event::fake([MaintenanceScheduled::class]);
        $this->travelTo(Carbon::parse('2026-12-04 10:00:00'));
        $db = Component::factory()->create(['name' => 'Database']);

        $maintenance = StatusPage::scheduleMaintenance('Upgrade', 'Postgres 18', Carbon::parse('2026-12-05 02:00'), Carbon::parse('2026-12-05 04:00'), [$db]);

        Event::assertDispatched(MaintenanceScheduled::class);
        $this->assertSame(MaintenanceState::Scheduled, $maintenance->state());
        $this->assertSame(ComponentStatus::Operational, StatusPage::statusOf($db));
        $this->assertCount(1, StatusPage::upcomingMaintenance());

        $this->travelTo(Carbon::parse('2026-12-05 02:30'));
        StatusPage::flush();
        $this->assertSame(MaintenanceState::InProgress, $maintenance->state());
        $this->assertSame(ComponentStatus::Maintenance, StatusPage::statusOf($db));
        $this->assertSame(ComponentStatus::Maintenance, StatusPage::overall());

        $this->travelTo(Carbon::parse('2026-12-05 04:00:01'));
        StatusPage::flush();
        $this->assertSame(MaintenanceState::Completed, $maintenance->state());
        $this->assertSame(ComponentStatus::Operational, StatusPage::statusOf($db));
        $this->assertCount(0, StatusPage::upcomingMaintenance());
    }

    public function test_an_outage_during_maintenance_shows_the_outage(): void
    {
        $db = Component::factory()->create();
        StatusPage::scheduleMaintenance('Upgrade', null, now()->subMinute(), now()->addHour(), [$db]);
        StatusPage::openIncident('Down', 'Down.', 'major_outage', [$db]);

        $this->assertSame(ComponentStatus::MajorOutage, StatusPage::statusOf($db));
    }

    public function test_completing_early_and_cancelling(): void
    {
        Event::fake([MaintenanceUpdated::class]);
        $db = Component::factory()->create();
        $running = StatusPage::scheduleMaintenance('Upgrade', null, now()->subMinute(), now()->addHour(), [$db]);
        $planned = StatusPage::scheduleMaintenance('Later', null, now()->addDay(), now()->addDay()->addHour());

        StatusPage::completeMaintenance($running);
        $this->assertSame(MaintenanceState::Completed, $running->state());
        $this->assertTrue($running->endsAt()->lte(now()));
        $this->assertSame(ComponentStatus::Operational, StatusPage::statusOf($db));

        StatusPage::cancelMaintenance($planned);
        $this->assertSame(MaintenanceState::Cancelled, $planned->state());
        $this->assertCount(0, StatusPage::upcomingMaintenance());

        Event::assertDispatchedTimes(MaintenanceUpdated::class, 2);
    }

    public function test_a_window_must_end_after_it_starts(): void
    {
        $this->expectException(InvalidSchedule::class);

        StatusPage::scheduleMaintenance('Backwards', null, now()->addHour(), now());
    }

    public function test_updating_a_window(): void
    {
        $a = Component::factory()->create();
        $b = Component::factory()->create();
        $maintenance = StatusPage::scheduleMaintenance('Upgrade', null, now()->addDay(), now()->addDay()->addHour(), [$a]);

        StatusPage::updateMaintenance($maintenance, ['title' => 'Bigger upgrade', 'ends_at' => now()->addDay()->addHours(3)], [$b]);

        $maintenance->refresh();
        $this->assertSame('Bigger upgrade', $maintenance->title);
        $this->assertSame([$b->id], $maintenance->components->pluck('id')->all());
        $this->assertEqualsWithDelta(now()->addDay()->addHours(3)->getTimestamp(), $maintenance->ends_at->getTimestamp(), 2);
    }

    public function test_times_given_in_another_timezone_are_stored_right(): void
    {
        $start = Carbon::parse('2026-12-05 03:00', 'Europe/Paris');

        $maintenance = StatusPage::scheduleMaintenance('Upgrade', null, $start, $start->copy()->addHour());

        $this->assertSame('2026-12-05 02:00:00', $maintenance->refresh()->getRawOriginal('starts_at'));
    }
}
