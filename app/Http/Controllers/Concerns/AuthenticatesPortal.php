<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Shared sign-in logic. Each portal controller sets the guard, the columns a person may sign in with,
 * the login page and where to go afterwards.
 */
trait AuthenticatesPortal
{
    abstract protected function guard(): string;

    /** Columns tried, in order, against what the person typed, e.g. ['matric_no', 'email']. */
    abstract protected function loginColumns(): array;

    abstract protected function homeRoute(): string;

    abstract protected function loginPage(): string;

    public function showLogin(Request $request): Response
    {
        return Inertia::render($this->loginPage(), [
            'status' => session('status'),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ]);

        $login = $this->normaliseLogin(trim($data['login']));
        $guard = Auth::guard($this->guard());

        foreach ($this->loginColumns() as $column) {
            if (! $this->upgradeImportedPassword($guard, $column, $login, $data['password'])) {
                continue;
            }
            if ($guard->attempt([$column => $login, 'password' => $data['password']], $data['remember'] ?? false)) {
                $request->session()->regenerate();
                $user = $guard->user();

                if (isset($user->status) && in_array($user->status, ['inactive', 'withdrawn', 'retired'], true)) {
                    $guard->logout();
                    throw ValidationException::withMessages(['login' => 'This account is not active. Please contact the Registry.']);
                }

                if ($user->isFillable('last_login_at')) {
                    $user->forceFill(['last_login_at' => now()])->saveQuietly();
                }
                AuditLog::record('auth.login', $user);

                $fallback = $request->query('to') === 'exams' ? route('exams.dashboard') : route($this->homeRoute());

                return redirect()->intended($fallback);
            }
        }

        throw ValidationException::withMessages([
            'login' => 'Those details do not match our records. Check them and try again.',
        ]);
    }

    /**
     * Accounts imported from an older system keep their old password as "md5:<hash>". The first correct sign-in
     * swaps it for a normal hash. Returns false when the stored MD5 does not match, so the bcrypt check
     * (which cannot read an MD5 value) is skipped for this column.
     */
    protected function upgradeImportedPassword($guard, string $column, string $login, string $password): bool
    {
        $user = $guard->getProvider()->retrieveByCredentials([$column => $login]);
        $stored = $user?->getAuthPassword();
        if (is_string($stored) && str_starts_with($stored, '!')) {
            return false; // imported without a password: set one with "Forgotten your password?"
        }
        if (! is_string($stored) || ! str_starts_with($stored, 'md5:')) {
            return true;
        }
        if (! hash_equals(strtolower(substr($stored, 4)), md5($password))) {
            return false;
        }
        // Write straight to the table: a "hashed" cast would otherwise hash the hash.
        DB::table($user->getTable())->where($user->getKeyName(), $user->getKey())->update(['password' => Hash::make($password)]);

        return true;
    }

    /** Portals can tidy what was typed (e.g. staff numbers) before it is matched. */
    protected function normaliseLogin(string $login): string
    {
        return $login;
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard($this->guard())->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route(str_replace('dashboard', 'login', $this->homeRoute()));
    }
}
