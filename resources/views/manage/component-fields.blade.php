{{-- The fields of a component, for the add and edit forms. $component may be null. --}}
<div class="sp-fields">
    <div class="sp-field">
        <label for="sp-name">{{ __('status-page::status.manage.name') }}</label>
        <input id="sp-name" type="text" name="name" required maxlength="255" value="{{ old('name', $component?->name) }}">
        @error('name')<p class="sp-error">{{ $message }}</p>@enderror
    </div>
    <div class="sp-field">
        <label for="sp-group">{{ __('status-page::status.manage.group') }}</label>
        <input id="sp-group" type="text" name="group" maxlength="255" list="sp-groups" value="{{ old('group', $component?->group) }}">
        <datalist id="sp-groups">@foreach ($groups as $group)<option value="{{ $group }}">@endforeach</datalist>
        <span class="sp-hint">{{ __('status-page::status.manage.group_hint') }}</span>
    </div>
</div>
<div class="sp-field">
    <label for="sp-description">{{ __('status-page::status.manage.description') }}</label>
    <input id="sp-description" type="text" name="description" maxlength="500" value="{{ old('description', $component?->description) }}">
</div>
<div class="sp-fields">
    <div class="sp-field">
        <label for="sp-status">{{ __('status-page::status.manage.own_status') }}</label>
        <select id="sp-status" name="status">
            @foreach (\Ruvelo\StatusPage\Enums\ComponentStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(old('status', $component?->status->value ?? 'operational') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <span class="sp-hint">{{ __('status-page::status.manage.own_status_hint') }}</span>
    </div>
    <div class="sp-field">
        <label for="sp-position">{{ __('status-page::status.manage.position') }}</label>
        <input id="sp-position" type="number" name="position" min="0" value="{{ old('position', $component?->position) }}">
    </div>
</div>
<div class="sp-field">
    <input type="hidden" name="visible" value="0">
    <label class="sp-check"><input type="checkbox" name="visible" value="1" @checked(old('visible', $component?->visible ?? true))> {{ __('status-page::status.manage.visible') }}</label>
</div>
<fieldset class="sp-panel" style="margin: 0 0 1rem">
    <legend style="font-weight: 600; padding: 0 .3rem">{{ __('status-page::status.manage.check') }}</legend>
    @unless (\Ruvelo\StatusPage\StatusPage::checksEnabled())
        <p class="sp-muted" style="margin-top: 0">{{ __('status-page::status.manage.checks_off') }}</p>
    @endunless
    <div class="sp-field">
        <label for="sp-check-url">{{ __('status-page::status.manage.check_url') }}</label>
        <input id="sp-check-url" type="url" name="check_url" maxlength="2048" placeholder="https://example.com/up" value="{{ old('check_url', $component?->check_url) }}">
        <span class="sp-hint">{{ __('status-page::status.manage.check_hint', ['failures' => (int) config('status-page.checks.failures', 3)]) }}</span>
        @error('check_url')<p class="sp-error">{{ $message }}</p>@enderror
    </div>
    <div class="sp-fields">
        <div class="sp-field">
            <label for="sp-check-status">{{ __('status-page::status.manage.expected_status') }}</label>
            <input id="sp-check-status" type="number" name="check_expected_status" min="100" max="599" value="{{ old('check_expected_status', $component?->check_expected_status ?? 200) }}">
        </div>
        <div class="sp-field">
            <label for="sp-check-timeout">{{ __('status-page::status.manage.timeout') }}</label>
            <input id="sp-check-timeout" type="number" name="check_timeout" min="1" max="60" value="{{ old('check_timeout', $component?->check_timeout ?? 5) }}">
        </div>
    </div>
</fieldset>
