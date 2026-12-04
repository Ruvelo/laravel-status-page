@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', __('status-page::status.manage.subscribers'))
@section('robots', 'noindex')

@section('status-page')
    @include('status-page::manage.tabs')

    <p class="sp-muted">{{ __('status-page::status.manage.subscribers_count', ['confirmed' => $confirmed, 'total' => $subscribers->total()]) }}</p>
    @if ($subscribers->isEmpty())
        <p class="sp-empty">{{ __('status-page::status.manage.no_subscribers') }}</p>
    @else
        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('status-page::status.manage.email') }}</th>
                        <th scope="col">{{ __('status-page::status.manage.state') }}</th>
                        <th scope="col">{{ __('status-page::status.manage.since') }}</th>
                        <th scope="col"><span class="sp-sr">{{ __('status-page::status.manage.remove') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($subscribers as $subscriber)
                        <tr>
                            <td>{{ $subscriber->email }}</td>
                            <td>{{ $subscriber->confirmed_at ? __('status-page::status.manage.confirmed') : __('status-page::status.manage.pending') }}</td>
                            <td>{{ $subscriber->created_at->translatedFormat('j M Y') }}</td>
                            <td class="sp-actions">
                                <form method="post" action="{{ route('status-page.manage.subscribers.destroy', $subscriber) }}">@csrf @method('DELETE')<button type="submit" class="sp-btn--danger sp-btn--small">{{ __('status-page::status.manage.remove') }}</button></form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('status-page::partials.pager', ['paginator' => $subscribers])
    @endif
@endsection
