# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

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

[Unreleased]: https://github.com/Ruvelo/laravel-status-page/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/Ruvelo/laravel-status-page/releases/tag/v1.0.0
