<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage;

use DateTimeInterface;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Enums\IncidentState;
use Ruvelo\StatusPage\Events\ComponentDeleted;
use Ruvelo\StatusPage\Events\ComponentSaved;
use Ruvelo\StatusPage\Events\IncidentCreated;
use Ruvelo\StatusPage\Events\IncidentDeleted;
use Ruvelo\StatusPage\Events\IncidentEdited;
use Ruvelo\StatusPage\Events\IncidentResolved;
use Ruvelo\StatusPage\Events\IncidentUpdated;
use Ruvelo\StatusPage\Events\MaintenanceDeleted;
use Ruvelo\StatusPage\Events\MaintenanceScheduled;
use Ruvelo\StatusPage\Events\MaintenanceUpdated;
use Ruvelo\StatusPage\Events\SubscriberConfirmed;
use Ruvelo\StatusPage\Events\Unsubscribed;
use Ruvelo\StatusPage\Exceptions\IncidentAlreadyResolved;
use Ruvelo\StatusPage\Exceptions\InvalidSchedule;
use Ruvelo\StatusPage\Exceptions\InvalidStatus;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\IncidentUpdate;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\Models\Subscriber;
use Ruvelo\StatusPage\Notifications\ConfirmSubscription;
use Ruvelo\StatusPage\Support\History;

/**
 * The public PHP API, and the one write path: every change made here
 * fires its event and clears the cached overall status.
 */
final class StatusPage
{
    public const CACHE_KEY = 'status-page.overall';

    // --- Configuration --------------------------------------------------

    public static function table(string $name): string
    {
        $prefix = config('status-page.table_prefix', 'status_');

        return (is_string($prefix) ? $prefix : 'status_').$name;
    }

    public static function name(): string
    {
        $name = config('status-page.name');

        return is_string($name) && $name !== '' ? $name : 'Status';
    }

    public static function timezone(): string
    {
        $timezone = config('status-page.timezone') ?: config('app.timezone');

        return is_string($timezone) && $timezone !== '' ? $timezone : 'UTC';
    }

    /**
     * The view the pages extend: the package's own page, or one that
     * renders inside your layout.
     */
    public static function layout(): string
    {
        return self::hostLayout() === null ? 'status-page::layout' : 'status-page::embedded';
    }

    /**
     * Your layout, its section and head section, or null when the pages
     * stand on their own. The 1.x `layout` string and `section` still work.
     *
     * @return array{view: string, section: string, head_section: ?string}|null
     */
    public static function hostLayout(): ?array
    {
        $layout = config('status-page.layout');
        $layout = is_array($layout) ? $layout : ['view' => $layout, 'section' => config('status-page.section')];
        [$view, $section, $head] = [$layout['view'] ?? null, $layout['section'] ?? null, $layout['head_section'] ?? null];

        if (! is_string($view) || $view === '') {
            return null;
        }

        return [
            'view' => $view,
            'section' => is_string($section) && $section !== '' ? $section : 'content',
            'head_section' => is_string($head) && $head !== '' ? $head : null,
        ];
    }

    public static function checksEnabled(): bool
    {
        return (bool) config('status-page.checks.enabled', false);
    }

    public static function subscriptionsEnabled(): bool
    {
        return (bool) config('status-page.subscriptions.enabled', false);
    }

    /**
     * @return list<string>
     */
    public static function webhooks(): array
    {
        $hooks = config('status-page.webhooks', []);

        return array_values(array_filter(is_array($hooks) ? $hooks : [], fn ($url) => is_string($url) && preg_match('#^https?://#i', $url) === 1));
    }

    /**
     * Whether the user may use the manage screens. Define a
     * `status-page-manage` gate to decide; until you do, nobody can.
     */
    public static function canManage(mixed $user = null): bool
    {
        $user ??= auth()->user();

        return $user instanceof Authenticatable && app(Gate::class)->forUser($user)->allows('status-page-manage');
    }

    // --- Reading --------------------------------------------------------

    /**
     * The components on the public page, in order, with `current_status`
     * set to what they show right now.
     *
     * @return Collection<int, Component>
     */
    public static function components(bool $withHidden = false): Collection
    {
        $query = Component::query()->orderBy('position')->orderBy('id');
        if (! $withHidden) {
            $query->where('visible', true);
        }

        $components = $query->get();
        $statuses = self::statuses();

        foreach ($components as $component) {
            $component->setAttribute('current_status', $statuses[$component->id] ?? $component->status);
        }

        return $components;
    }

    /**
     * What every component shows right now, by id: the worst of its own
     * status, the open incidents that affect it and maintenance in progress.
     * Three queries, however many components there are.
     *
     * @return array<int, ComponentStatus>
     */
    public static function statuses(): array
    {
        $statuses = [];

        foreach (Component::query()->get(['id', 'status']) as $component) {
            $statuses[$component->id] = $component->status;
        }

        foreach (Incident::query()->open()->with('components:id')->get() as $incident) {
            foreach ($incident->components as $component) {
                $statuses[$component->id] = ComponentStatus::worst($statuses[$component->id] ?? ComponentStatus::Operational, $incident->statusFor($component));
            }
        }

        foreach (Maintenance::query()->active()->with('components:id')->get() as $maintenance) {
            foreach ($maintenance->components as $component) {
                $statuses[$component->id] = ComponentStatus::worst($statuses[$component->id] ?? ComponentStatus::Operational, ComponentStatus::Maintenance);
            }
        }

        return $statuses;
    }

    public static function statusOf(Component $component): ComponentStatus
    {
        return self::statuses()[$component->id] ?? $component->status;
    }

    /**
     * The status of the whole page: the worst of the visible components,
     * open incidents and maintenance in progress. Cached for
     * `cache_seconds`; every change made through this class clears it.
     */
    public static function overall(): ComponentStatus
    {
        $seconds = (int) config('status-page.cache_seconds', 60);

        if ($seconds <= 0) {
            return self::computeOverall();
        }

        $value = Cache::remember(self::CACHE_KEY, $seconds, fn (): string => self::computeOverall()->value);

        return ComponentStatus::tryFrom(is_string($value) ? $value : '') ?? self::computeOverall();
    }

    private static function computeOverall(): ComponentStatus
    {
        $visible = Component::query()->where('visible', true)->pluck('id')->all();
        $statuses = self::statuses();
        $worst = ComponentStatus::worst(...array_values(array_intersect_key($statuses, array_flip($visible))));

        // An incident or window with no components still says something
        // about the whole page.
        foreach (Incident::query()->open()->whereDoesntHave('components')->get() as $incident) {
            $worst = ComponentStatus::worst($worst, $incident->impact);
        }

        if (Maintenance::query()->active()->whereDoesntHave('components')->exists()) {
            $worst = ComponentStatus::worst($worst, ComponentStatus::Maintenance);
        }

        return $worst;
    }

    /**
     * Open incidents, newest first, with their timeline and components.
     *
     * @return Collection<int, Incident>
     */
    public static function activeIncidents(): Collection
    {
        return Incident::query()->open()->with(['updates', 'components'])->latest('started_at')->get();
    }

    /**
     * Maintenance in progress or still to come, soonest first.
     *
     * @return Collection<int, Maintenance>
     */
    public static function upcomingMaintenance(): Collection
    {
        return Maintenance::query()->upcoming()->with('components')->get();
    }

    /**
     * Daily bars and uptime for each visible component over the last
     * `history_days` days.
     */
    public static function history(?int $days = null): History
    {
        return History::build($days ?? max(1, (int) config('status-page.history_days', 90)));
    }

    /**
     * Clears the cached overall status. Called after every change.
     */
    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    // --- Components -----------------------------------------------------

    /**
     * Creates a component, or changes one.
     *
     * @param  array<string, mixed>  $attributes  name, description, group, position, status, visible, check_url, check_expected_status, check_timeout
     */
    public static function saveComponent(array $attributes, ?Component $component = null): Component
    {
        $created = $component === null;
        $component ??= new Component;

        if (array_key_exists('status', $attributes)) {
            $attributes['status'] = self::componentStatus($attributes['status']);
        }

        if (array_key_exists('check_url', $attributes) && $attributes['check_url'] !== ($component->check_url ?? null)) {
            // A new URL starts with a clean slate.
            $attributes += ['check_failures' => 0, 'check_ok' => null, 'check_error' => null, 'checked_at' => null];
        }

        if ($created && ! array_key_exists('position', $attributes)) {
            $attributes['position'] = ((int) Component::query()->max('position')) + 1;
        }

        $component->fill($attributes)->save();

        self::flush();
        event(new ComponentSaved($component, $created));

        return $component;
    }

    public static function setStatus(Component $component, ComponentStatus|string $status): Component
    {
        return self::saveComponent(['status' => $status], $component);
    }

    public static function deleteComponent(Component $component): void
    {
        $component->delete();

        self::flush();
        event(new ComponentDeleted($component));
    }

    // --- Incidents ------------------------------------------------------

    /**
     * Opens an incident with its first update.
     *
     * $components is a list of components (or ids), which get the
     * incident's impact, or [id => status] to give each its own.
     *
     * @param  array<int|string, Component|int|ComponentStatus|string>  $components
     */
    public static function openIncident(
        string $title,
        string $body,
        ComponentStatus|string $impact = ComponentStatus::Degraded,
        array $components = [],
        IncidentState|string $state = IncidentState::Investigating,
        ?DateTimeInterface $startedAt = null,
        bool $automatic = false,
    ): Incident {
        $impact = self::impact($impact);
        $state = self::state($state);
        if ($state === IncidentState::Resolved) {
            throw InvalidStatus::for($state->value, 'state for a new incident');
        }
        $affected = self::affected($components, $impact);
        $startedAt = $startedAt === null ? Carbon::now() : self::stored($startedAt);

        [$incident, $update] = DB::transaction(function () use ($title, $body, $impact, $state, $affected, $startedAt, $automatic): array {
            $incident = Incident::query()->create([
                'title' => $title,
                'impact' => self::worstImpact($affected, $impact),
                'state' => $state,
                'automatic' => $automatic,
                'started_at' => $startedAt,
            ]);
            $incident->components()->sync($affected);

            $update = $incident->updates()->create(['state' => $state, 'body' => $body]);

            return [$incident, $update];
        });

        self::flush();
        event(new IncidentCreated($incident, $update));

        return $incident;
    }

    /**
     * Adds an update to an open incident's timeline. Pass $components to
     * change which components it affects, and how; Resolved resolves it.
     *
     * @param  array<int|string, Component|int|ComponentStatus|string>|null  $components
     */
    public static function postUpdate(Incident $incident, string $body, IncidentState|string $state, ?array $components = null): IncidentUpdate
    {
        if (! $incident->isOpen()) {
            throw IncidentAlreadyResolved::make();
        }

        $state = self::state($state);
        $affected = $components === null ? null : self::affected($components, $incident->impact);

        $update = DB::transaction(function () use ($incident, $body, $state, $affected): IncidentUpdate {
            if ($affected !== null) {
                $incident->components()->sync($affected);
                $incident->impact = self::worstImpact($affected, $incident->impact);
            }

            $incident->state = $state;
            if ($state === IncidentState::Resolved) {
                $incident->resolved_at = Carbon::now();
            }
            $incident->save();

            return $incident->updates()->create(['state' => $state, 'body' => $body]);
        });

        $incident->unsetRelation('components');
        $incident->unsetRelation('updates');

        self::flush();
        event(new IncidentUpdated($incident, $update));

        if ($state === IncidentState::Resolved) {
            event(new IncidentResolved($incident, $update));
        }

        return $update;
    }

    public static function resolve(Incident $incident, ?string $body = null): IncidentUpdate
    {
        return self::postUpdate($incident, $body ?? __('status-page::status.resolved_default'), IncidentState::Resolved);
    }

    /**
     * Corrects an incident's title, impact or start time without adding
     * to its timeline.
     *
     * @param  array{title?: string, impact?: ComponentStatus|string, started_at?: DateTimeInterface}  $attributes
     */
    public static function editIncident(Incident $incident, array $attributes): Incident
    {
        if (isset($attributes['title'])) {
            $incident->title = $attributes['title'];
        }
        if (isset($attributes['impact'])) {
            $incident->impact = self::impact($attributes['impact']);
        }
        if (isset($attributes['started_at'])) {
            $incident->started_at = self::stored($attributes['started_at']);
        }

        $incident->save();

        self::flush();
        event(new IncidentEdited($incident));

        return $incident;
    }

    public static function deleteIncident(Incident $incident): void
    {
        $incident->delete();

        self::flush();
        event(new IncidentDeleted($incident));
    }

    // --- Maintenance ----------------------------------------------------

    /**
     * Plans a maintenance window. Affected components show "Under
     * maintenance" while it's in progress.
     *
     * @param  list<Component|int>  $components
     */
    public static function scheduleMaintenance(string $title, ?string $body, DateTimeInterface $startsAt, DateTimeInterface $endsAt, array $components = []): Maintenance
    {
        if ($endsAt <= $startsAt) {
            throw InvalidSchedule::endsBeforeStart();
        }

        $maintenance = DB::transaction(function () use ($title, $body, $startsAt, $endsAt, $components): Maintenance {
            $maintenance = Maintenance::query()->create([
                'title' => $title,
                'body' => $body,
                'starts_at' => self::stored($startsAt),
                'ends_at' => self::stored($endsAt),
            ]);
            $maintenance->components()->sync(self::ids($components));

            return $maintenance;
        });

        self::flush();
        event(new MaintenanceScheduled($maintenance));

        return $maintenance;
    }

    /**
     * @param  array{title?: string, body?: string|null, starts_at?: DateTimeInterface, ends_at?: DateTimeInterface}  $attributes
     * @param  list<Component|int>|null  $components
     */
    public static function updateMaintenance(Maintenance $maintenance, array $attributes, ?array $components = null): Maintenance
    {
        $startsAt = isset($attributes['starts_at']) ? self::stored($attributes['starts_at']) : $maintenance->starts_at;
        $endsAt = isset($attributes['ends_at']) ? self::stored($attributes['ends_at']) : $maintenance->ends_at;

        if ($endsAt->lte($startsAt)) {
            throw InvalidSchedule::endsBeforeStart();
        }

        DB::transaction(function () use ($maintenance, $attributes, $startsAt, $endsAt, $components): void {
            if (array_key_exists('title', $attributes)) {
                $maintenance->title = $attributes['title'];
            }
            if (array_key_exists('body', $attributes)) {
                $maintenance->body = $attributes['body'];
            }
            $maintenance->starts_at = $startsAt;
            $maintenance->ends_at = $endsAt;
            $maintenance->save();

            if ($components !== null) {
                $maintenance->components()->sync(self::ids($components));
                $maintenance->unsetRelation('components');
            }
        });

        self::flush();
        event(new MaintenanceUpdated($maintenance));

        return $maintenance;
    }

    /**
     * Ends a window that's in progress now, ahead of its planned end.
     */
    public static function completeMaintenance(Maintenance $maintenance): Maintenance
    {
        $maintenance->completed_at = Carbon::now();
        if ($maintenance->starts_at->gt($maintenance->completed_at)) {
            $maintenance->starts_at = $maintenance->completed_at;
        }
        $maintenance->save();

        self::flush();
        event(new MaintenanceUpdated($maintenance));

        return $maintenance;
    }

    public static function cancelMaintenance(Maintenance $maintenance): Maintenance
    {
        $maintenance->cancelled_at = Carbon::now();
        $maintenance->save();

        self::flush();
        event(new MaintenanceUpdated($maintenance));

        return $maintenance;
    }

    public static function deleteMaintenance(Maintenance $maintenance): void
    {
        $maintenance->delete();

        self::flush();
        event(new MaintenanceDeleted($maintenance));
    }

    // --- Subscribers ----------------------------------------------------

    /**
     * Signs an address up and emails it a confirmation link. Nothing else
     * is sent until it's confirmed. Signing up again resends the link, at
     * most once every `subscriptions.resend_after` seconds per address.
     */
    public static function subscribe(string $email, ?string $locale = null): Subscriber
    {
        $subscriber = Subscriber::query()->firstOrCreate(
            ['email' => mb_strtolower(trim($email))],
            ['locale' => $locale ?? app()->getLocale()],
        );

        if ($subscriber->confirmed_at === null && self::mayResendConfirmation($subscriber)) {
            $subscriber->notify(new ConfirmSubscription);
        }

        return $subscriber;
    }

    /**
     * True once per `subscriptions.resend_after` seconds for an address,
     * so the form can't be used to flood someone's inbox.
     */
    private static function mayResendConfirmation(Subscriber $subscriber): bool
    {
        $seconds = config('status-page.subscriptions.resend_after', 300);
        $seconds = is_numeric($seconds) ? (int) $seconds : 300;

        if ($seconds <= 0) {
            return true;
        }

        return Cache::add('status-page:confirm:'.sha1($subscriber->email), true, $seconds);
    }

    public static function confirm(Subscriber $subscriber): Subscriber
    {
        if ($subscriber->confirmed_at === null) {
            $subscriber->confirmed_at = Carbon::now();
            $subscriber->save();

            event(new SubscriberConfirmed($subscriber));
        }

        return $subscriber;
    }

    public static function unsubscribe(Subscriber $subscriber): void
    {
        $subscriber->delete();

        event(new Unsubscribed($subscriber));
    }

    // --- Helpers --------------------------------------------------------

    /**
     * A time in the app's timezone, the one Eloquent stores and compares
     * dates in, whatever timezone it was given in.
     */
    public static function stored(DateTimeInterface $time): Carbon
    {
        $timezone = config('app.timezone');

        return Carbon::instance($time)->setTimezone(is_string($timezone) && $timezone !== '' ? $timezone : 'UTC');
    }

    public static function componentStatus(mixed $status): ComponentStatus
    {
        if ($status instanceof ComponentStatus) {
            return $status;
        }

        return ComponentStatus::tryFrom(is_string($status) ? $status : '') ?? throw InvalidStatus::for(is_scalar($status) ? (string) $status : get_debug_type($status));
    }

    /**
     * An incident impact: degraded, partial or major outage.
     */
    public static function impact(mixed $impact): ComponentStatus
    {
        $impact = self::componentStatus($impact);

        if (! in_array($impact, ComponentStatus::incidentImpacts(), true)) {
            throw InvalidStatus::for($impact->value, 'incident impact');
        }

        return $impact;
    }

    public static function state(mixed $state): IncidentState
    {
        if ($state instanceof IncidentState) {
            return $state;
        }

        return IncidentState::tryFrom(is_string($state) ? $state : '') ?? throw InvalidStatus::for(is_scalar($state) ? (string) $state : get_debug_type($state), 'incident state');
    }

    /**
     * [component id => ['status' => value]] for a pivot sync.
     *
     * @param  array<int|string, Component|int|ComponentStatus|string>  $components
     * @return array<int, array{status: string}>
     */
    private static function affected(array $components, ComponentStatus $impact): array
    {
        $affected = [];

        foreach ($components as $key => $value) {
            if ($value instanceof Component || is_int($value) || (is_string($value) && ctype_digit($value) && is_int($key))) {
                $id = $value instanceof Component ? $value->id : (int) $value;
                $affected[$id] = ['status' => $impact->value];
            } else {
                $affected[(int) $key] = ['status' => self::impact($value)->value];
            }
        }

        $known = Component::query()->whereIn('id', array_keys($affected))->pluck('id')->all();

        return array_intersect_key($affected, array_flip($known));
    }

    /**
     * @param  array<int, array{status: string}>  $affected
     */
    private static function worstImpact(array $affected, ComponentStatus $fallback): ComponentStatus
    {
        if ($affected === []) {
            return $fallback;
        }

        return ComponentStatus::worst(...array_map(fn (array $row) => ComponentStatus::from($row['status']), array_values($affected)));
    }

    /**
     * @param  list<Component|int>  $components
     * @return list<int>
     */
    private static function ids(array $components): array
    {
        $ids = array_map(fn (Component|int $c) => $c instanceof Component ? $c->id : $c, $components);

        return array_values(array_map('intval', Component::query()->whereIn('id', $ids)->pluck('id')->all()));
    }
}
