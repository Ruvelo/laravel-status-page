@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('title', __('status-page::status.manage.components'))
@section('robots', 'noindex')

@section('status-page')
    @include('status-page::manage.tabs')

    @if ($components->isEmpty())
        <p class="sp-empty">{{ __('status-page::status.manage.no_components') }}</p>
    @else
        <div class="sp-table-wrap">
            <table class="sp-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('status-page::status.manage.name') }}</th>
                        <th scope="col">{{ __('status-page::status.manage.group') }}</th>
                        <th scope="col">{{ __('status-page::status.manage.state') }}</th>
                        <th scope="col">{{ __('status-page::status.manage.check') }}</th>
                        <th scope="col"><span class="sp-sr">{{ __('status-page::status.manage.edit') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($components as $component)
                        <tr>
                            <td>
                                <a href="{{ route('status-page.manage.components.edit', $component) }}">{{ $component->name }}</a>
                                @unless ($component->visible)<small>{{ __('status-page::status.manage.hidden') }}</small>@endunless
                            </td>
                            <td>{{ $component->group }}</td>
                            <td>@include('status-page::partials.status', ['status' => $component->current_status])</td>
                            <td>
                                @if ($component->hasCheck())
                                    @if ($component->check_ok === false)
                                        <span class="sp-chip sp-tone-danger">{{ __('status-page::status.manage.check_failing', ['count' => $component->check_failures]) }}</span>
                                    @elseif ($component->check_ok)
                                        <span class="sp-chip sp-tone-success">{{ __('status-page::status.manage.check_ok') }}</span>
                                    @endif
                                    <small>{{ $component->checked_at ? __('status-page::status.manage.last_check', ['time' => $component->checked_at->diffForHumans()]) : \Illuminate\Support\Str::limit((string) $component->check_url, 40) }}</small>
                                @endif
                            </td>
                            <td class="sp-actions"><a class="sp-btn sp-btn--quiet sp-btn--small" href="{{ route('status-page.manage.components.edit', $component) }}">{{ __('status-page::status.manage.edit') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <form method="post" action="{{ route('status-page.manage.components.store') }}" class="sp-panel">
        @csrf
        <h2>{{ __('status-page::status.manage.add_component') }}</h2>
        @include('status-page::manage.component-fields', ['component' => null])
        <button type="submit">{{ __('status-page::status.manage.add_component') }}</button>
    </form>
@endsection
