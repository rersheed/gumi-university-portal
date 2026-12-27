<?php

use App\Http\Middleware\EnsureStaffRole;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SendAdmissionsToSubdomain::class,
            \App\Http\Middleware\UsePublicAddresses::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'role' => EnsureStaffRole::class,
            'perm' => \App\Http\Middleware\EnsureStaffPermission::class,
            'duty' => \App\Http\Middleware\EnsureUnitDuty::class,
        ]);

        // Each portal has its own login page, so guests are sent to the one they were trying to use.
        $middleware->redirectGuestsTo(function (Request $request) {
            return match (true) {
                $request->is('apply', 'apply/*') => \App\Support\AdmissionsHost::away($request) ?? route('apply.login'),
                $request->is('student', 'student/*') => route('student.login'),
                $request->is('staff', 'staff/*'), $request->is('exams', 'exams/*') => route('staff.login'),
                default => route('home'),
            };
        });

        $middleware->redirectUsersTo(function (Request $request) {
            return match (true) {
                $request->is('apply', 'apply/*') => route('apply.dashboard'),
                $request->is('student', 'student/*') => route('student.dashboard'),
                $request->is('exams', 'exams/*') => route('exams.dashboard'),
                default => route('staff.dashboard'),
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
