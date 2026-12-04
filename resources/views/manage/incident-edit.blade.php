@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', $incident->title)
@section('robots', 'noindex')

@section('status-page')
    @include('status-page::manage.tabs')
    @php($tz = \Ruvelo\StatusPage\StatusPage::timezone())

    <div class="sp-head">
        <h2>{{ $incident->title }}</h2>
        <a href="{{ $incident->url() }}">{{ __('status-page::status.view_public') }} →</a>
    </div>
    <p class="sp-card-meta">
        <span class="sp-chip sp-tone-{{ $incident->isOpen() ? $incident->impact->tone() : 'success' }}">{{ $incident->state->label() }}</span>
        <span>{{ __('status-page::status.started', ['time' => $incident->started_at->setTimezone($tz)->translatedFormat('j M Y, H:i T')]) }}</span>
        <span>{{ __($incident->isOpen() ? 'status-page::status.ongoing_for' : 'status-page::status.lasted', ['duration' => $incident->duration()]) }}</span>
        @if ($incident->automatic)<span>{{ __('status-page::status.manage.automatic') }}</span>@endif
    </p>

    @if ($incident->isOpen())
        <form method="post" action="{{ route('status-page.manage.incidents.updates.store', $incident) }}" class="sp-panel">
            @csrf
            <h3>{{ __('status-page::status.manage.post_update') }}</h3>
            <div class="sp-field" style="max-width: 16rem">
                <label for="sp-state">{{ __('status-page::status.manage.state') }}</label>
                <select id="sp-state" name="state">
                    @foreach (\Ruvelo\StatusPage\Enums\IncidentState::cases() as $state)
                        <option value="{{ $state->value }}" @selected(old('state', $incident->state->value) === $state->value)>{{ $state->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp-field">
                <label for="sp-body">{{ __('status-page::status.manage.message') }}</label>
                <textarea id="sp-body" name="body" required>{{ old('body') }}</textarea>
                @error('body')<p class="sp-error">{{ $message }}</p>@enderror
            </div>
            @include('status-page::manage.affected', ['components' => $components, 'affected' => $affected])
            <button type="submit">{{ __('status-page::status.manage.post_button') }}</button>
        </form>

        <form method="post" action="{{ route('status-page.manage.incidents.resolve', $incident) }}" class="sp-panel">
            @csrf
            <h3>{{ __('status-page::status.manage.resolve') }}</h3>
            <div class="sp-field">
                <label for="sp-resolve" class="sp-sr">{{ __('status-page::status.manage.message') }}</label>
                <input id="sp-resolve" type="text" name="body" placeholder="{{ __('status-page::status.manage.resolve_placeholder') }}">
                <span class="sp-hint">{{ __('status-page::status.manage.resolve_hint') }}</span>
            </div>
            <button type="submit">{{ __('status-page::status.manage.resolve') }}</button>
        </form>
    @endif

    <section class="sp-panel">
        <h3>{{ __('status-page::status.sections.timeline') }}</h3>
        @include('status-page::partials.timeline', ['incident' => $incident, 'timezone' => $tz])
    </section>

    <form method="post" action="{{ route('status-page.manage.incidents.update', $incident) }}" class="sp-panel">
        @csrf
        @method('PUT')
        <h3>{{ __('status-page::status.manage.edit_details') }}</h3>
        <div class="sp-field">
            <label for="sp-title">{{ __('status-page::status.manage.title_field') }}</label>
            <input id="sp-title" type="text" name="title" required maxlength="255" value="{{ old('title', $incident->title) }}">
        </div>
        <div class="sp-fields">
            <div class="sp-field">
                <label for="sp-impact">{{ __('status-page::status.manage.impact') }}</label>
                <select id="sp-impact" name="impact">
                    @foreach (\Ruvelo\StatusPage\Enums\ComponentStatus::incidentImpacts() as $impact)
                        <option value="{{ $impact->value }}" @selected(old('impact', $incident->impact->value) === $impact->value)>{{ $impact->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp-field">
                <label for="sp-started">{{ __('status-page::status.manage.started_at') }}</label>
                <input id="sp-started" type="datetime-local" name="started_at" required value="{{ old('started_at', $incident->started_at->setTimezone($tz)->format('Y-m-d\TH:i')) }}">
                <span class="sp-hint">{{ __('status-page::status.manage.in_timezone', ['timezone' => $tz]) }}</span>
            </div>
        </div>
        <button type="submit" class="sp-btn--quiet">{{ __('status-page::status.manage.save') }}</button>
    </form>

    <form method="post" action="{{ route('status-page.manage.incidents.destroy', $incident) }}" class="sp-panel">
        @csrf
        @method('DELETE')
        <h3>{{ __('status-page::status.manage.delete_incident') }}</h3>
        <p class="sp-muted">{{ __('status-page::status.manage.delete_incident_hint') }}</p>
        <button type="submit" class="sp-btn--danger">{{ __('status-page::status.manage.delete') }}</button>
    </form>
@endsection
