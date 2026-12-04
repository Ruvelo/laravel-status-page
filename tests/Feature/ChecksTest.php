<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Events\CheckFailed;
use Ruvelo\StatusPage\Events\CheckRecovered;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\StatusPage;
use Ruvelo\StatusPage\Tests\TestCase;

class ChecksTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['status-page.checks.enabled' => true, 'status-page.checks.failures' => 3]);
    }

    public function test_checks_are_off_by_default(): void
    {
        config(['status-page.checks.enabled' => false]);
        Http::fake();
        Component::factory()->checking('https://api.example.com/up')->create();

        $this->artisan('status-page:check')->expectsOutputToContain('Checks are off')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_a_passing_check_is_recorded(): void
    {
        Http::fake(['api.example.com/*' => Http::response('ok', 200)]);
        $api = Component::factory()->checking('https://api.example.com/up')->create(['name' => 'API']);
        Component::factory()->create(['name' => 'No check']);

        $this->artisan('status-page:check')->assertSuccessful();

        $api->refresh();
        $this->assertTrue($api->check_ok);
        $this->assertSame(0, $api->check_failures);
        $this->assertNotNull($api->checked_at);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.example.com/up' && $request->hasHeader('User-Agent', 'StatusPageCheck/1.0'));
    }

    public function test_an_incident_opens_after_n_failures_in_a_row_and_resolves_on_recovery(): void
    {
        Event::fake([CheckFailed::class, CheckRecovered::class]);
        $up = false;
        Http::fake(function () use (&$up) {
            return $up ? Http::response('ok') : Http::response('nope', 503);
        });
        $api = Component::factory()->checking('https://api.example.com/up')->create(['name' => 'API']);

        $this->artisan('status-page:check');
        $this->artisan('status-page:check');
        $this->assertSame(0, Incident::query()->count(), 'Two failures are not enough.');
        $this->assertSame('HTTP 503, expected 200', $api->refresh()->check_error);

        $this->artisan('status-page:check');
        $incident = Incident::query()->sole();
        $this->assertTrue($incident->automatic);
        $this->assertSame('API is not responding', $incident->title);
        $this->assertSame(ComponentStatus::MajorOutage, StatusPage::statusOf($api));
        Event::assertDispatchedTimes(CheckFailed::class, 3);

        $this->artisan('status-page:check');
        $this->assertSame(1, Incident::query()->count(), 'Still failing: no second incident.');

        $up = true;
        $this->artisan('status-page:check');
        $this->assertFalse($incident->refresh()->isOpen());
        $this->assertSame('API is responding again.', $incident->updates->first()?->body);
        $this->assertSame(ComponentStatus::Operational, StatusPage::statusOf($api));
        Event::assertDispatched(CheckRecovered::class);
    }

    public function test_the_expected_status_and_connection_errors(): void
    {
        Http::fake([
            'old.example.com/*' => Http::response('', 301),
            'down.example.com/*' => fn () => throw new ConnectionException('Connection refused'),
        ]);
        $redirect = Component::factory()->checking('https://old.example.com/', 301)->create();
        $down = Component::factory()->checking('https://down.example.com/')->create();

        $this->artisan('status-page:check');

        $this->assertTrue($redirect->refresh()->check_ok);
        $this->assertFalse($down->refresh()->check_ok);
        $this->assertSame('Connection refused', $down->check_error);
    }

    public function test_it_leaves_incidents_it_didnt_open_alone(): void
    {
        Http::fake(['*' => Http::response('ok')]);
        $api = Component::factory()->checking('https://api.example.com/up')->create();
        $manual = StatusPage::openIncident('Slow for some', 'Looking.', 'degraded', [$api]);

        $this->artisan('status-page:check');

        $this->assertTrue($manual->refresh()->isOpen());
    }

    public function test_auto_resolve_can_be_turned_off(): void
    {
        config(['status-page.checks.auto_resolve' => false, 'status-page.checks.failures' => 1]);
        $up = false;
        Http::fake(function () use (&$up) {
            return $up ? Http::response('ok') : Http::response('', 500);
        });
        Component::factory()->checking('https://api.example.com/up')->create();

        $this->artisan('status-page:check');
        $up = true;
        $this->artisan('status-page:check');

        $this->assertTrue(Incident::query()->sole()->isOpen());
    }

    public function test_it_is_scheduled_when_on(): void
    {
        $events = collect($this->app->make(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'status-page:check'));

        $this->assertCount(1, $events);
        $this->assertSame('*/1 * * * *', $events->first()?->expression);
    }
}
