@extends(\Ruvelo\StatusPage\StatusPage::layout())

@section('status-page')
    <section class="sp-banner sp-tone-{{ $overall->tone() }}" aria-labelledby="status-page-overall">
        <span class="sp-icon">@include('status-page::partials.icon', ['status' => $overall])</span>
        <div>
            <h1 id="status-page-overall">{{ $overall->headline() }}</h1>
            <p>{{ __('status-page::status.updated', ['time' => now()->setTimezone($timezone)->translatedFormat('j M Y, H:i T')]) }}</p>
        </div>
    </section>

    @if ($incidents->isNotEmpty())
        <h2>{{ __('status-page::status.sections.incidents') }}</h2>
        @foreach ($incidents as $incident)
            <article class="sp-card sp-tone-{{ $incident->impact->tone() }}">
                <h3><a href="{{ $incident->url() }}">{{ $incident->title }}</a></h3>
                <div class="sp-card-meta">
                    <span class="sp-chip">{{ $incident->impact->label() }}</span>
                    <span>{{ __('status-page::status.ongoing_for', ['duration' => $incident->duration()]) }}</span>
                    @include('status-page::partials.affects', ['components' => $incident->publicComponents()])
                </div>
                @include('status-page::partials.timeline', ['incident' => $incident])
            </article>
        @endforeach
    @endif

    @if ($inProgress->isNotEmpty() || $scheduled->isNotEmpty())
        <h2>{{ __('status-page::status.sections.maintenance') }}</h2>
        @foreach ($inProgress->concat($scheduled) as $maintenance)
            @include('status-page::partials.maintenance-card', ['maintenance' => $maintenance])
        @endforeach
    @endif

    <h2>{{ __('status-page::status.sections.components') }}</h2>
    @forelse ($groups as $group => $rows)
        <section class="sp-group" @if ($group !== '') aria-labelledby="status-page-group-{{ $loop->index }}" @endif>
            @if ($group !== '')
                <h3 class="sp-group-name" id="status-page-group-{{ $loop->index }}">{{ $group }}</h3>
            @endif
            @foreach ($rows as $row)
                @php($component = $row->component)
                <div class="sp-component">
                    <div class="sp-component-head">
                        <span class="sp-component-name">{{ $component->name }}@if ($component->description)<small>{{ $component->description }}</small>@endif</span>
                        @include('status-page::partials.status', ['status' => $component->current_status])
                    </div>
                    <div class="sp-bars" role="img" aria-label="{{ __('status-page::status.history.summary', ['name' => $component->name, 'days' => $history->days, 'uptime' => $row->uptimeLabel(), 'incidents' => $row->daysWithIncidents()]) }}">
                        @foreach ($row->days as $day)
                            <span class="sp-bar-day sp-tone-{{ $day->status->tone() }}" title="{{ $day->summary() }}"></span>
                        @endforeach
                    </div>
                    <div class="sp-bars-foot" aria-hidden="true">
                        <span>{{ __('status-page::status.history.days_ago', ['days' => $history->days]) }}</span>
                        <span>{{ __('status-page::status.history.uptime', ['uptime' => $row->uptimeLabel()]) }}</span>
                        <span>{{ __('status-page::status.history.today') }}</span>
                    </div>
                </div>
            @endforeach
        </section>
    @empty
        <p class="sp-empty">
            {{ __('status-page::status.empty.components') }}
            @if ($canManage)
                <br><a href="{{ route('status-page.manage.components') }}">{{ __('status-page::status.empty.components_manage') }}</a>
            @endif
        </p>
    @endforelse
    @if ($groups->isNotEmpty())
        <p class="sp-muted">{{ __('status-page::status.history.legend') }}</p>
    @endif

    @if (count($recentDays) > 0)
        <h2>{{ __('status-page::status.sections.recent') }}</h2>
        <ol class="sp-days">
            @foreach ($recentDays as $day)
                <li>
                    <h3>{{ $day['date']->translatedFormat('j F Y') }}</h3>
                    @if ($day['incidents']->isEmpty())
                        <p class="sp-muted" style="margin: 0">{{ __('status-page::status.history.no_incidents_day') }}</p>
                    @else
                        <ul>
                            @foreach ($day['incidents'] as $incident)
                                <li>
                                    <a href="{{ $incident->url() }}">{{ $incident->title }}</a>
                                    <span class="sp-chip sp-tone-{{ $incident->isOpen() ? $incident->impact->tone() : 'success' }}">{{ $incident->state->label() }}</span>
                                    @if ($incident->updates->first())
                                        <p class="sp-body">{{ \Illuminate\Support\Str::limit($incident->updates->first()->body, 240) }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
    <p><a href="{{ route('status-page.history') }}">{{ __('status-page::status.history.archive') }} →</a></p>

    @if (\Ruvelo\StatusPage\StatusPage::subscriptionsEnabled())
        <section class="sp-panel sp-panel--soft" id="subscribe" aria-labelledby="status-page-subscribe">
            <h2 id="status-page-subscribe">{{ __('status-page::status.subscribe.title') }}</h2>
            <p class="sp-lede" style="margin: 0 0 .9rem">{{ __('status-page::status.subscribe.intro') }}</p>
            <form method="post" action="{{ route('status-page.subscribe') }}" class="sp-subscribe">
                @csrf
                <label class="sp-sr" for="status-page-email">{{ __('status-page::status.subscribe.email') }}</label>
                <input id="status-page-email" type="email" name="email" required autocomplete="email" placeholder="{{ __('status-page::status.subscribe.email') }}" value="{{ old('email') }}">
                <span class="sp-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></span>
                <button type="submit">{{ __('status-page::status.subscribe.button') }}</button>
            </form>
            @error('email')<p class="sp-error">{{ $message }}</p>@enderror
        </section>
    @endif
@endsection
