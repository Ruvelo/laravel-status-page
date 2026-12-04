<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Enums\IncidentState;
use Ruvelo\StatusPage\Events\IncidentCreated;
use Ruvelo\StatusPage\Events\IncidentDeleted;
use Ruvelo\StatusPage\Events\IncidentResolved;
use Ruvelo\StatusPage\Events\IncidentUpdated;
use Ruvelo\StatusPage\Exceptions\IncidentAlreadyResolved;
use Ruvelo\StatusPage\Exceptions\InvalidStatus;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class IncidentTest extends TestCase
{
    public function test_opening_an_incident_sets_the_components_it_affects(): void
    {
        Event::fake([IncidentCreated::class]);
        $api = Component::factory()->create(['name' => 'API']);
        $web = Component::factory()->create(['name' => 'Dashboard']);
        $mail = Component::factory()->create(['name' => 'Emails']);

        $incident = StatusPage::openIncident('Slow API', 'Looking into it.', ComponentStatus::Degraded, [$api->id => 'partial_outage', $web->id => 'degraded']);

        $this->assertSame(ComponentStatus::PartialOutage, $incident->impact, 'The impact is the worst component status.');
        $this->assertSame(IncidentState::Investigating, $incident->state);
        $this->assertTrue($incident->isOpen());
        $this->assertCount(1, $incident->updates);
        $this->assertSame(ComponentStatus::PartialOutage, StatusPage::statusOf($api));
        $this->assertSame(ComponentStatus::Degraded, StatusPage::statusOf($web));
        $this->assertSame(ComponentStatus::Operational, StatusPage::statusOf($mail));
        $this->assertSame(ComponentStatus::PartialOutage, StatusPage::overall());

        Event::assertDispatched(IncidentCreated::class, fn (IncidentCreated $e) => $e->incident->is($incident) && $e->update->body === 'Looking into it.');
    }

    public function test_a_list_of_components_gets_the_incident_impact(): void
    {
        $api = Component::factory()->create();

        $incident = StatusPage::openIncident('Down', 'Down.', 'major_outage', [$api]);

        $this->assertSame('major_outage', $incident->components->first()?->getAttribute('pivot')?->getAttribute('status'));
        $this->assertSame(ComponentStatus::MajorOutage, StatusPage::statusOf($api));
    }

    public function test_an_incident_without_components_still_sets_the_overall_status(): void
    {
        Component::factory()->create();

        StatusPage::openIncident('Something is off', 'Checking.', 'degraded');

        $this->assertSame(ComponentStatus::Degraded, StatusPage::overall());
    }

    public function test_updates_build_a_timeline_and_can_change_the_components(): void
    {
        Event::fake([IncidentUpdated::class, IncidentResolved::class]);
        $api = Component::factory()->create();
        $web = Component::factory()->create();
        $incident = StatusPage::openIncident('Errors', 'Looking.', 'degraded', [$api]);

        StatusPage::postUpdate($incident, 'Worse than we thought.', 'identified', [$api->id => 'major_outage', $web->id => 'degraded']);

        $incident->refresh();
        $this->assertSame(IncidentState::Identified, $incident->state);
        $this->assertSame(ComponentStatus::MajorOutage, $incident->impact);
        $this->assertSame(['Worse than we thought.', 'Looking.'], $incident->updates->pluck('body')->all());
        $this->assertSame(ComponentStatus::MajorOutage, StatusPage::statusOf($api));
        $this->assertSame(ComponentStatus::Degraded, StatusPage::statusOf($web));

        Event::assertDispatched(IncidentUpdated::class);
        Event::assertNotDispatched(IncidentResolved::class);
    }

    public function test_resolving_brings_components_back(): void
    {
        Event::fake([IncidentResolved::class]);
        $api = Component::factory()->create();
        $incident = StatusPage::openIncident('Errors', 'Looking.', 'major_outage', [$api]);

        StatusPage::resolve($incident);

        $this->assertFalse($incident->refresh()->isOpen());
        $this->assertSame(IncidentState::Resolved, $incident->state);
        $this->assertSame('This incident has been resolved.', $incident->updates->first()?->body);
        $this->assertSame(ComponentStatus::Operational, StatusPage::statusOf($api));
        $this->assertSame(ComponentStatus::Operational, StatusPage::overall());
        Event::assertDispatched(IncidentResolved::class);

        $this->expectException(IncidentAlreadyResolved::class);
        StatusPage::postUpdate($incident, 'Again?', 'investigating');
    }

    public function test_a_component_never_looks_better_than_its_own_status(): void
    {
        $api = Component::factory()->status(ComponentStatus::MajorOutage)->create();
        StatusPage::openIncident('Slow', 'Slow.', 'degraded', [$api]);

        $this->assertSame(ComponentStatus::MajorOutage, StatusPage::statusOf($api));
    }

    public function test_invalid_values_are_refused(): void
    {
        $this->expectException(InvalidStatus::class);

        StatusPage::openIncident('Bad', 'Bad.', 'operational');
    }

    public function test_an_incident_cant_start_resolved(): void
    {
        $this->expectException(InvalidStatus::class);

        StatusPage::openIncident('Bad', 'Bad.', 'degraded', [], 'resolved');
    }

    public function test_unknown_components_are_ignored(): void
    {
        $incident = StatusPage::openIncident('Hm', 'Hm.', 'degraded', [999 => 'major_outage']);

        $this->assertCount(0, $incident->components);
        $this->assertSame(ComponentStatus::Degraded, $incident->impact);
    }

    public function test_editing_and_deleting(): void
    {
        Event::fake([IncidentDeleted::class]);
        $incident = StatusPage::openIncident('Tpyo', 'Body.');

        StatusPage::editIncident($incident, ['title' => 'Typo', 'impact' => 'partial_outage']);
        $this->assertSame('Typo', $incident->refresh()->title);
        $this->assertCount(1, $incident->updates, 'Editing adds nothing to the timeline.');

        StatusPage::deleteIncident($incident);
        $this->assertSame(0, Incident::query()->count());
        Event::assertDispatched(IncidentDeleted::class);
    }

    public function test_the_overall_status_is_cached_and_cleared_on_change(): void
    {
        $api = Component::factory()->create();
        $this->assertSame(ComponentStatus::Operational, StatusPage::overall());

        // Changed behind the package's back: the cache still answers.
        $api->forceFill(['status' => ComponentStatus::MajorOutage])->save();
        $this->assertSame(ComponentStatus::Operational, StatusPage::overall());

        // Through the package: cleared at once.
        StatusPage::setStatus($api, 'partial_outage');
        $this->assertSame(ComponentStatus::PartialOutage, StatusPage::overall());
    }
}
