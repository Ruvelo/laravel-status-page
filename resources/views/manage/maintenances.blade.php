@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', __('status-page::status.manage.maintenance'))
@section('robots', 'noindex')

@section('status-page')
    @include('status-page::manage.tabs')
    @php($tz = \Ruvelo\StatusPage\StatusPage::timezone())

    <div class="sp-head">
        <h2>{{ __('status-page::status.manage.upcoming') }}</h2>
        <a class="sp-btn" href="{{ route('status-page.manage.maintenances.create') }}">{{ __('status-page::status.manage.new_maintenance') }}</a>
    </div>
    @if ($upcoming->isEmpty())
        <p class="sp-empty">{{ __('status-page::status.manage.no_upcoming') }}</p>
    @else
        @include('status-page::manage.maintenance-table', ['maintenances' => $upcoming, 'actions' => true])
    @endif

    <h2>{{ __('status-page::status.manage.past') }}</h2>
    @if ($past->isEmpty())
        <p class="sp-empty">{{ __('status-page::status.manage.no_past') }}</p>
    @else
        @include('status-page::manage.maintenance-table', ['maintenances' => $past, 'actions' => false])
        @include('status-page::partials.pager', ['paginator' => $past])
    @endif
@endsection
