<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Controllers\Manage;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Enums\IncidentState;
use Ruvelo\StatusPage\Http\Controllers\Controller;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\StatusPage;

class IncidentController extends Controller
{
    public function index(): View
    {
        return view('status-page::manage.incidents', [
            'open' => Incident::query()->open()->with('components')->latest('started_at')->get(),
            'resolved' => Incident::query()->resolved()->with('components')->latest('started_at')->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('status-page::manage.incident-create', [
            'components' => StatusPage::components(withHidden: true),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:20000'],
            'impact' => ['required', Rule::in(array_map(fn ($s) => $s->value, ComponentStatus::incidentImpacts()))],
            'state' => ['required', Rule::in(['investigating', 'identified', 'monitoring'])],
            'started_at' => ['nullable', 'date'],
        ]);

        $incident = StatusPage::openIncident(
            title: $data['title'],
            body: $data['body'],
            impact: $data['impact'],
            components: $this->components($request) ?? [],
            state: $data['state'],
            startedAt: $this->time($data['started_at'] ?? null),
        );

        return $this->done('status-page.manage.incidents.edit', $incident, __('status-page::status.manage.incident_opened'));
    }

    public function edit(Incident $incident): View
    {
        $incident->load(['updates', 'components']);

        return view('status-page::manage.incident-edit', [
            'incident' => $incident,
            'components' => StatusPage::components(withHidden: true),
            'affected' => $incident->components->mapWithKeys(fn ($c) => [$c->id => $incident->statusFor($c)->value])->all(),
        ]);
    }

    public function update(Request $request, Incident $incident): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'impact' => ['required', Rule::in(array_map(fn ($s) => $s->value, ComponentStatus::incidentImpacts()))],
            'started_at' => ['required', 'date'],
        ]);

        StatusPage::editIncident($incident, [
            'title' => $data['title'],
            'impact' => $data['impact'],
            'started_at' => $this->time($data['started_at']) ?? $incident->started_at,
        ]);

        return $this->done('status-page.manage.incidents.edit', $incident, __('status-page::status.manage.saved'));
    }

    public function postUpdate(Request $request, Incident $incident): RedirectResponse
    {
        abort_unless($incident->isOpen(), 409);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:20000'],
            'state' => ['required', Rule::enum(IncidentState::class)],
        ]);

        StatusPage::postUpdate($incident, $data['body'], $data['state'], $this->components($request));

        return $this->done('status-page.manage.incidents.edit', $incident, __('status-page::status.manage.update_posted'));
    }

    public function resolve(Request $request, Incident $incident): RedirectResponse
    {
        abort_unless($incident->isOpen(), 409);

        $body = $request->string('body')->trim()->toString();
        StatusPage::resolve($incident, $body === '' ? null : $body);

        return $this->done('status-page.manage.incidents.edit', $incident, __('status-page::status.manage.resolved'));
    }

    public function destroy(Incident $incident): RedirectResponse
    {
        StatusPage::deleteIncident($incident);

        return $this->done('status-page.manage.incidents', [], __('status-page::status.manage.incident_deleted'));
    }

    /**
     * The form sends components[id] = status, with "" for unaffected.
     * Without the field (a page with no components), nothing changes.
     *
     * @return array<int, string>|null
     */
    private function components(Request $request): ?array
    {
        if (! $request->has('components')) {
            return null;
        }

        $allowed = array_map(fn ($s) => $s->value, ComponentStatus::incidentImpacts());
        $components = [];

        foreach ((array) $request->input('components', []) as $id => $status) {
            if (is_numeric($id) && is_string($status) && in_array($status, $allowed, true)) {
                $components[(int) $id] = $status;
            }
        }

        return $components;
    }
}
