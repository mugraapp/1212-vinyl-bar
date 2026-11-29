<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Until the bar opens, visitors see only the "coming soon" page.
 * The full public site stays in the code: set BAR_COMING_SOON=false to
 * switch it back on. Logged-in staff still see the full site, and the
 * login, admin and health routes always work.
 */
class ShowComingSoon
{
    public function handle(Request $request, Closure $next): Response
    {
        if (
            ! config('bar.coming_soon')
            || $request->user()
            || $request->is('login', 'logout', 'admin', 'admin/*', 'up')
        ) {
            return $next($request);
        }

        if ($request->isMethod('GET') && $request->path() === '/') {
            return Inertia::render('ComingSoon')->toResponse($request);
        }

        return redirect('/');
    }
}
