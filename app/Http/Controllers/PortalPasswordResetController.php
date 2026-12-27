<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\Student;
use App\Support\StaffNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * "Forgotten your password?" for the student and staff portals. The person types their matric/staff number or
 * email; a one-time link goes to the email on their record. Records imported from an older system's main backup have no
 * usable password, so this is also how those students set their first one.
 */
class PortalPasswordResetController extends Controller
{
    private const PORTALS = [
        'student' => ['broker' => 'students', 'model' => Student::class, 'number' => 'matric_no', 'label' => 'Matric number or email', 'office' => 'Registry or the ICT unit'],
        'staff' => ['broker' => 'staff', 'model' => Staff::class, 'number' => 'staff_no', 'label' => 'Staff number or email', 'office' => 'Human Resources or the ICT unit'],
    ];

    public function request(Request $request): Response
    {
        $portal = $this->portal($request);

        return Inertia::render('Shared/ForgotPassword', [
            'portal' => $portal,
            'loginLabel' => self::PORTALS[$portal]['label'],
            'office' => self::PORTALS[$portal]['office'],
            'status' => session('status'),
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $portal = $this->portal($request);
        $config = self::PORTALS[$portal];
        $login = trim($request->validate(['login' => ['required', 'string', 'max:120']])['login']);
        if ($portal === 'staff' && ! str_contains($login, '@')) {
            $login = StaffNumber::normalise($login);
        }

        $person = $config['model']::query()
            ->where(fn ($q) => $q->where($config['number'], $login)->orWhere('email', $login))
            ->first();

        if ($person && ! $person->email) {
            return back()->withErrors(['login' => "There is no email address on this record, so we cannot send a link. Visit {$config['office']} with your ID card to set a password."]);
        }
        if ($person) {
            $result = Password::broker($config['broker'])->sendResetLink(['email' => $person->email]);
            if ($result === Password::RESET_THROTTLED) {
                return back()->withErrors(['login' => 'A link was sent a moment ago. Check your inbox (and spam folder), or try again in a minute.']);
            }
            AuditLog::record('auth.reset_link', $person);
        }

        // The same answer whether or not the record exists, apart from the masked address that proves it was found.
        return back()->with('status', $person
            ? 'We have emailed a link to '.$this->mask($person->email).'. It expires in '.config("auth.passwords.{$config['broker']}.expire").' minutes.'
            : 'If that matches a record with an email address, a link is on its way.');
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Shared/ResetPassword', [
            'portal' => $this->portal($request),
            'token' => $token,
            'email' => (string) $request->query('email'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $portal = $this->portal($request);
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $result = Password::broker(self::PORTALS[$portal]['broker'])->reset($data, function ($person, string $password) {
            $person->forceFill(['password' => $password])->save();
            AuditLog::record('auth.password_reset', $person);
        });

        if ($result !== Password::PASSWORD_RESET) {
            return back()->withErrors(['password' => 'This link has expired or was already used. Ask for a new one.']);
        }

        return redirect("/{$portal}/login")->with('success', 'Your password is set. Sign in with it now.');
    }

    private function portal(Request $request): string
    {
        $portal = $request->route('portal');
        abort_unless(isset(self::PORTALS[$portal]), 404);

        return $portal;
    }

    /** ya***@gmail.com */
    private function mask(string $email): string
    {
        [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($name, 0, 2).str_repeat('*', max(3, mb_strlen($name) - 2)).'@'.$domain;
    }
}
