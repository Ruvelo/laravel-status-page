<meta name="description" content="@yield('description', __('status-page::status.feed.subtitle', ['name' => \Ruvelo\StatusPage\StatusPage::name()]))">
@hasSection('robots')
    <meta name="robots" content="@yield('robots')">
@endif
@if (Route::has('status-page.feed.atom'))
    <link rel="alternate" type="application/atom+xml" title="{{ __('status-page::status.feed.title', ['name' => \Ruvelo\StatusPage\StatusPage::name()]) }}" href="{{ route('status-page.feed.atom') }}">
@endif
