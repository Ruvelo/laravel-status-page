<?php

declare(strict_types=1);

namespace Ruvelo\StatusPage\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\View\ViewException;
use Ruvelo\StatusPage\StatusPage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Inside your layout (status-page.layout), a page your layout fails to
 * render is shown again on its own: a status page must stay up when the
 * app is having trouble. The failure is reported like any other.
 */
class FallBackToOwnPage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && StatusPage::hostLayout() !== null
            && ($response->exception ?? null) instanceof ViewException) {
            config(['status-page.layout' => null]);
            $response = $next($request);
        }

        return $response;
    }
}
