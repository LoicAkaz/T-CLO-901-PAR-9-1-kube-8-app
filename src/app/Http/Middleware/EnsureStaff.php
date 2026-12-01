<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Lets only staff accounts through. Guests are sent to the login page,
 * signed-in customers get a 403.
 */
class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user) {
            return $request->expectsJson()
                ? abort(401)
                : redirect()->guest(route('login'));
        }

        abort_unless($user->isStaff(), 403, 'This area is reserved for staff.');

        return $next($request);
    }
}
