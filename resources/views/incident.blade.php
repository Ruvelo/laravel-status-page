@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', $incident->title)
@section('description', \Illuminate\Support\Str::limit((string) $incident->updates->first()?->body, 160))

@section('status-page')
    <p><a href="{{ route('status-page.index') }}">← {{ __('status-page::status.back') }}</a></p>
    <article class="sp-card sp-tone-{{ $incident->isOpen() ? $incident->impact->tone() : 'success' }}">
        <h1 style="margin: 0 0 .5rem; font-size: 1.5rem">{{ $incident->title }}</h1>
        <div class="sp-card-meta">
            <span class="sp-chip">{{ $incident->isOpen() ? $incident->impact->label() : $incident->state->label() }}</span>
            <span>{{ __('status-page::status.started', ['time' => $incident->started_at->setTimezone($timezone)->translatedFormat('j M Y, H:i T')]) }}</span>
            <span>{{ __($incident->isOpen() ? 'status-page::status.ongoing_for' : 'status-page::status.lasted', ['duration' => $incident->duration()]) }}</span>
        </div>
        @if ($incident->publicComponents()->isNotEmpty())
            <ul class="sp-row" style="list-style: none; padding: 0; margin: 0 0 1rem" aria-label="{{ __('status-page::status.manage.affected') }}">
                @foreach ($incident->publicComponents() as $component)
                    <li class="sp-chip sp-chip--quiet">{{ $component->name }} · {{ $incident->statusFor($component)->label() }}</li>
                @endforeach
            </ul>
        @endif
        <h2 style="margin: 1rem 0 .5rem; font-size: 1rem">{{ __('status-page::status.sections.timeline') }}</h2>
        @include('status-page::partials.timeline', ['incident' => $incident])
    </article>
    @if ($canManage)
        <p><a class="sp-btn sp-btn--quiet sp-btn--small" href="{{ route('status-page.manage.incidents.edit', $incident) }}">{{ __('status-page::status.manage.edit') }}</a></p>
    @endif
@endsection
