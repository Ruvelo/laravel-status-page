<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Name
    |--------------------------------------------------------------------------
    |
    | Shown in the header, page titles, feeds and emails. Usually your
    | product's name.
    |
    */

    'name' => env('STATUS_PAGE_NAME', env('APP_NAME', 'Status')),

    /*
    |--------------------------------------------------------------------------
    | Routing
    |--------------------------------------------------------------------------
    |
    | The page lives at `path` (e.g. /status), its JSON at /{path}.json and
    | its feeds at /{path}/feed.atom and /{path}/feed.rss. Everyone can read
    | them. The manage screens are under /{path}/manage and need the
    | `status-page-manage` gate, which lets nobody in until you define it;
    | `manage_middleware` is added on top. Set `routes` to false to register
    | your own (copy routes/web.php).
    |
    */

    'routes' => true,

    'path' => env('STATUS_PAGE_PATH', 'status'),

    'domain' => env('STATUS_PAGE_DOMAIN'),

    'middleware' => ['web'],

    'manage_middleware' => [],

    /*
    |--------------------------------------------------------------------------
    | Your layout
    |--------------------------------------------------------------------------
    |
    | By default the pages stand on their own. Name one of your layouts
    | (e.g. `layouts.app`) and they sit inside that layout's `section`, under
    | your header and above your footer. Their styles and <head> tags go in
    | `head_section` if you name one, else at the top of the page and in a
    | `status-page-head` stack. They take your colours from the --ruvelo-*
    | CSS variables (see the README). The RUVELO_* settings are shared by
    | every Ruvelo package with pages. If your layout fails to render, the
    | pages show on their own instead, so the status page stays up. `app`
    | adds a link back to your product in the header.
    |
    */

    'layout' => [
        'view' => env('STATUS_PAGE_LAYOUT', env('RUVELO_LAYOUT')),
        'section' => env('STATUS_PAGE_SECTION', env('RUVELO_SECTION', 'content')),
        'head_section' => env('STATUS_PAGE_HEAD_SECTION', env('RUVELO_HEAD_SECTION')),
    ],

    'app' => [
        'label' => null,
        'url' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | Page
    |--------------------------------------------------------------------------
    |
    | `history_days` is how many days of daily bars each component shows.
    | `recent_days` is how far back the "Past incidents" list on the main
    | page goes; older ones are in the archive, `per_page` at a time.
    | `feed` sets how many items the Atom and RSS feeds hold. Dates are
    | shown in `timezone`.
    |
    */

    'history_days' => 90,

    'recent_days' => 7,

    'per_page' => 20,

    'feed' => 20,

    'timezone' => null,

    /*
    |--------------------------------------------------------------------------
    | JSON
    |--------------------------------------------------------------------------
    |
    | /{path}.json is read-only and public, with an
    | Access-Control-Allow-Origin header so other sites can embed it.
    |
    */

    'json' => [
        'enabled' => (bool) env('STATUS_PAGE_JSON', true),
        'cors' => '*',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | The overall status (for the badge and the JSON) is cached for this
    | many seconds. Every change made through the package clears it at once,
    | so this only matters for maintenance windows starting and ending on
    | their own. 0 turns caching off.
    |
    */

    'cache_seconds' => 60,

    /*
    |--------------------------------------------------------------------------
    | HTTP checks (optional)
    |--------------------------------------------------------------------------
    |
    | Off by default. When on, each component with a check URL is requested
    | by `status-page:check`, which the package schedules every `every`
    | minutes (null: schedule it yourself). After `failures` failures in a
    | row it opens an incident for that component; with `auto_resolve` the
    | next success resolves it again. Needs Laravel's scheduler running.
    |
    */

    'checks' => [
        'enabled' => (bool) env('STATUS_PAGE_CHECKS', false),
        'every' => 1,
        'failures' => 3,
        'auto_resolve' => true,
        'status' => 'major_outage',
        'user_agent' => 'StatusPageCheck/1.0',
    ],

    /*
    |--------------------------------------------------------------------------
    | Subscriptions and webhooks (optional)
    |--------------------------------------------------------------------------
    |
    | Off by default. With `subscriptions`, the page gets a "Get updates by
    | email" form: people confirm their address through a link, and then
    | hear about new incidents, their updates and planned maintenance. Every
    | email has an unsubscribe link. Needs a working mailer.
    |
    | `resend_after` is how many seconds pass before signing up again with
    | the same address sends another confirmation email (0: every time).
    | Set `prune_unconfirmed_after_days` and schedule `model:prune` (see the
    | README) to delete sign-ups that were never confirmed.
    |
    | `webhooks` are URLs of your own (Slack, Discord, your chat ops) that
    | get a JSON POST for the same events.
    |
    */

    'subscriptions' => [
        'enabled' => (bool) env('STATUS_PAGE_SUBSCRIPTIONS', false),
        'rate_limit' => 5,
        'resend_after' => 300,
        'prune_unconfirmed_after_days' => null,
    ],

    'webhooks' => array_values(array_filter(explode(',', (string) env('STATUS_PAGE_WEBHOOKS', '')))),

    /*
    |--------------------------------------------------------------------------
    | Database
    |--------------------------------------------------------------------------
    |
    | The package's tables are named with this prefix. Set `run_migrations`
    | to false if you publish the migrations and run them yourself.
    |
    */

    'table_prefix' => 'status_',

    'run_migrations' => true,

];
