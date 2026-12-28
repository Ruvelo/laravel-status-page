# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.2.0] - 2026-12-28

### Added

- The pages can sit inside your own layout, in your colours, with no views to publish: `STATUS_PAGE_LAYOUT` and `STATUS_PAGE_SECTION` (or the shared `RUVELO_LAYOUT` and `RUVELO_SECTION`) name your layout and its section, `STATUS_PAGE_HEAD_SECTION` puts the styles in your `<head>`, and the `--ruvelo-*` CSS variables carry your colours, font and radius. The badge takes the same colours. A layout that fails to render falls back to the package's own page, so the status page stays up. Without them nothing changes.

### Changed

- The `layout` setting is now an array (`view`, `section`, `head_section`). The 1.x `'layout' => 'layouts.app'` and `section` settings keep working; a config file you published before doesn't read the new `.env` lines until you add the array.
- The pages are wrapped in `.ruvelo-status-page` instead of `.sp`, and their rules carry no extra weight, so your own CSS wins inside your layout. The `sp-` classes are unchanged, and views you published keep working: the styles still apply to `.sp`.

## [1.1.0] - 2026-12-26

### Fixed

- Hidden components were named in public when an incident or maintenance window affected them: in `/status.json`, the Atom and RSS feeds, the "Affects" lines on the page and the archive, the incident page, webhooks and subscriber emails. They are now left out everywhere public, as the README always said.
- Each sign-up resent the confirmation email, limited only per IP. The same address now gets at most one every `subscriptions.resend_after` seconds (300; `0` restores the old behaviour).

### Changed

- The confirmation email is queued, like the update emails. With the `sync` queue it is still sent at once; with another queue it needs the worker the update emails already need.
- The inline `<style>` tags (page, layout, badge) carry the CSP nonce set with `Vite::useCspNonce()`. No change without one.

### Added

- `subscriptions.prune_unconfirmed_after_days` (off by default): `model:prune` deletes sign-ups never confirmed in that many days.
- CI runs the suite on MySQL 8.4, MariaDB 11 and PostgreSQL 17 as well as SQLite.

## [1.0.0] - 2026-12-04

First release.

### Added

- A public status page at `/status`: an overall banner, components in groups with their current status, open incidents with their timeline, maintenance in progress and coming up, and the last week's incidents. No JavaScript, light and dark, accessible.
- Component statuses (operational, under maintenance, degraded performance, partial outage, major outage). What a component shows is the worst of its own status, open incidents and maintenance in progress.
- 90 days of daily bars per component, with uptime, worked out from incidents and maintenance in the page's timezone.
- An archive of past incidents at `/status/history`, and a page per incident and per maintenance window.
- Manage screens behind the `status-page-manage` gate: components, incidents (open, post updates, change affected components, resolve, correct, delete) and maintenance (schedule, edit, complete early, cancel, delete).
- Maintenance moves from scheduled to in progress to completed by its times, with nothing to run.
- Atom and RSS feeds, and a read-only `/status.json` with `Access-Control-Allow-Origin`.
- `<x-status-page::badge />` for the app's footer, backed by a cached overall status that every change clears.
- Optional HTTP checks (`STATUS_PAGE_CHECKS`): `status-page:check`, scheduled by the package, opens an incident after N failures in a row and resolves it when the check passes again.
- Optional email updates (`STATUS_PAGE_SUBSCRIPTIONS`): double opt-in, signed confirm and unsubscribe links, queued emails in each subscriber's language.
- Optional webhooks (`STATUS_PAGE_WEBHOOKS`): a queued JSON POST for `incident.created`, `incident.updated`, `incident.resolved` and `maintenance.scheduled`.
- English, French, Spanish and German.
- PHP API (`Ruvelo\StatusPage\StatusPage`), events for every change, typed exceptions, and factories for host-app tests.
- Laravel Boost guidelines in `resources/boost/guidelines/core.blade.php`.
- The pages can render inside the app's own layout (`layout`, `section`).

[Unreleased]: https://github.com/Ruvelo/laravel-status-page/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/Ruvelo/laravel-status-page/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Ruvelo/laravel-status-page/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Ruvelo/laravel-status-page/releases/tag/v1.0.0
