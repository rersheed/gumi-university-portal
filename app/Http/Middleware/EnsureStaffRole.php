<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('role:hod,dean'). Admins pass every check. */
class EnsureStaffRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $staff = $request->user('staff');

        abort_unless($staff && $staff->hasAnyRole($roles), 403, 'Your account does not have access to this page.');

        return $next($request);
    }
}
