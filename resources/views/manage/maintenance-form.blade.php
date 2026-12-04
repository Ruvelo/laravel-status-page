@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', $maintenance?->title ?? __('status-page::status.manage.new_maintenance'))
@section('robots', 'noindex')

@section('status-page')
    @include('status-page::manage.tabs')
    @php($tz = \Ruvelo\StatusPage\StatusPage::timezone())

    <form method="post" action="{{ $maintenance ? route('status-page.manage.maintenances.update', $maintenance) : route('status-page.manage.maintenances.store') }}" class="sp-panel">
        @csrf
        @if ($maintenance) @method('PUT') @endif
        <h2>{{ $maintenance?->title ?? __('status-page::status.manage.new_maintenance') }}</h2>
        @if ($maintenance)
            <p class="sp-muted"><span class="sp-chip sp-chip--quiet">{{ $maintenance->state()->label() }}</span></p>
        @endif
        <div class="sp-field">
            <label for="sp-title">{{ __('status-page::status.manage.title_field') }}</label>
            <input id="sp-title" type="text" name="title" required maxlength="255" value="{{ old('title', $maintenance?->title) }}">
            @error('title')<p class="sp-error">{{ $message }}</p>@enderror
        </div>
        <div class="sp-fields">
            <div class="sp-field">
                <label for="sp-starts">{{ __('status-page::status.manage.starts_at') }}</label>
                <input id="sp-starts" type="datetime-local" name="starts_at" required value="{{ old('starts_at', $maintenance?->starts_at->setTimezone($tz)->format('Y-m-d\TH:i')) }}">
                <span class="sp-hint">{{ __('status-page::status.manage.in_timezone', ['timezone' => $tz]) }}</span>
                @error('starts_at')<p class="sp-error">{{ $message }}</p>@enderror
            </div>
            <div class="sp-field">
                <label for="sp-ends">{{ __('status-page::status.manage.ends_at') }}</label>
                <input id="sp-ends" type="datetime-local" name="ends_at" required value="{{ old('ends_at', $maintenance?->ends_at->setTimezone($tz)->format('Y-m-d\TH:i')) }}">
                @error('ends_at')<p class="sp-error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="sp-field">
            <label for="sp-body">{{ __('status-page::status.manage.details') }}</label>
            <textarea id="sp-body" name="body">{{ old('body', $maintenance?->body) }}</textarea>
        </div>
        <fieldset class="sp-field" style="border: 0; padding: 0">
            <legend style="font-weight: 500; font-size: .875rem; margin: 0 0 .3rem">{{ __('status-page::status.manage.affected') }}</legend>
            <span class="sp-hint" style="margin: 0 0 .5rem">{{ __('status-page::status.manage.components_hint') }}</span>
            @foreach ($components as $component)
                <label class="sp-check"><input type="checkbox" name="components[]" value="{{ $component->id }}" @checked(in_array($component->id, array_map('intval', (array) old('components', $selected)), true))> {{ $component->name }}</label>
            @endforeach
        </fieldset>
        <button type="submit">{{ $maintenance ? __('status-page::status.manage.save') : __('status-page::status.manage.schedule_button') }}</button>
    </form>

    @if ($maintenance)
        <form method="post" action="{{ route('status-page.manage.maintenances.destroy', $maintenance) }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="sp-btn--danger">{{ __('status-page::status.manage.delete') }}</button>
        </form>
    @endif
@endsection
