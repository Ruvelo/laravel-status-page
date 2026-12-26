@php($tz = \Ruvelo\StatusPage\StatusPage::timezone())
<p><strong>{{ $maintenance->state()->label() }}</strong>: {{ __('status-page::status.maintenance_window', [
    'start' => $maintenance->starts_at->setTimezone($tz)->translatedFormat('j M Y, H:i'),
    'end' => $maintenance->endsAt()->setTimezone($tz)->translatedFormat('j M Y, H:i T'),
]) }}</p>
@if ($maintenance->publicComponents()->isNotEmpty())
<p>{{ __('status-page::status.affects', ['components' => $maintenance->publicComponents()->pluck('name')->join(', ')]) }}</p>
@endif
@if (filled($maintenance->body))
<p>{!! nl2br(e((string) $maintenance->body)) !!}</p>
@endif
