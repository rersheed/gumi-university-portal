<?php

/*
| Three separate login identities share one database:
|   applicant  -> Admissions portal (/apply)
|   student    -> Student portal (/student)
|   staff      -> Staff portal (/staff) and Exams portal (/exams); roles decide what each staff member sees
*/

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'staff'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'staff'),
    ],

    'guards' => [
        'staff' => ['driver' => 'session', 'provider' => 'staff'],
        'student' => ['driver' => 'session', 'provider' => 'students'],
        'applicant' => ['driver' => 'session', 'provider' => 'applicants'],
    ],

    'providers' => [
        'staff' => ['driver' => 'eloquent', 'model' => App\Models\Staff::class],
        'students' => ['driver' => 'eloquent', 'model' => App\Models\Student::class],
        'applicants' => ['driver' => 'eloquent', 'model' => App\Models\Applicant::class],
    ],

    'passwords' => [
        'staff' => [
            'provider' => 'staff',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
        'students' => [
            'provider' => 'students',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
        'applicants' => [
            'provider' => 'applicants',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
