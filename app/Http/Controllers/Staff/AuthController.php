<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\AuthenticatesPortal;
use App\Http\Controllers\Controller;

class AuthController extends Controller
{
    use AuthenticatesPortal;

    protected function guard(): string
    {
        return 'staff';
    }

    protected function loginColumns(): array
    {
        return ['staff_no', 'email'];
    }

    /** "sp1011" or "SP 1011" signs in as SP/1011. Emails are left alone. */
    protected function normaliseLogin(string $login): string
    {
        return str_contains($login, '@') ? $login : \App\Support\StaffNumber::normalise($login);
    }

    protected function homeRoute(): string
    {
        return 'staff.dashboard';
    }

    protected function loginPage(): string
    {
        return 'Staff/Login';
    }
}
