# Contributing to Laravel Status Page

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **Bugs:** [open an issue](https://github.com/Ruvelo/laravel-status-page/issues/new/choose) with the steps to reproduce, or go straight to a pull request with a failing test.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+ and Composer. No database server: tests run on in-memory SQLite.

```bash
git clone https://github.com/<you>/laravel-status-page && cd laravel-status-page
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit, through Orchestra Testbench |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8 with Larastan) |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change. Feature tests live in `tests/Feature`, unit tests in `tests/Unit`.
3. Keep the public API stable: `Ruvelo\StatusPage\StatusPage`, the enums, models, events, exceptions, config keys, routes, translation keys and the JSON and webhook shapes. If you must change one, say so in the PR.
4. Run `composer format` and `composer check`.
5. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
6. Open the pull request. Screenshots help for anything visual.

## Where things live

```
src/StatusPage.php               The public PHP API, and the one write path for every change
src/Enums/                       ComponentStatus, IncidentState, MaintenanceState
src/Models/                      Component, Incident, IncidentUpdate, Maintenance, Subscriber
src/Support/History.php          The daily bars and uptime
src/Support/Presenter.php        The JSON shapes of /status.json and the webhooks
src/Checks/Checker.php           The optional HTTP checks (status-page:check)
src/Listeners/                   Emails and webhooks for incidents and maintenance
src/Http/Controllers/            The public pages and feeds, and Manage/ for the manage screens
resources/views/                 Blade views; partials/styles.blade.php carries the scoped styles
lang/                            en, fr, es and de: add a language by copying lang/en
```

## Style

- `declare(strict_types=1)` everywhere, typed properties and return types.
- No `@phpstan-ignore` or baseline entries: fix the cause.
- Comments explain *why*, not *what*.
- UI follows the [Ruvelo house style](https://github.com/Ruvelo/.github/blob/main/BRAND.md): CSS variables, no build step, works without JavaScript, light and dark. The pages and the badge render inside other people's apps: keep class names prefixed with `sp-` or `status-badge` and styles scoped. Every string goes through the translations, in all four languages.

By contributing you agree that your work is released under the [MIT license](LICENSE) and that you'll follow the [code of conduct](https://github.com/Ruvelo/.github/blob/main/CODE_OF_CONDUCT.md).
