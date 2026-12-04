<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class StatusPageTest extends TestCase
{
    public function test_an_empty_page_says_all_is_well(): void
    {
        $this->get('/status')
            ->assertOk()
            ->assertSee('All systems operational')
            ->assertSee('No components yet.')
            ->assertSee('Halyard status');
    }

    public function test_it_shows_components_grouped_with_their_status(): void
    {
        Component::factory()->inGroup('Core')->create(['name' => 'API']);
        Component::factory()->inGroup('Core')->create(['name' => 'Dashboard', 'description' => 'The web app']);
        Component::factory()->create(['name' => 'Emails', 'status' => ComponentStatus::Degraded]);
        Component::factory()->hidden()->create(['name' => 'Secret thing']);

        $this->get('/status')
            ->assertOk()
            ->assertSeeInOrder(['Core', 'API', 'Operational', 'Dashboard', 'The web app', 'Emails', 'Degraded performance'])
            ->assertSee('Some systems are slower than usual')
            ->assertDontSee('Secret thing');
    }

    public function test_active_incidents_show_with_their_timeline(): void
    {
        $api = Component::factory()->create(['name' => 'API']);

        $incident = StatusPage::openIncident('Elevated API errors', 'We are looking into it.', 'partial_outage', [$api]);
        StatusPage::postUpdate($incident, 'A bad deploy; rolling back.', 'identified');

        $this->get('/status')
            ->assertOk()
            ->assertSee('Some systems are down')
            ->assertSee('Current incidents')
            ->assertSeeInOrder(['Elevated API errors', 'Identified', 'A bad deploy; rolling back.', 'Investigating', 'We are looking into it.'])
            ->assertSee('Affects: API');

        $this->get('/status/incidents/'.$incident->id)
            ->assertOk()
            ->assertSee('Elevated API errors')
            ->assertSee('API · Partial outage');
    }

    public function test_maintenance_shows_scheduled_and_in_progress(): void
    {
        $db = Component::factory()->create(['name' => 'Database']);
        Maintenance::factory()->affecting($db)->create(['title' => 'Planned upgrade']);
        Maintenance::factory()->inProgress()->affecting($db)->create(['title' => 'Network work']);

        $this->get('/status')
            ->assertOk()
            ->assertSee('Maintenance in progress')
            ->assertSeeInOrder(['Network work', 'In progress', 'Planned upgrade', 'Scheduled'])
            ->assertSee('Under maintenance');
    }

    public function test_past_incidents_and_the_archive(): void
    {
        Incident::factory()->resolved(now()->subDays(20)->addHour())->startedAt(now()->subDays(20))->withUpdate('Old news')->create(['title' => 'Old outage']);
        Incident::factory()->resolved()->withUpdate('Fixed it')->create(['title' => 'Recent hiccup']);

        $this->get('/status')
            ->assertSee('Past incidents')
            ->assertSee('Recent hiccup')
            ->assertDontSee('Old outage')
            ->assertSee('No incidents reported.');

        $this->get('/status/history')
            ->assertOk()
            ->assertSeeInOrder(['Recent hiccup', 'Old outage']);
    }

    public function test_escapes_everything(): void
    {
        StatusPage::openIncident('<script>alert(1)</script>', '<img src=x onerror=alert(1)>');

        $this->get('/status')
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('<img src=x', false);
    }
}
