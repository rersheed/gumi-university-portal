<?php

namespace App\Http\Middleware;

use App\Models\AcademicSession;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /** Works out which portal a request belongs to from its URL prefix. */
    public static function portalFor(Request $request): string
    {
        return match (true) {
            $request->is('apply', 'apply/*') => 'apply',
            $request->is('student', 'student/*') => 'student',
            $request->is('staff', 'staff/*') => 'staff',
            $request->is('exams', 'exams/*') => 'exams',
            default => 'home',
        };
    }

    public function share(Request $request): array
    {
        $portal = static::portalFor($request);

        $guard = match ($portal) {
            'apply' => 'applicant',
            'student' => 'student',
            'staff', 'exams' => 'staff',
            default => null,
        };

        $user = $guard ? $request->user($guard) : null;

        return [
            ...parent::share($request),
            'portal' => $portal,
            'university' => [
                'name' => config('university.name'),
                'institute' => config('university.institute'),
                'short' => config('university.short_name'),
                'demo' => config('university.demo'),
                'motto' => config('university.motto'),
                'address' => config('university.address'),
                'email' => config('university.email'),
                'matric_example' => config('university.matric_prefix').'/'.substr((string) now()->year, 2).'/CSC/1001',
            ],
            'auth' => [
                'user' => $user ? array_merge($user->only(['id', 'surname', 'first_name', 'full_name', 'initials', 'email']), [
                    'roles' => $guard === 'staff' ? ($user->roles ?? []) : [],
                    'permissions' => $guard === 'staff' ? $user->effectivePermissions() : [],
                    'sections' => $guard === 'applicant' ? \App\Models\ApplicationSection::modesFor($user->entry_mode) : [],
                    'duties' => $guard === 'staff' ? [
                        'forms' => $user->canManageForms(),
                        'payments' => $user->canManagePayments(),
                    ] : [],
                    'identifier' => $user->matric_no ?? $user->staff_no ?? $user->application_no ?? null,
                    'has_photo' => (bool) $user->photo_path,
                ]) : null,
            ],
            'currentSession' => fn () => rescue(
                fn () => AcademicSession::current()?->only(['id', 'name', 'current_semester', 'registration_open', 'admission_open']),
                null,
                false
            ),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'import' => fn () => $request->session()->get('import'),
            ],
            'gateway' => config('university.payment_gateway'),
            'levels' => config('university.levels'),
        ];
    }
}
