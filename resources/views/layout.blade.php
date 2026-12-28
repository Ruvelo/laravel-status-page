<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · @endif{{ \Ruvelo\StatusPage\StatusPage::name() }} {{ mb_strtolower(__('status-page::status.title')) }}</title>
    @include('status-page::partials.meta')
    @include('status-page::partials.styles', ['embedded' => false])
    <style @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
        body.ruvelo-status-page { margin: 0; min-height: 100vh; }
        body.ruvelo-status-page::before { content: ""; position: fixed; inset: 0 0 auto; height: 3px; z-index: 40; background: linear-gradient(90deg, var(--status-accent), var(--status-accent-2)); }
    </style>
</head>
<body class="ruvelo-status-page">
    @include('status-page::partials.page')
</body>
</html>
