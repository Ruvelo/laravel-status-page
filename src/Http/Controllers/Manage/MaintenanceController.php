<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Controllers\Manage;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Ruvelo\StatusPage\Http\Controllers\Controller;
use Ruvelo\StatusPage\Models\Maintenance;
use Ruvelo\StatusPage\StatusPage;

class MaintenanceController extends Controller
{
    public function index(): View
    {
        return view('status-page::manage.maintenances', [
            'upcoming' => StatusPage::upcomingMaintenance(),
            'past' => Maintenance::query()
                ->where(fn ($q) => $q->whereNotNull('cancelled_at')->orWhere('ends_at', '<=', Carbon::now())->orWhere('completed_at', '<=', Carbon::now()))
                ->with('components')
                ->latest('starts_at')
                ->paginate(25),
        ]);
    }

    public function create(): View
    {
        return view('status-page::manage.maintenance-form', [
            'maintenance' => null,
            'components' => StatusPage::components(withHidden: true),
            'selected' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $maintenance = StatusPage::scheduleMaintenance($data['title'], $data['body'], $data['starts_at'], $data['ends_at'], $data['components']);

        return $this->done('status-page.manage.maintenances', [], __('status-page::status.manage.maintenance_scheduled', ['title' => $maintenance->title]));
    }

    public function edit(Maintenance $maintenance): View
    {
        return view('status-page::manage.maintenance-form', [
            'maintenance' => $maintenance,
            'components' => StatusPage::components(withHidden: true),
            'selected' => $maintenance->components()->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, Maintenance $maintenance): RedirectResponse
    {
        $data = $this->validated($request);

        StatusPage::updateMaintenance($maintenance, [
            'title' => $data['title'],
            'body' => $data['body'],
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'],
        ], $data['components']);

        return $this->done('status-page.manage.maintenances', [], __('status-page::status.manage.saved'));
    }

    public function complete(Maintenance $maintenance): RedirectResponse
    {
        StatusPage::completeMaintenance($maintenance);

        return $this->done('status-page.manage.maintenances', [], __('status-page::status.manage.maintenance_completed'));
    }

    public function cancel(Maintenance $maintenance): RedirectResponse
    {
        StatusPage::cancelMaintenance($maintenance);

        return $this->done('status-page.manage.maintenances', [], __('status-page::status.manage.maintenance_cancelled'));
    }

    public function destroy(Maintenance $maintenance): RedirectResponse
    {
        StatusPage::deleteMaintenance($maintenance);

        return $this->done('status-page.manage.maintenances', [], __('status-page::status.manage.maintenance_deleted'));
    }

    /**
     * @return array{title: string, body: string|null, starts_at: Carbon, ends_at: Carbon, components: list<int>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:20000'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date'],
            'components' => ['nullable', 'array'],
            'components.*' => ['integer'],
        ]);

        $startsAt = $this->time($data['starts_at']);
        $endsAt = $this->time($data['ends_at']);

        if ($startsAt === null || $endsAt === null || $endsAt->lte($startsAt)) {
            throw ValidationException::withMessages(['ends_at' => __('status-page::status.manage.ends_after_start')]);
        }

        return [
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'components' => array_values(array_map('intval', $data['components'] ?? [])),
        ];
    }
}
