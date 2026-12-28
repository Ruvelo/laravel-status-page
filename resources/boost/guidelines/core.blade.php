@verbatim
## Laravel Status Page (ruvelo/laravel-status-page)

A public status page at `/status`: components with their current status, open incidents with a timeline of updates, planned maintenance, 90 days of daily bars, a past incidents archive, Atom and RSS feeds, a read-only `/status.json`, and manage screens at `/status/manage` behind the `status-page-manage` gate. Statuses, from best to worst: `operational`, `maintenance`, `degraded`, `partial_outage`, `major_outage`.

### Setup

- `php artisan migrate` creates the `status_*` tables (prefix: `status-page.table_prefix`).
- Define the gate in a service provider's `boot()`. Until it exists, nobody can manage the page:

<code-snippet name="Who can manage the status page" lang="php">
use Illuminate\Support\Facades\Gate;

Gate::define('status-page-manage', fn ($user) => $user->is_admin);
</code-snippet>

- Put the badge in the app's footer, once. It shows the overall status and links to the page:

<code-snippet name="The badge in the footer" lang="blade">
<footer>
    <x-status-page::badge />
</footer>
</code-snippet>

### Changing the page from code

Use `Ruvelo\StatusPage\StatusPage`; it fires the events, sends notifications and clears the cached overall status:

<code-snippet name="Incidents, components and maintenance" lang="php">
use Ruvelo\StatusPage\StatusPage;

$api = StatusPage::saveComponent(['name' => 'API', 'group' => 'Core']);

$incident = StatusPage::openIncident(
    'Elevated API errors',
    'We are looking into it.',
    impact: 'partial_outage',            // degraded, partial_outage or major_outage
    components: [$api->id => 'partial_outage'],   // or [$api] to use the impact
);
StatusPage::postUpdate($incident, 'A bad deploy; rolling back.', 'identified');
StatusPage::resolve($incident, 'All good.');

StatusPage::scheduleMaintenance('Database upgrade', 'About 20 minutes.', now()->addDay(), now()->addDay()->addHour(), [$api]);

StatusPage::overall();        // ComponentStatus enum, cached
StatusPage::statusOf($api);   // worst of its own status, open incidents and maintenance
</code-snippet>

- A component shows the worst of its own `status`, the open incidents that affect it and maintenance in progress. Resolving the incident brings it back; don't also reset the component by hand.
- Maintenance moves from scheduled to in progress to completed by its times. Nothing needs to run for that.
- Incident states: `investigating`, `identified`, `monitoring`, `resolved`. Use `resolve()` to close one; it can't be reopened.
- Times are stored in the app's timezone; the page shows them in `status-page.timezone`.

### Optional features

- HTTP checks: `STATUS_PAGE_CHECKS=true` and Laravel's scheduler running. Give a component a `check_url` (and `check_expected_status`, `check_timeout`). `status-page:check` opens an incident after `status-page.checks.failures` failures in a row and resolves it when the check passes again. It only touches incidents it opened (`automatic`).
- Email subscriptions: `STATUS_PAGE_SUBSCRIPTIONS=true`, a working mailer and a queue worker (or the `sync` queue). People confirm by email first.
- Webhooks: `STATUS_PAGE_WEBHOOKS=https://hooks.example.com/a,https://…` gets a JSON POST for `incident.created`, `incident.updated`, `incident.resolved` and `maintenance.scheduled`.

### Events

In `Ruvelo\StatusPage\Events`: `ComponentSaved`, `ComponentDeleted`, `IncidentCreated`, `IncidentUpdated`, `IncidentResolved`, `IncidentEdited`, `IncidentDeleted`, `MaintenanceScheduled`, `MaintenanceUpdated`, `MaintenanceDeleted`, `SubscriberConfirmed`, `Unsubscribed`, `CheckFailed`, `CheckRecovered`.

### Tests

<code-snippet name="Factories for host-app tests" lang="php">
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\Maintenance;

$api = Component::factory()->inGroup('Core')->create(['name' => 'API']);
Incident::factory()->impact(ComponentStatus::MajorOutage)->affecting($api)->withUpdate()->create();
Maintenance::factory()->inProgress()->affecting($api)->create();
</code-snippet>

### Don't

- Don't write to the `status_*` tables or models directly to change what the page shows: the overall status is cached, and events, emails and webhooks would be skipped. Use `StatusPage::*`.
- Don't build a second status endpoint for other sites: `/status.json` is public, read-only and sends `Access-Control-Allow-Origin`.
- Don't add `auth` to `status-page.middleware`: the page is meant to be public. The manage screens are already behind the gate; add extra middleware with `status-page.manage_middleware`.
- To use the app's layout and colours, set `STATUS_PAGE_LAYOUT` (and `STATUS_PAGE_SECTION`, or the shared `RUVELO_LAYOUT` / `RUVELO_SECTION`) and the `--ruvelo-*` CSS variables; to restyle further, override the `--status-*` CSS variables or publish the views (`php artisan vendor:publish --tag=status-page-views`).
@endverbatim
