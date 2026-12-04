@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', $maintenance->title)

@section('status-page')
    <p><a href="{{ route('status-page.index') }}">← {{ __('status-page::status.back') }}</a></p>
    @include('status-page::partials.maintenance-card', ['maintenance' => $maintenance])
    @if ($canManage)
        <p><a class="sp-btn sp-btn--quiet sp-btn--small" href="{{ route('status-page.manage.maintenances.edit', $maintenance) }}">{{ __('status-page::status.manage.edit') }}</a></p>
    @endif
@endsection
