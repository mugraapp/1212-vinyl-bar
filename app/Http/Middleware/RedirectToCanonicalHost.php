<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends visitors on secondary domains (for example 1212.mk) to the main
 * domain from APP_URL with a permanent redirect, keeping the path.
 */
class RedirectToCanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $canonical = parse_url((string) config('app.url'), PHP_URL_HOST);

        if (
            app()->isProduction()
            && $canonical
            && ! in_array($canonical, ['localhost', '127.0.0.1'], true)
            && strcasecmp($request->getHost(), $canonical) !== 0
            && ! $request->is('up')
        ) {
            return redirect()->away(rtrim((string) config('app.url'), '/').$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
