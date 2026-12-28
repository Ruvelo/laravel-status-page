@once
<style @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
    @include('status-page::partials.tokens', ['scope' => '.status-badge'])
    .status-badge { display: inline-flex; align-items: center; gap: .45rem; font: 500 .8125rem/1.4 var(--ruvelo-font, var(--status-sans)); color: var(--ruvelo-muted, var(--status-text-2)) !important; text-decoration: none !important; background: none; }
    a.status-badge:hover { color: var(--ruvelo-ink, var(--status-ink)) !important; }
    .status-badge-dot { position: relative; width: .55rem; height: .55rem; border-radius: 50%; background: var(--status-badge-tone); flex: none; }
    .status-badge--success { --status-badge-tone: var(--status-success); }
    .status-badge--info { --status-badge-tone: var(--ruvelo-accent, var(--status-accent)); }
    .status-badge--warning { --status-badge-tone: var(--status-warning); }
    .status-badge--orange { --status-badge-tone: var(--status-orange); }
    .status-badge--danger { --status-badge-tone: var(--status-danger); }
    .status-badge:not(.status-badge--success) .status-badge-dot::after { content: ""; position: absolute; inset: -3px; border-radius: 50%; border: 2px solid var(--status-badge-tone); opacity: .35; }
</style>
@endonce
@if ($href)
<a {{ $attributes->class(['status-badge', 'status-badge--'.$status->tone()]) }} href="{{ $href }}" title="{{ __('status-page::status.badge.label') }}" data-status="{{ $status->value }}"><span class="status-badge-dot" aria-hidden="true"></span>{{ $text }}</a>
@else
<span {{ $attributes->class(['status-badge', 'status-badge--'.$status->tone()]) }} data-status="{{ $status->value }}"><span class="status-badge-dot" aria-hidden="true"></span>{{ $text }}</span>
@endif
