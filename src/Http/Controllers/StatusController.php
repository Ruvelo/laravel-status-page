<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\Enums\MaintenanceState;
use Ruvelo\StatusPage\Models\Incident;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\StatusPage;

class StatusController extends Controller
{
    public function index(): View
    {
        $tz = StatusPage::timezone();
        $recentDays = max(0, (int) config('status-page.recent_days', 7));
        $today = CarbonImmutable::now($tz)->startOfDay();
        $since = $today->subDays(max(0, $recentDays - 1));

        $recent = Incident::query()
            ->where('started_at', '>=', StatusPage::stored($since))
            ->with('updates')
            ->latest('started_at')
            ->get()
            ->groupBy(fn (Incident $i) => $i->started_at->setTimezone($tz)->toDateString());

        $days = [];
        for ($i = 0; $i < $recentDays; $i++) {
            $day = $today->subDays($i);
            $days[] = ['date' => $day, 'incidents' => $recent->get($day->toDateString(), collect())];
        }

        $maintenance = StatusPage::upcomingMaintenance();
        $history = StatusPage::history();

        return view('status-page::index', [
            'overall' => StatusPage::overall(),
            'history' => $history,
            'groups' => collect($history->components)->groupBy(fn ($row) => (string) $row->component->group),
            'incidents' => StatusPage::activeIncidents(),
            'inProgress' => $maintenance->filter(fn (Maintenance $m) => $m->state() === MaintenanceState::InProgress)->values(),
            'scheduled' => $maintenance->filter(fn (Maintenance $m) => $m->state() === MaintenanceState::Scheduled)->values(),
            'recentDays' => $days,
            'timezone' => $tz,
        ]);
    }

    public function history(): View
    {
        $incidents = Incident::query()
            ->resolved()
            ->with('components')
            ->latest('started_at')
            ->paginate(max(1, (int) config('status-page.per_page', 20)));

        $tz = StatusPage::timezone();

        return view('status-page::history', [
            'incidents' => $incidents,
            'months' => collect($incidents->items())->groupBy(fn (Incident $i) => $i->started_at->setTimezone($tz)->format('Y-m')),
            'maintenances' => Maintenance::query()
                ->whereNull('cancelled_at')
                ->where('ends_at', '<', Carbon::now())
                ->latest('starts_at')
                ->limit(10)
                ->get(),
            'timezone' => $tz,
        ]);
    }

    public function incident(Incident $incident): View
    {
        $incident->load(['updates', 'components']);

        return view('status-page::incident', ['incident' => $incident, 'timezone' => StatusPage::timezone()]);
    }

    public function maintenance(Maintenance $maintenance): View
    {
        $maintenance->load('components');

        return view('status-page::maintenance', ['maintenance' => $maintenance, 'timezone' => StatusPage::timezone()]);
    }
}
