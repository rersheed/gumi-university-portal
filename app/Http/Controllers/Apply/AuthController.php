<?php

namespace App\Http\Controllers\Apply;

use App\Http\Controllers\Concerns\AuthenticatesPortal;
use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AdmissionSchool;
use App\Models\Applicant;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class AuthController extends Controller
{
    use AuthenticatesPortal;

    protected function guard(): string
    {
        return 'applicant';
    }

    protected function loginColumns(): array
    {
        return ['email', 'application_no', 'jamb_no'];
    }

    protected function homeRoute(): string
    {
        return 'apply.dashboard';
    }

    protected function loginPage(): string
    {
        return 'Apply/Login';
    }

    public function showRegister(Request $request): Response
    {
        $session = AcademicSession::current();
        $schools = AdmissionSchool::query()->applicationForms()->with([
            'windows', 'parent',
            'offerings' => fn ($query) => AdmissionSchool::constrainOpenOfferings($query, $session),
        ])->orderBy('sort')->get()
            ->filter(fn (AdmissionSchool $school) => $school->isOpenToApplicants($session)) // closed forms, or forms with no programme open, are not offered
            ->values();
        $selected = $schools->firstWhere('slug', $request->query('school')) ?? $schools->first();

        return Inertia::render('Apply/Register', [
            'sessionName' => $session?->name,
            'schools' => $schools->map(fn (AdmissionSchool $school) => $school->toPublic($session))->values(),
            'school' => $selected?->slug,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $session = $this->currentSession();
        $schools = AdmissionSchool::query()->applicationForms()->with(['windows', 'parent'])->orderBy('sort')->get();
        $school = $schools->firstWhere('slug', $request->input('school')) ?? $schools->first(fn ($s) => $s->isAccepting($session)) ?? $schools->first();
        abort_unless($school && $school->isAccepting($session), 403, 'Applications for this school are closed.');

        $data = $request->validate([
            'school' => ['nullable', 'string'],
            'entry_mode' => ['required', Rule::in($school->entry_modes)],
            'jamb_no' => ['nullable', Rule::requiredIf(fn () => in_array($request->input('entry_mode'), ['UTME', 'DE'], true)), 'string', 'max:20', 'unique:applicants,jamb_no'],
            'surname' => ['required', 'string', 'max:60'],
            'first_name' => ['required', 'string', 'max:60'],
            'other_names' => ['nullable', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:191', 'unique:applicants,email'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], [
            'jamb_no.required_unless' => 'Enter your JAMB registration number.',
            'jamb_no.unique' => 'An application already exists for this JAMB number. Sign in instead.',
            'email.unique' => 'An application already exists for this email. Sign in instead.',
            'phone.regex' => 'Enter a phone number with 10 to 14 digits, e.g. 08031234567.',
        ]);

        $applicant = DB::transaction(function () use ($data, $session, $school) {
            unset($data['school']);
            $applicant = Applicant::create([
                ...$data,
                'admission_school_id' => $school->id,
                'jamb_no' => filled($data['jamb_no'] ?? null) ? strtoupper(trim($data['jamb_no'])) : null,
                'email' => strtolower($data['email']),
                'session_id' => $session->id,
                'application_no' => 'TMP'.uniqid(),
            ]);
            // Application numbers look like APP/2526/00042.
            $applicant->update(['application_no' => sprintf('APP/%s/%05d', str_replace('/20', '', substr($session->name, 2)), $applicant->id)]);

            return $applicant;
        });

        Auth::guard('applicant')->login($applicant);
        $request->session()->regenerate();
        AuditLog::record('applicant.registered', $applicant);
        app(\App\Services\Notifier::class)->accountCreated($applicant->load('session'));

        return redirect()->route('apply.dashboard')->with('success', "Account created. Your application number is {$applicant->application_no}.");
    }
}
