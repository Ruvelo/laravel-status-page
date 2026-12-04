@php($tz = \Ruvelo\StatusPage\StatusPage::timezone())
<div class="sp-table-wrap">
    <table class="sp-table">
        <thead>
            <tr>
                <th scope="col">{{ __('status-page::status.manage.maintenance') }}</th>
                <th scope="col">{{ __('status-page::status.manage.state') }}</th>
                <th scope="col">{{ __('status-page::status.manage.when') }}</th>
                <th scope="col"><span class="sp-sr">{{ __('status-page::status.manage.edit') }}</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($maintenances as $maintenance)
                @php($state = $maintenance->state())
                <tr>
                    <td>
                        <a href="{{ route('status-page.manage.maintenances.edit', $maintenance) }}">{{ $maintenance->title }}</a>
                        <small>{{ $maintenance->components->pluck('name')->join(', ') }}</small>
                    </td>
                    <td><span class="sp-chip @if ($state === \Ruvelo\StatusPage\Enums\MaintenanceState::InProgress) sp-tone-info @else sp-chip--quiet @endif">{{ $state->label() }}</span></td>
                    <td>{{ $maintenance->starts_at->setTimezone($tz)->translatedFormat('j M Y, H:i') }} → {{ $maintenance->endsAt()->setTimezone($tz)->translatedFormat('H:i') }}</td>
                    <td class="sp-actions">
                        @if ($actions)
                            @if ($state === \Ruvelo\StatusPage\Enums\MaintenanceState::InProgress)
                                <form method="post" action="{{ route('status-page.manage.maintenances.complete', $maintenance) }}">@csrf<button type="submit" class="sp-btn--small">{{ __('status-page::status.manage.complete_now') }}</button></form>
                            @endif
                            <form method="post" action="{{ route('status-page.manage.maintenances.cancel', $maintenance) }}">@csrf<button type="submit" class="sp-btn--quiet sp-btn--small">{{ __('status-page::status.manage.cancel') }}</button></form>
                        @endif
                        <a class="sp-btn sp-btn--quiet sp-btn--small" href="{{ route('status-page.manage.maintenances.edit', $maintenance) }}">{{ __('status-page::status.manage.edit') }}</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
