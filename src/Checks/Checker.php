<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Checks;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Events\CheckFailed;
use Ruvelo\StatusPage\Events\CheckRecovered;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\StatusPage;
use Throwable;

/**
 * Requests each component's check URL. After `checks.failures` failures
 * in a row it opens an incident for the component; when the check passes
 * again it resolves that incident (with `checks.auto_resolve`). It only
 * ever touches incidents it opened itself.
 */
class Checker
{
    /**
     * Checks one component and records the result. Returns whether it
     * passed.
     */
    public function check(Component $component): bool
    {
        if (! $component->hasCheck()) {
            return true;
        }

        $error = $this->request($component);
        $component->checked_at = Carbon::now();

        if ($error === null) {
            $wasFailing = $component->check_failures > 0;
            $component->forceFill(['check_ok' => true, 'check_failures' => 0, 'check_error' => null])->save();

            if ($wasFailing) {
                event(new CheckRecovered($component));
            }

            $this->recover($component);

            return true;
        }

        $component->forceFill([
            'check_ok' => false,
            'check_failures' => $component->check_failures + 1,
            'check_error' => mb_substr($error, 0, 500),
        ])->save();

        event(new CheckFailed($component, $error, $component->check_failures));

        if ($component->check_failures >= max(1, (int) config('status-page.checks.failures', 3))) {
            $this->open($component, $error);
        }

        return false;
    }

    /**
     * The reason it failed, or null when it passed.
     */
    private function request(Component $component): ?string
    {
        try {
            $response = Http::timeout(max(1, $component->check_timeout))
                ->connectTimeout(max(1, $component->check_timeout))
                ->withUserAgent((string) config('status-page.checks.user_agent', 'StatusPageCheck/1.0'))
                ->get((string) $component->check_url);
        } catch (ConnectionException $e) {
            return $e->getMessage();
        } catch (Throwable $e) {
            return $e::class.': '.$e->getMessage();
        }

        return $response->status() === $component->check_expected_status
            ? null
            : "HTTP {$response->status()}, expected {$component->check_expected_status}";
    }

    private function open(Component $component, string $error): void
    {
        if ($this->openIncident($component) !== null) {
            return;
        }

        $status = ComponentStatus::tryFrom((string) config('status-page.checks.status', 'major_outage'));
        $impact = in_array($status, ComponentStatus::incidentImpacts(), true) ? $status : ComponentStatus::MajorOutage;

        StatusPage::openIncident(
            title: __('status-page::status.checks.incident_title', ['component' => $component->name]),
            body: __('status-page::status.checks.incident_body', ['component' => $component->name]),
            impact: $impact,
            components: [$component],
            automatic: true,
        );
    }

    private function recover(Component $component): void
    {
        $incident = $this->openIncident($component);

        if ($incident !== null && config('status-page.checks.auto_resolve', true)) {
            StatusPage::resolve($incident, __('status-page::status.checks.resolved_body', ['component' => $component->name]));
        }
    }

    private function openIncident(Component $component): ?Incident
    {
        return Incident::query()
            ->open()
            ->where('automatic', true)
            ->whereHas('components', fn ($q) => $q->whereKey($component->id))
            ->latest('started_at')
            ->first();
    }
}
