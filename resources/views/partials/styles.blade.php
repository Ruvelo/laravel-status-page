@once
<style @if (\Illuminate\Support\Facades\Vite::cspNonce()) nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}" @endif>
    /* Ruvelo house style, scoped to .sp so it can't leak into a host layout.
       Override any --status-* variable on .sp to re-theme. */
    @include('status-page::partials.tokens', ['scope' => '.sp'])
    .sp { background: var(--status-bg); color: var(--status-ink); font: 15px/1.6 var(--status-sans); -webkit-font-smoothing: antialiased; }
    .sp *, .sp *::before, .sp *::after { box-sizing: border-box; }
    .sp a { color: var(--status-accent); text-decoration: none; }
    .sp a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .sp :focus-visible { outline: 2px solid var(--status-accent); outline-offset: 2px; border-radius: 4px; }
    .sp-sr { position: absolute !important; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
    .sp-skip:not(:focus) { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); }
    .sp h1, .sp h2, .sp h3 { line-height: 1.25; font-weight: 600; letter-spacing: -.02em; color: var(--status-ink); }
    .sp h2 { font-size: 1.15rem; margin: 2.5rem 0 1rem; }

    /* Header and footer */
    .sp-top { border-bottom: 1px solid var(--status-line); }
    .sp-bar { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1.5rem; max-width: 56rem; margin: 0 auto; padding: .9rem 16px; }
    .sp-brand { display: inline-flex; align-items: center; gap: .6rem; font-weight: 600; color: var(--status-ink) !important; letter-spacing: -.01em; }
    .sp-brand:hover { text-decoration: none !important; }
    .sp-mark { display: grid; place-items: center; width: 1.75rem; height: 1.75rem; border-radius: 7px; background: linear-gradient(135deg, var(--status-accent), var(--status-accent-2)); color: #fff; font-size: .85rem; font-weight: 700; }
    .sp-bar nav { display: flex; flex-wrap: wrap; align-items: center; gap: .25rem 1.1rem; margin-left: auto; font-size: .875rem; }
    .sp .sp-bar nav a:not(.sp-btn) { color: var(--status-text-2); }
    .sp-page { max-width: 56rem; margin: 0 auto; padding: 2rem 16px 4rem; }
    .sp-page--wide { max-width: 72rem; }
    .sp-foot { max-width: 56rem; margin: 0 auto; padding: 0 16px 2rem; color: var(--status-text-3); font-size: .8rem; }
    .sp-foot-in { border-top: 1px solid var(--status-line); padding-top: 1.25rem; display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; justify-content: space-between; }
    .sp .sp-foot a { color: inherit; text-decoration: underline; text-underline-offset: 2px; }
    .sp-muted { color: var(--status-text-3); font-size: .85rem; }
    .sp-lede { color: var(--status-text-2); margin: .4rem 0 0; }

    /* Tones */
    .sp-tone-success { --sp-tone: var(--status-success); --sp-tone-soft: var(--status-success-soft); }
    .sp-tone-info { --sp-tone: var(--status-accent); --sp-tone-soft: var(--status-accent-soft); }
    .sp-tone-warning { --sp-tone: var(--status-warning); --sp-tone-soft: var(--status-warning-soft); }
    .sp-tone-orange { --sp-tone: var(--status-orange); --sp-tone-soft: var(--status-orange-soft); }
    .sp-tone-danger { --sp-tone: var(--status-danger); --sp-tone-soft: var(--status-danger-soft); }

    /* The banner */
    .sp-banner { display: flex; align-items: center; gap: .9rem; padding: 1.1rem 1.25rem; border-radius: var(--status-radius-lg); background: var(--sp-tone-soft); border: 1px solid color-mix(in srgb, var(--sp-tone) 30%, transparent); }
    .sp-banner h1 { margin: 0; font-size: clamp(1.15rem, 2.6vw, 1.45rem); color: var(--sp-tone); }
    .sp-banner p { margin: .1rem 0 0; color: var(--status-text-2); font-size: .85rem; }
    .sp-icon { display: grid; place-items: center; flex: none; width: 2.25rem; height: 2.25rem; border-radius: 50%; background: var(--sp-tone); color: var(--status-bg); }
    .sp-icon svg { width: 1.15rem; height: 1.15rem; }

    /* Chips and dots */
    .sp-chip { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; padding: .1rem .6rem; font-size: .78rem; font-weight: 500; line-height: 1.6; white-space: nowrap; background: var(--sp-tone-soft, var(--status-muted)); color: var(--sp-tone, var(--status-text-2)); }
    .sp-chip--quiet { background: var(--status-muted); color: var(--status-text-2); }
    .sp-dot { width: .55rem; height: .55rem; border-radius: 50%; background: var(--sp-tone, var(--status-text-3)); flex: none; }

    /* Cards: incidents and maintenance */
    .sp-card { border: 1px solid var(--status-line); border-left: 4px solid var(--sp-tone, var(--status-line)); border-radius: var(--status-radius-lg); padding: 1rem 1.2rem; margin: 0 0 .9rem; background: var(--status-bg); }
    .sp-card h3 { margin: 0 0 .35rem; font-size: 1.02rem; }
    .sp .sp-card h3 a { color: var(--status-ink); }
    .sp-card-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .35rem .75rem; color: var(--status-text-3); font-size: .82rem; margin-bottom: .6rem; }
    .sp-card p { margin: .35rem 0 0; }
    .sp-timeline { list-style: none; margin: .5rem 0 0; padding: 0; }
    .sp-timeline li { position: relative; padding: 0 0 .9rem 1.1rem; border-left: 2px solid var(--status-line); margin-left: .3rem; }
    .sp-timeline li:last-child { padding-bottom: 0; border-left-color: transparent; }
    .sp-timeline li::before { content: ""; position: absolute; left: -.38rem; top: .45rem; width: .65rem; height: .65rem; border-radius: 50%; background: var(--status-bg); border: 2px solid var(--status-accent); }
    .sp-timeline strong { font-weight: 600; }
    .sp-timeline time { color: var(--status-text-3); font-size: .8rem; margin-left: .35rem; }
    .sp-body { margin: .15rem 0 0; white-space: pre-line; overflow-wrap: anywhere; color: var(--status-text-2); }

    /* Components and history */
    .sp-group { border: 1px solid var(--status-line); border-radius: var(--status-radius-lg); margin: 0 0 1rem; overflow: hidden; }
    .sp-group-name { margin: 0; padding: .7rem 1.1rem; font-size: .85rem; font-weight: 600; background: var(--status-subtle); border-bottom: 1px solid var(--status-line); color: var(--status-text-2); }
    .sp-component { padding: .9rem 1.1rem; border-bottom: 1px solid var(--status-line); }
    .sp-component:last-child { border-bottom: 0; }
    .sp-component-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .25rem 1rem; }
    .sp-component-name { font-weight: 500; }
    .sp-component-name small { display: block; color: var(--status-text-3); font-weight: 400; font-size: .8rem; }
    .sp-status { display: inline-flex; align-items: center; gap: .45rem; font-size: .85rem; color: var(--sp-tone); font-weight: 500; }
    .sp-bars { display: flex; gap: 2px; height: 2rem; margin-top: .7rem; align-items: stretch; }
    .sp-bar-day { flex: 1 1 0; min-width: 0; border-radius: 2px; background: var(--sp-tone); opacity: .9; }
    .sp-bar-day.sp-tone-success { opacity: .55; }
    .sp-bar-day:hover { opacity: 1; }
    .sp-bars-foot { display: flex; justify-content: space-between; gap: 1rem; margin-top: .35rem; color: var(--status-text-3); font-size: .75rem; }
    @media (max-width: 40rem) { .sp-bars { gap: 1px; } }

    /* Past incidents */
    .sp-days { list-style: none; margin: 0; padding: 0; }
    .sp-days > li { padding: .9rem 0; border-bottom: 1px solid var(--status-line); }
    .sp-days h3 { margin: 0 0 .35rem; font-size: .95rem; }
    .sp-days ul { list-style: none; margin: 0; padding: 0; }
    .sp-days ul li { margin: .35rem 0; }
    .sp .sp-days ul a { font-weight: 500; }

    /* Buttons and forms */
    .sp .sp-btn, .sp button { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; font: 500 .875rem/1 var(--status-sans); padding: .62rem .95rem; border-radius: var(--status-radius); border: 1px solid var(--status-accent); background: var(--status-accent); color: var(--status-on-accent); cursor: pointer; box-shadow: 0 6px 16px -8px color-mix(in srgb, var(--status-accent) 70%, transparent); text-decoration: none; }
    .sp .sp-btn:hover, .sp button:hover { background: var(--status-accent-ink); border-color: var(--status-accent-ink); text-decoration: none; }
    .sp .sp-btn--quiet, .sp button.sp-btn--quiet { background: transparent; color: var(--status-ink); border-color: var(--status-line); box-shadow: none; }
    .sp .sp-btn--quiet:hover, .sp button.sp-btn--quiet:hover { background: var(--status-accent-soft); border-color: var(--status-accent); color: var(--status-accent-ink); }
    .sp button.sp-btn--danger { background: transparent; color: var(--status-danger); border-color: var(--status-line); box-shadow: none; }
    .sp button.sp-btn--danger:hover { background: var(--status-danger-soft); border-color: var(--status-danger); }
    .sp .sp-btn--small, .sp button.sp-btn--small { padding: .38rem .65rem; font-size: .8rem; }
    .sp form { margin: 0; }
    .sp label { display: block; font-weight: 500; font-size: .875rem; margin: 0 0 .3rem; }
    .sp .sp-field { margin: 0 0 1rem; }
    .sp .sp-hint { display: block; color: var(--status-text-3); font-size: .8rem; font-weight: 400; margin-top: .25rem; }
    .sp input[type=text], .sp input[type=email], .sp input[type=url], .sp input[type=number], .sp input[type=datetime-local], .sp select, .sp textarea { font: inherit; font-size: .925rem; color: inherit; background: var(--status-bg); border: 1px solid var(--status-line); border-radius: var(--status-radius); padding: .55rem .75rem; width: 100%; }
    .sp input:focus, .sp textarea:focus, .sp select:focus { outline: none; border-color: var(--status-accent); box-shadow: 0 0 0 3px var(--status-accent-soft); }
    .sp textarea { min-height: 7rem; resize: vertical; line-height: 1.6; }
    .sp input[type=checkbox] { accent-color: var(--status-accent); width: 1rem; height: 1rem; margin: 0; }
    .sp .sp-check { display: flex; align-items: center; gap: .5rem; font-weight: 400; }
    .sp-error { color: var(--status-danger); font-size: .82rem; margin: .3rem 0 0; }
    .sp-row { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
    .sp-fields { display: grid; gap: 0 1rem; grid-template-columns: repeat(auto-fit, minmax(13rem, 1fr)); }
    .sp-panel { border: 1px solid var(--status-line); border-radius: var(--status-radius-lg); padding: 1.1rem 1.2rem; margin: 0 0 1.25rem; }
    .sp-panel--soft { background: var(--status-accent-soft); border-color: transparent; }
    .sp-panel h2, .sp-panel h3 { margin-top: 0; }
    .sp-subscribe { display: flex; flex-wrap: wrap; gap: .5rem; }
    .sp-subscribe input[type=email] { flex: 1 1 14rem; width: auto; }
    .sp-flash { display: flex; align-items: center; gap: .6rem; background: var(--status-subtle); border: 1px solid var(--status-line); padding: .6rem .9rem; border-radius: var(--status-radius); margin: 0 0 1.5rem; font-size: .9rem; }
    .sp-flash::before { content: ""; width: .5rem; height: .5rem; border-radius: 50%; background: var(--status-accent); flex: none; }
    .sp-empty { padding: 2rem 1rem; text-align: center; color: var(--status-text-3); border: 1px dashed var(--status-line); border-radius: var(--status-radius-lg); margin: 0 0 1rem; }
    .sp-hp { position: absolute; left: -9999px; }

    /* Manage */
    .sp-admin-tabs { display: flex; flex-wrap: wrap; gap: .25rem; margin: 0 0 1.75rem; border-bottom: 1px solid var(--status-line); }
    .sp .sp-admin-tabs a { padding: .6rem .9rem; margin-bottom: -1px; border-bottom: 2px solid transparent; color: var(--status-text-2); font-size: .9rem; font-weight: 500; }
    .sp .sp-admin-tabs a:hover { color: var(--status-ink); text-decoration: none; }
    .sp .sp-admin-tabs a[aria-current] { color: var(--status-accent-ink); border-bottom-color: var(--status-accent); }
    .sp-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin: 0 0 1rem; }
    .sp-head h1, .sp-head h2 { margin: 0; }
    .sp-table-wrap { overflow-x: auto; border: 1px solid var(--status-line); border-radius: var(--status-radius-lg); margin: 0 0 1.5rem; }
    .sp-table { width: 100%; border-collapse: collapse; font-size: .9rem; }
    .sp-table th { text-align: left; font-weight: 500; color: var(--status-text-2); background: var(--status-subtle); font-size: .8rem; white-space: nowrap; }
    .sp-table th, .sp-table td { padding: .7rem .9rem; border-bottom: 1px solid var(--status-line); vertical-align: middle; }
    .sp-table tr:last-child td { border-bottom: 0; }
    .sp-table small { display: block; color: var(--status-text-3); font-size: .78rem; }
    .sp-table td.sp-actions { text-align: right; white-space: nowrap; }
    .sp-table form { display: inline; }
    .sp-affected { display: grid; gap: .5rem; }
    .sp-affected-row { display: grid; grid-template-columns: minmax(0, 1fr) minmax(10rem, 14rem); gap: .75rem; align-items: center; }
    .sp-affected-row span { font-size: .9rem; }
    @media (max-width: 40rem) { .sp-affected-row { grid-template-columns: 1fr; gap: .25rem; } }
</style>
@endonce
