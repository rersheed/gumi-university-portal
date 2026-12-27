<?php

namespace App\Console\Commands;

use App\Models\Staff;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'portal:create-admin {--staff-no=} {--email=} {--surname=} {--first-name=}';

    protected $description = 'Create (or promote) a staff account to super administrator';

    public function handle(): int
    {
        $staffNo = $this->option('staff-no') ?: $this->ask('Staff number (SP/ for senior staff, JP/ for junior staff, then the row number)', 'SP/1001');
        $email = $this->option('email') ?: $this->ask('Email');
        $surname = $this->option('surname') ?: $this->ask('Surname');
        $first = $this->option('first-name') ?: $this->ask('First name');
        $password = $this->secret('Password (at least 10 characters, letters and numbers)');

        $staffNo = \App\Support\StaffNumber::normalise((string) $staffNo);
        $v = Validator::make(compact('staffNo', 'email', 'password', 'surname', 'first'), [
            'staffNo' => ['required', 'max:20', 'regex:'.\App\Support\StaffNumber::PATTERN],
            'email' => ['required', 'email'],
            'surname' => ['required'],
            'first' => ['required'],
            'password' => ['required', Password::min(10)->letters()->numbers()],
        ], [
            'staffNo.max' => 'The staff number can be at most 20 characters. (Tip: run this command on its own, not pasted together with other commands.)',
            'staffNo.regex' => 'Use SP/ for senior staff or JP/ for junior staff, followed by the row number, e.g. SP/1001.',
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $staff = Staff::firstOrNew(['staff_no' => $staffNo]);
        $staff->fill([
            'email' => strtolower($email), 'surname' => $surname, 'first_name' => $first,
            'cadre' => 'non_academic', 'status' => 'active', 'password' => $password,
            'roles' => array_values(array_unique([...($staff->roles ?? []), 'super_admin'])),
        ])->save();

        $this->info("Super administrator ready. Sign in at /staff with {$staffNo} or {$email}.");

        return self::SUCCESS;
    }
}
