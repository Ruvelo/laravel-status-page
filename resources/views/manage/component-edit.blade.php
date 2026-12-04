@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', $component->name)
@section('robots', 'noindex')

@section('status-page')
    @include('status-page::manage.tabs')

    <form method="post" action="{{ route('status-page.manage.components.update', $component) }}" class="sp-panel">
        @csrf
        @method('PUT')
        <div class="sp-head">
            <h2>{{ __('status-page::status.manage.edit_component', ['name' => $component->name]) }}</h2>
            <span class="sp-muted">{{ __('status-page::status.manage.currently', ['status' => $current->label()]) }}</span>
        </div>
        @include('status-page::manage.component-fields', ['component' => $component])
        @if ($component->check_error)
            <p class="sp-error">{{ $component->check_error }}</p>
        @endif
        <button type="submit">{{ __('status-page::status.manage.save') }}</button>
    </form>

    <form method="post" action="{{ route('status-page.manage.components.destroy', $component) }}">
        @csrf
        @method('DELETE')
        <button type="submit" class="sp-btn--danger">{{ __('status-page::status.manage.delete') }}</button>
    </form>
@endsection
