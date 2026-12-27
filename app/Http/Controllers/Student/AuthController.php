<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Concerns\AuthenticatesPortal;
use App\Http\Controllers\Controller;

class AuthController extends Controller
{
    use AuthenticatesPortal;

    protected function guard(): string
    {
        return 'student';
    }

    protected function loginColumns(): array
    {
        return ['matric_no', 'email'];
    }

    protected function homeRoute(): string
    {
        return 'student.dashboard';
    }

    protected function loginPage(): string
    {
        return 'Student/Login';
    }
}
