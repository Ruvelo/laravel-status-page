<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Controllers\Manage;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Ruvelo\StatusPage\Enums\ComponentStatus;
use Ruvelo\StatusPage\Http\Controllers\Controller;
use Ruvelo\StatusPage\Models\Component;
use Ruvelo\StatusPage\StatusPage;

class ComponentController extends Controller
{
    public function index(): View
    {
        return view('status-page::manage.components', [
            'components' => StatusPage::components(withHidden: true),
            'groups' => Component::query()->whereNotNull('group')->distinct()->orderBy('group')->pluck('group'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $component = StatusPage::saveComponent($this->validated($request));

        return $this->done('status-page.manage.components', [], __('status-page::status.manage.component_saved', ['name' => $component->name]));
    }

    public function edit(Component $component): View
    {
        return view('status-page::manage.component-edit', [
            'component' => $component,
            'current' => StatusPage::statusOf($component),
            'groups' => Component::query()->whereNotNull('group')->distinct()->orderBy('group')->pluck('group'),
        ]);
    }

    public function update(Request $request, Component $component): RedirectResponse
    {
        StatusPage::saveComponent($this->validated($request), $component);

        return $this->done('status-page.manage.components', [], __('status-page::status.manage.component_saved', ['name' => $component->name]));
    }

    public function destroy(Component $component): RedirectResponse
    {
        StatusPage::deleteComponent($component);

        return $this->done('status-page.manage.components', [], __('status-page::status.manage.component_deleted', ['name' => $component->name]));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'group' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'status' => ['nullable', Rule::enum(ComponentStatus::class)],
            'visible' => ['nullable', 'boolean'],
            'check_url' => ['nullable', 'url:http,https', 'max:2048'],
            'check_expected_status' => ['nullable', 'integer', 'min:100', 'max:599'],
            'check_timeout' => ['nullable', 'integer', 'min:1', 'max:60'],
        ]);

        return array_filter([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'group' => filled($data['group'] ?? null) ? trim((string) $data['group']) : null,
            'position' => isset($data['position']) ? (int) $data['position'] : null,
            'status' => $data['status'] ?? 'operational',
            'visible' => $request->boolean('visible'),
            'check_url' => $data['check_url'] ?? null,
            'check_expected_status' => (int) ($data['check_expected_status'] ?? 200),
            'check_timeout' => (int) ($data['check_timeout'] ?? 5),
        ], fn ($value, $key) => $value !== null || in_array($key, ['description', 'group', 'check_url'], true), ARRAY_FILTER_USE_BOTH);
    }
}
