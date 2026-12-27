<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: ->middleware('perm:students.view,students.edit'). Passes when the staff member holds any of them. */
class EnsureStaffPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $staff = $request->user('staff');

        abort_unless($staff && $staff->hasAnyPermission($permissions), 403, 'Your account does not have access to this page. Ask the super administrator to give you access.');

        return $next($request);
    }
}
