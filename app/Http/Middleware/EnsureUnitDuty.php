<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: duty:forms or duty:payments. University bursary and administrators are included. */
class EnsureUnitDuty
{
    public function handle(Request $request, Closure $next, string $duty): Response
    {
        $staff = $request->user('staff');
        $allowed = match ($duty) {
            'forms' => $staff?->canManageForms(),
            'payments' => $staff?->canManagePayments(),
            default => false,
        };

        abort_unless($allowed, 403, 'Your account does not have access to this page.');

        return $next($request);
    }
}
