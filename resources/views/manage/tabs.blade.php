<div class="sp-head">
    <h1>{{ __('status-page::status.manage.title') }}</h1>
</div>
<nav class="sp-admin-tabs" aria-label="{{ __('status-page::status.manage_link') }}">
    <a href="{{ route('status-page.manage.incidents') }}" @if (request()->routeIs('status-page.manage.incidents*')) aria-current="page" @endif>{{ __('status-page::status.manage.incidents') }}</a>
    <a href="{{ route('status-page.manage.components') }}" @if (request()->routeIs('status-page.manage.components*')) aria-current="page" @endif>{{ __('status-page::status.manage.components') }}</a>
    <a href="{{ route('status-page.manage.maintenances') }}" @if (request()->routeIs('status-page.manage.maintenances*')) aria-current="page" @endif>{{ __('status-page::status.manage.maintenance') }}</a>
    @if (\Ruvelo\StatusPage\StatusPage::subscriptionsEnabled())
        <a href="{{ route('status-page.manage.subscribers') }}" @if (request()->routeIs('status-page.manage.subscribers*')) aria-current="page" @endif>{{ __('status-page::status.manage.subscribers') }}</a>
    @endif
</nav>
