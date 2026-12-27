<?php

namespace Database\Seeders;

use App\Models\AdmissionSchool;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Staff;
use App\Models\UnitAssignment;
use Illuminate\Database\Seeder;

/**
 * One demo account per role so every part of the system can be tried. Names are fictional.
 * All share the password in DEMO_PASSWORD. These are never created in production.
 */
class StaffSeeder extends Seeder
{
    public const DEMO_PASSWORD = 'Demo@2026';

    public function run(): void
    {
        $dept = Department::pluck('id', 'code');
        $fac = Faculty::pluck('id', 'code');

        $people = [
            // [staff no, title, surname, first name, email, roles, department, division, cadre, rank]
            ['SP/1001', 'Mr.', 'Aliyu', 'Ibrahim', 'admin@gumiuniversity.example', ['super_admin'], null, null, 'non_academic', 'Portal administrator'],
            ['SP/1005', 'Mal.', 'Bashir', 'Nuhu', 'ict@gumiuniversity.example', ['ict'], null, null, 'non_academic', 'Systems Analyst, ICT unit'],
            ['SP/1014', 'Mrs.', 'Bako', 'Hauwa', 'admissions@gumiuniversity.example', ['registry', 'admissions'], null, null, 'non_academic', 'Admissions and Records Officer'],
            // Screening officers with a single permission each (set below), no role.
            ['JP/2022', 'Mal.', 'Shehu', 'Umar', 'olevel@gumiuniversity.example', [], null, null, 'non_academic', "Admissions Officer (O'level verification)"],
            ['JP/2023', 'Mrs.', 'Peter', 'Ladi', 'degrees@gumiuniversity.example', [], null, null, 'non_academic', 'Admissions Officer (A-level verification)'],
            ['JP/2025', 'Mr.', 'Tanko', 'Musa', 'uploads@gumiuniversity.example', [], null, null, 'non_academic', 'Admissions Officer (other uploads and requirements)'],
            ['SP/1031', 'Mrs.', 'Danjuma', 'Grace', 'bursary@gumiuniversity.example', ['bursary'], null, null, 'non_academic', 'Principal Accountant'],
            ['SP/1008', 'Mr.', 'Yakubu', 'Daniel', 'hr@gumiuniversity.example', ['hr'], null, null, 'non_academic', 'Human Resources Officer'],
            ['SP/1040', 'Mrs.', 'Ishaku', 'Rebecca', 'support@gumiuniversity.example', ['student_affairs'], null, null, 'non_academic', 'Head, Learner Support and Counselling'],
            ['SP/1002', 'Prof.', 'Abdullahi', 'Musa', 'academics@gumiuniversity.example', ['dean', 'lecturer'], 'CSC', 'FSC', 'academic', 'Dean'],
            ['SP/1015', 'Dr.', 'Garba', 'Amina', 'exams@gumiuniversity.example', ['exams_officer', 'lecturer'], 'CSC', 'FSC', 'academic', 'Head of Examinations'],
            ['SP/1201', 'Dr.', 'Okoro', 'Chinedu', 'hod.csc@gumiuniversity.example', ['hod', 'lecturer'], 'CSC', null, 'academic', 'Head, Computer Science'],
            ['SP/1214', 'Dr.', 'Suleiman', 'Fatima', 'f.suleiman@gumiuniversity.example', ['lecturer'], 'CSC', null, 'academic', 'Senior Lecturer'],
            ['SP/1229', 'Mr.', 'Audu', 'Joseph', 'j.audu@gumiuniversity.example', ['lecturer'], 'CSC', null, 'academic', 'Lecturer I'],
            ['SP/1236', 'Mrs.', 'Lawal', 'Zainab', 'z.lawal@gumiuniversity.example', ['lecturer'], 'CSC', null, 'academic', 'Lecturer II'],
            ['SP/1242', 'Dr.', 'Bello', 'Sani', 's.bello@gumiuniversity.example', ['lecturer'], 'CSC', null, 'academic', 'Senior Lecturer'],
            // Admissions officers: their posts (below) give them the form and payments, not a university-wide role.
            ['SP/1100', 'Dr.', 'Musa', 'Larai', 'director@gumiuniversity.example', [], null, null, 'academic', 'Head, Undergraduate Admissions'],
            ['JP/2018', 'Mal.', 'Yusuf', 'Ibrahim', 'ictassistant@gumiuniversity.example', [], null, null, 'non_academic', 'ICT Assistant, Admissions'],
            ['SP/1024', 'Mrs.', 'Binta', 'Saleh', 'finance@gumiuniversity.example', [], null, null, 'non_academic', 'Finance Officer'],
            ['SP/1007', 'Mr.', 'Haruna', 'Sule', 'director.admissions@gumiuniversity.example', ['admissions'], null, null, 'non_academic', 'Director of Admission'],
        ];

        foreach ($people as [$no, $title, $surname, $first, $email, $roles, $deptCode, $facCode, $cadre, $rank]) {
            Staff::updateOrCreate(['staff_no' => $no], [
                'title' => $title, 'surname' => $surname, 'first_name' => $first, 'email' => $email,
                'phone' => '0803'.str_pad((string) (crc32($no) % 10000000), 7, '0', STR_PAD_LEFT),
                'password' => self::DEMO_PASSWORD, 'roles' => $roles,
                'department_id' => $deptCode ? $dept[$deptCode] : null,
                'faculty_id' => $facCode ? $fac[$facCode] : null,
                'cadre' => $cadre, 'rank' => $rank, 'status' => 'active',
                'first_appointed_on' => now()->subYears(3 + crc32($no) % 15)->startOfMonth(),
            ]);
        }

        // Individual permissions: each officer may verify one part of an application only.
        foreach ([
            'JP/2022' => ['screen.olevel'],
            'JP/2023' => ['screen.qualifications'],
            'JP/2025' => ['screen.other', 'admissions.release_photo'],
        ] as $no => $permissions) {
            Staff::where('staff_no', $no)->update(['permissions' => json_encode($permissions)]);
        }

        $this->posts();
    }

    /** Demo officers, so the admission form and payments can be tried without the super admin assigning anyone first. */
    private function posts(): void
    {
        $unit = AdmissionSchool::pluck('id', 'code');
        $staff = Staff::pluck('id', 'staff_no');
        $posts = [
            ['UGA', 'SP/1100', 'director'],
            ['UGA', 'JP/2018', 'ict'],
            ['UGA', 'SP/1024', 'bursary'],
            ['DAD', 'SP/1007', 'director'],
            ['DBR', 'SP/1031', 'director'],
            ['DAP', 'SP/1014', 'director'],
        ];
        foreach ($posts as [$code, $no, $duty]) {
            if (! isset($unit[$code], $staff[$no])) {
                continue;
            }
            UnitAssignment::firstOrCreate([
                'admission_school_id' => $unit[$code],
                'staff_id' => $staff[$no],
                'duty' => $duty,
            ]);
        }
    }
}
