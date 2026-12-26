@php($tz = \Ruvelo\StatusPage\StatusPage::timezone())
@if ($incident->publicComponents()->isNotEmpty())
<p>{{ __('status-page::status.affects', ['components' => $incident->publicComponents()->pluck('name')->join(', ')]) }}</p>
@endif
@foreach ($incident->updates as $update)
<p><strong>{{ $update->state->label() }}</strong> ({{ $update->created_at->setTimezone($tz)->translatedFormat('j M Y, H:i T') }}): {!! nl2br(e($update->body)) !!}</p>
@endforeach
