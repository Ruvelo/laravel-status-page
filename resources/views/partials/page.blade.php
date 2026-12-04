@php($managing = request()->routeIs('status-page.manage.*'))
<a class="sp-skip" href="#status-page-main">{{ __('status-page::status.skip') }}</a>
<header class="sp-top">
    <div class="sp-bar">
        <a class="sp-brand" href="{{ route('status-page.index') }}"><span class="sp-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr(\Ruvelo\StatusPage\StatusPage::name(), 0, 1)) }}</span>{{ \Ruvelo\StatusPage\StatusPage::name() }} {{ mb_strtolower(__('status-page::status.title')) }}</a>
        <nav aria-label="{{ __('status-page::status.title') }}">
            @if (config('status-page.app.url') && config('status-page.app.label'))
                <a href="{{ config('status-page.app.url') }}">{{ config('status-page.app.label') }}</a>
            @endif
            @if (\Ruvelo\StatusPage\StatusPage::subscriptionsEnabled() && ! $managing)
                <a href="{{ route('status-page.index') }}#subscribe">{{ __('status-page::status.subscribe.button') }}</a>
            @endif
            @if ($canManage ?? false)
                @if ($managing)
                    <a href="{{ route('status-page.index') }}">{{ __('status-page::status.view_public') }}</a>
                @else
                    <a class="sp-btn sp-btn--small" href="{{ route('status-page.manage.incidents') }}">{{ __('status-page::status.manage_link') }}</a>
                @endif
            @endif
        </nav>
    </div>
</header>

<main class="sp-page @if ($managing) sp-page--wide @endif" id="status-page-main">
    @if (session('status-page.status'))
        <p class="sp-flash" role="status">{{ session('status-page.status') }}</p>
    @endif
    @yield('status-page')
</main>

<footer class="sp-foot">
    <div class="sp-foot-in">
        <span>
            <a href="{{ route('status-page.feed.atom') }}">Atom</a> ·
            <a href="{{ route('status-page.feed.rss') }}">RSS</a>
            @if (Route::has('status-page.json')) · <a href="{{ route('status-page.json') }}">JSON</a>@endif
        </span>
        <span>{!! __('status-page::status.powered_by', ['package' => '<a href="https://github.com/Ruvelo/laravel-status-page">Laravel Status Page</a>']) !!}</span>
    </div>
</footer>
