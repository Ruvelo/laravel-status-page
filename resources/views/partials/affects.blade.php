@if ($components->isNotEmpty())
    <span>{{ __('status-page::status.affects', ['components' => $components->pluck('name')->join(', ')]) }}</span>
@endif
