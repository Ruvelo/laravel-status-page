{{-- Pick the status each component gets from the incident. $affected is [id => status]. --}}
<fieldset class="sp-field" style="border: 0; padding: 0; margin: 0 0 1rem">
    <legend style="font-weight: 500; font-size: .875rem; margin: 0 0 .3rem">{{ __('status-page::status.manage.affected') }}</legend>
    <span class="sp-hint" style="margin: 0 0 .6rem">{{ __('status-page::status.manage.affected_hint') }}</span>
    @if ($components->isEmpty())
        <p class="sp-muted">{{ __('status-page::status.manage.no_components') }}</p>
    @endif
    <div class="sp-affected">
        @foreach ($components as $component)
            <div class="sp-affected-row">
                <label for="sp-affected-{{ $component->id }}" style="margin: 0; font-weight: 400">{{ $component->name }}@if ($component->group) <span class="sp-muted">· {{ $component->group }}</span>@endif</label>
                <select id="sp-affected-{{ $component->id }}" name="components[{{ $component->id }}]">
                    <option value="">{{ __('status-page::status.manage.not_affected') }}</option>
                    @foreach (\Ruvelo\StatusPage\Enums\ComponentStatus::incidentImpacts() as $impact)
                        <option value="{{ $impact->value }}" @selected(old('components.'.$component->id, $affected[$component->id] ?? '') === $impact->value)>{{ $impact->label() }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
    </div>
</fieldset>
