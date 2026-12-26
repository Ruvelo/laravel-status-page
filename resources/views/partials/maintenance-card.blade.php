@php($state = $maintenance->state())
<article class="sp-card sp-tone-info">
    <h3><a href="{{ $maintenance->url() }}">{{ $maintenance->title }}</a></h3>
    <div class="sp-card-meta">
        <span class="sp-chip @if ($state !== \Ruvelo\StatusPage\Enums\MaintenanceState::InProgress) sp-chip--quiet @endif">{{ $state->label() }}</span>
        <span>{{ __('status-page::status.maintenance_window', [
            'start' => $maintenance->starts_at->setTimezone($timezone)->translatedFormat('j M Y, H:i'),
            'end' => $maintenance->endsAt()->setTimezone($timezone)->translatedFormat('j M Y, H:i T'),
        ]) }}</span>
        @include('status-page::partials.affects', ['components' => $maintenance->publicComponents()])
    </div>
    @if (filled($maintenance->body))
        <p class="sp-body">{{ $maintenance->body }}</p>
    @endif
</article>
