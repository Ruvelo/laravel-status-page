<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Ruvelo\StatusPage\StatusPage;

abstract class Controller
{
    /**
     * A datetime-local value, read in the status page's timezone.
     */
    protected function time(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return StatusPage::stored(Carbon::parse($value, StatusPage::timezone()));
    }

    protected function done(string $route, mixed $parameters, string $message): RedirectResponse
    {
        return redirect()->route($route, $parameters)->with('status-page.status', $message);
    }
}
