@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', __('status-page::status.sections.history'))

@section('status-page')
    <p><a href="{{ route('status-page.index') }}">← {{ __('status-page::status.back') }}</a></p>
    <h1 style="margin: 0 0 .25rem">{{ __('status-page::status.sections.history') }}</h1>
    <p class="sp-muted">{{ __('status-page::status.times_in', ['timezone' => $timezone]) }}</p>

    @forelse ($months as $month => $list)
        <h2>{{ \Carbon\CarbonImmutable::createFromFormat('Y-m', $month, $timezone)?->translatedFormat('F Y') }}</h2>
        @foreach ($list as $incident)
            <article class="sp-card sp-tone-{{ $incident->impact->tone() }}">
                <h3><a href="{{ $incident->url() }}">{{ $incident->title }}</a></h3>
                <div class="sp-card-meta" style="margin: 0">
                    <span class="sp-chip">{{ $incident->impact->label() }}</span>
                    <span>{{ $incident->started_at->setTimezone($timezone)->translatedFormat('j M, H:i') }} · {{ __('status-page::status.lasted', ['duration' => $incident->duration()]) }}</span>
                    @include('status-page::partials.affects', ['components' => $incident->publicComponents()])
                </div>
            </article>
        @endforeach
    @empty
        <p class="sp-empty">{{ __('status-page::status.history.empty') }}</p>
    @endforelse

    @include('status-page::partials.pager', ['paginator' => $incidents])

    @if ($maintenances->isNotEmpty() && $incidents->onFirstPage())
        <h2>{{ __('status-page::status.sections.past_maintenance') }}</h2>
        @foreach ($maintenances as $maintenance)
            <article class="sp-card sp-tone-info">
                <h3><a href="{{ $maintenance->url() }}">{{ $maintenance->title }}</a></h3>
                <div class="sp-card-meta" style="margin: 0">
                    <span>{{ __('status-page::status.maintenance_window', [
                        'start' => $maintenance->starts_at->setTimezone($timezone)->translatedFormat('j M Y, H:i'),
                        'end' => $maintenance->endsAt()->setTimezone($timezone)->translatedFormat('j M Y, H:i'),
                    ]) }}</span>
                </div>
            </article>
        @endforeach
    @endif
@endsection
