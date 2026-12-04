@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', __('status-page::status.manage.incidents'))
@section('robots', 'noindex')

@section('status-page')
    @include('status-page::manage.tabs')
    @php($tz = \Ruvelo\StatusPage\StatusPage::timezone())

    <div class="sp-head">
        <h2>{{ __('status-page::status.manage.open_incidents') }}</h2>
        <a class="sp-btn" href="{{ route('status-page.manage.incidents.create') }}">{{ __('status-page::status.manage.new_incident') }}</a>
    </div>
    @if ($open->isEmpty())
        <p class="sp-empty">{{ __('status-page::status.manage.no_open') }}</p>
    @else
        @include('status-page::manage.incident-table', ['incidents' => $open])
    @endif

    <h2>{{ __('status-page::status.manage.resolved_incidents') }}</h2>
    @if ($resolved->isEmpty())
        <p class="sp-empty">{{ __('status-page::status.manage.no_resolved') }}</p>
    @else
        @include('status-page::manage.incident-table', ['incidents' => $resolved])
        @include('status-page::partials.pager', ['paginator' => $resolved])
    @endif
@endsection
