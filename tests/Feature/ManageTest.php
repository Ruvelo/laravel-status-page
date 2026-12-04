<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Auth\Access\Gate as AccessGate;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Enums\IncidentState;
use Ruvelo\StatusPage\Enums\MaintenanceState;
use Ruvelo\StatusPage\Http\Middleware\AuthorizeManaging;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class ManageTest extends TestCase
{
    public function test_nobody_gets_in_until_the_gate_is_defined(): void
    {
        // A fresh gate, as in an app that hasn't defined status-page-manage.
        $this->app->instance(GateContract::class, new AccessGate($this->app, fn () => auth()->user()));

        $this->actingAs($this->admin())->get('/status/manage/incidents')->assertForbidden();
    }

    public function test_guests_are_sent_to_login_or_refused(): void
    {
        $this->get('/status/manage/incidents')->assertForbidden();
        $this->getJson('/status/manage/incidents')->assertUnauthorized();

        Route::get('/login', fn () => 'login')->name('login');
        $this->app['router']->getRoutes()->refreshNameLookups();

        $this->get('/status/manage/incidents')->assertRedirect('/login');
    }

    public function test_people_outside_the_gate_are_refused(): void
    {
        $this->actingAs($this->user())->get('/status/manage/incidents')->assertForbidden();
        $this->actingAs($this->user('Bob Smith'))->post('/status/manage/components', ['name' => 'API'])->assertForbidden();
        $this->assertSame(0, Component::query()->count());
    }

    public function test_managers_see_the_manage_link_and_others_dont(): void
    {
        $this->get('/status')->assertDontSee('/status/manage/incidents');
        $this->actingAs($this->admin())->get('/status')->assertSee('/status/manage/incidents');
    }

    public function test_managing_components(): void
    {
        $this->actingAs($this->admin());

        $this->get('/status/manage/components')->assertOk()->assertSee('No components yet.');

        $this->post('/status/manage/components', [
            'name' => 'API', 'group' => 'Core', 'description' => 'Public REST API', 'status' => 'operational', 'visible' => '1',
            'check_url' => 'https://api.example.com/up', 'check_expected_status' => '200', 'check_timeout' => '5',
        ])->assertRedirect('/status/manage/components');

        $api = Component::query()->sole();
        $this->assertSame('Core', $api->group);
        $this->assertSame('https://api.example.com/up', $api->check_url);
        $this->assertTrue($api->visible);

        $this->get('/status/manage/components/'.$api->id)->assertOk()->assertSee('Public REST API');

        $this->put('/status/manage/components/'.$api->id, ['name' => 'Public API', 'status' => 'degraded', 'visible' => '0', 'group' => ''])
            ->assertRedirect('/status/manage/components');
        $api->refresh();
        $this->assertSame('Public API', $api->name);
        $this->assertSame(ComponentStatus::Degraded, $api->status);
        $this->assertFalse($api->visible);
        $this->assertNull($api->group);
        $this->assertNull($api->check_url);

        $this->post('/status/manage/components', ['name' => '', 'check_url' => 'javascript:alert(1)'])->assertSessionHasErrors(['name', 'check_url']);

        $this->delete('/status/manage/components/'.$api->id)->assertRedirect();
        $this->assertSame(0, Component::query()->count());
    }

    public function test_reporting_updating_and_resolving_an_incident(): void
    {
        $this->actingAs($this->admin());
        $api = Component::factory()->create(['name' => 'API']);
        $web = Component::factory()->create(['name' => 'Dashboard']);

        $this->get('/status/manage/incidents/new')->assertOk()->assertSee('Report an incident');

        $this->post('/status/manage/incidents', [
            'title' => 'API errors',
            'body' => 'Investigating elevated errors.',
            'impact' => 'partial_outage',
            'state' => 'investigating',
            'started_at' => '2026-12-04T09:30',
            'components' => [$api->id => 'partial_outage', $web->id => ''],
        ])->assertRedirect();

        $incident = Incident::query()->sole();
        $this->assertSame([$api->id], $incident->components->pluck('id')->all());
        $this->assertSame('2026-12-04 09:30:00', $incident->getRawOriginal('started_at'));

        $this->get('/status/manage/incidents')->assertOk()->assertSee('API errors');
        $this->get('/status/manage/incidents/'.$incident->id)->assertOk()->assertSee('Investigating elevated errors.');

        $this->post('/status/manage/incidents/'.$incident->id.'/updates', [
            'body' => 'Fix deployed, watching.',
            'state' => 'monitoring',
            'components' => [$api->id => 'degraded', $web->id => 'degraded'],
        ])->assertRedirect();

        $incident->refresh();
        $this->assertSame(IncidentState::Monitoring, $incident->state);
        $this->assertCount(2, $incident->components);
        $this->assertSame(ComponentStatus::Degraded, StatusPage::statusOf($web));

        $this->put('/status/manage/incidents/'.$incident->id, ['title' => 'API and dashboard errors', 'impact' => 'degraded', 'started_at' => '2026-12-04T09:00'])->assertRedirect();
        $this->assertSame('API and dashboard errors', $incident->refresh()->title);

        $this->post('/status/manage/incidents/'.$incident->id.'/updates', ['body' => 'Still watching.', 'state' => 'monitoring'])->assertRedirect();
        $this->assertCount(2, $incident->refresh()->components, 'An update without the components field leaves them as they are.');

        $this->post('/status/manage/incidents/'.$incident->id.'/resolve', ['body' => 'All good now.'])->assertRedirect();
        $this->assertFalse($incident->refresh()->isOpen());
        $this->assertSame('All good now.', $incident->updates->first()?->body);

        $this->post('/status/manage/incidents/'.$incident->id.'/updates', ['body' => 'More?', 'state' => 'monitoring'])->assertStatus(409);

        $this->delete('/status/manage/incidents/'.$incident->id)->assertRedirect('/status/manage/incidents');
        $this->assertSame(0, Incident::query()->count());
    }

    public function test_incident_forms_are_validated(): void
    {
        $this->actingAs($this->admin());

        $this->post('/status/manage/incidents', ['title' => '', 'body' => '', 'impact' => 'operational', 'state' => 'resolved'])
            ->assertSessionHasErrors(['title', 'body', 'impact', 'state']);
    }

    public function test_scheduling_completing_and_cancelling_maintenance(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 10:00'));
        $this->actingAs($this->admin());
        $db = Component::factory()->create(['name' => 'Database']);

        $this->get('/status/manage/maintenance/new')->assertOk();
        $this->post('/status/manage/maintenance', [
            'title' => 'Upgrade', 'body' => 'Postgres 18', 'starts_at' => '2026-12-04T09:00', 'ends_at' => '2026-12-04T12:00', 'components' => [$db->id],
        ])->assertRedirect('/status/manage/maintenance');
        $this->post('/status/manage/maintenance', [
            'title' => 'Backwards', 'starts_at' => '2026-12-05T09:00', 'ends_at' => '2026-12-05T08:00',
        ])->assertSessionHasErrors('ends_at');

        $maintenance = Maintenance::query()->sole();
        $this->assertSame(MaintenanceState::InProgress, $maintenance->state());
        $this->get('/status/manage/maintenance/'.$maintenance->id)->assertOk()->assertSee('Postgres 18');
        $this->get('/status/maintenance/'.$maintenance->id)->assertOk()->assertSee('Upgrade')->assertSee('In progress')->assertSee('Affects: Database');
        $this->get('/status/manage/maintenance')->assertOk()->assertSee('Upgrade')->assertSee('Complete now');

        $this->post('/status/manage/maintenance/'.$maintenance->id.'/complete')->assertRedirect();
        $this->assertSame(MaintenanceState::Completed, $maintenance->refresh()->state());

        $this->put('/status/manage/maintenance/'.$maintenance->id, ['title' => 'Upgrade 2', 'starts_at' => '2026-12-06T09:00', 'ends_at' => '2026-12-06T10:00'])->assertRedirect();
        $this->assertSame('Upgrade 2', $maintenance->refresh()->title);
        $this->assertSame([], $maintenance->components->pluck('id')->all());

        $this->post('/status/manage/maintenance/'.$maintenance->id.'/cancel')->assertRedirect();
        $this->assertSame(MaintenanceState::Cancelled, $maintenance->refresh()->state());

        $this->delete('/status/manage/maintenance/'.$maintenance->id)->assertRedirect();
        $this->assertSame(0, Maintenance::query()->count());
    }

    public function test_dates_in_forms_are_read_in_the_status_page_timezone(): void
    {
        config(['status-page.timezone' => 'Europe/Paris']);
        $this->actingAs($this->admin());

        $this->post('/status/manage/maintenance', ['title' => 'Upgrade', 'starts_at' => '2026-12-10T03:00', 'ends_at' => '2026-12-10T04:00'])->assertRedirect();

        $this->assertSame('2026-12-10 02:00:00', Maintenance::query()->sole()->getRawOriginal('starts_at'));
    }

    public function test_every_manage_route_is_behind_the_gate(): void
    {
        $manage = array_filter(Route::getRoutes()->getRoutes(), fn ($route) => str_starts_with((string) $route->getName(), 'status-page.manage.'));

        $this->assertNotEmpty($manage);
        foreach ($manage as $route) {
            $this->assertContains(AuthorizeManaging::class, $route->middleware(), (string) $route->getName());
        }
    }
}
