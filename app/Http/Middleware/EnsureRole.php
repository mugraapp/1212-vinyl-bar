<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only lets the listed roles through, e.g. "role:admin,manager".
 * Staff who open a page they cannot see land on their own shifts.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($user?->isStaff() && $request->isMethod('GET') && ! $request->expectsJson()) {
                return redirect()->route('admin.my-shifts');
            }
            abort(403);
        }

        return $next($request);
    }
}
