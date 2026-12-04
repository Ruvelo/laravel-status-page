@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', __('status-page::status.manage.new_incident'))
@section('robots', 'noindex')

@section('status-page')
    @include('status-page::manage.tabs')

    <form method="post" action="{{ route('status-page.manage.incidents.store') }}" class="sp-panel">
        @csrf
        <h2>{{ __('status-page::status.manage.new_incident') }}</h2>
        <div class="sp-field">
            <label for="sp-title">{{ __('status-page::status.manage.title_field') }}</label>
            <input id="sp-title" type="text" name="title" required maxlength="255" value="{{ old('title') }}">
            <span class="sp-hint">{{ __('status-page::status.manage.title_hint') }}</span>
            @error('title')<p class="sp-error">{{ $message }}</p>@enderror
        </div>
        <div class="sp-fields">
            <div class="sp-field">
                <label for="sp-state">{{ __('status-page::status.manage.state') }}</label>
                <select id="sp-state" name="state">
                    @foreach (['investigating', 'identified', 'monitoring'] as $state)
                        <option value="{{ $state }}" @selected(old('state', 'investigating') === $state)>{{ \Ruvelo\StatusPage\Enums\IncidentState::from($state)->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp-field">
                <label for="sp-impact">{{ __('status-page::status.manage.impact') }}</label>
                <select id="sp-impact" name="impact">
                    @foreach (\Ruvelo\StatusPage\Enums\ComponentStatus::incidentImpacts() as $impact)
                        <option value="{{ $impact->value }}" @selected(old('impact', 'degraded') === $impact->value)>{{ $impact->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sp-field">
                <label for="sp-started">{{ __('status-page::status.manage.started_at') }}</label>
                <input id="sp-started" type="datetime-local" name="started_at" value="{{ old('started_at', now()->setTimezone(\Ruvelo\StatusPage\StatusPage::timezone())->format('Y-m-d\TH:i')) }}">
                <span class="sp-hint">{{ __('status-page::status.manage.in_timezone', ['timezone' => \Ruvelo\StatusPage\StatusPage::timezone()]) }}</span>
            </div>
        </div>
        <div class="sp-field">
            <label for="sp-body">{{ __('status-page::status.manage.message') }}</label>
            <textarea id="sp-body" name="body" required>{{ old('body') }}</textarea>
            <span class="sp-hint">{{ __('status-page::status.manage.message_hint') }}</span>
            @error('body')<p class="sp-error">{{ $message }}</p>@enderror
        </div>
        @include('status-page::manage.affected', ['components' => $components, 'affected' => []])
        <button type="submit">{{ __('status-page::status.manage.open_button') }}</button>
    </form>
@endsection
