@php($tz = \Ruvelo\StatusPage\StatusPage::timezone())
<div class="sp-table-wrap">
    <table class="sp-table">
        <thead>
            <tr>
                <th scope="col">{{ __('status-page::status.manage.incident') }}</th>
                <th scope="col">{{ __('status-page::status.manage.impact') }}</th>
                <th scope="col">{{ __('status-page::status.manage.state') }}</th>
                <th scope="col">{{ __('status-page::status.manage.started_at') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($incidents as $incident)
                <tr>
                    <td>
                        <a href="{{ route('status-page.manage.incidents.edit', $incident) }}">{{ $incident->title }}</a>
                        <small>{{ $incident->components->pluck('name')->join(', ') }}@if ($incident->automatic) · {{ __('status-page::status.manage.automatic') }}@endif</small>
                    </td>
                    <td><span class="sp-chip sp-tone-{{ $incident->impact->tone() }}">{{ $incident->impact->label() }}</span></td>
                    <td>{{ $incident->state->label() }}</td>
                    <td>{{ $incident->started_at->setTimezone($tz)->translatedFormat('j M Y, H:i') }}<small>{{ $incident->duration() }}</small></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
