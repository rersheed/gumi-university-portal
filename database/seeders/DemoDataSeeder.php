<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Announcement;
use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\ApplicantOlevel;
use App\Models\Course;
use App\Models\CourseAllocation;
use App\Models\CourseRegistration;
use App\Models\LeaveRequest;
use App\Models\Programme;
use App\Models\ProgrammeCourse;
use App\Models\Staff;
use App\Models\State;
use App\Models\Student;
use App\Models\StudentProfile;
use App\Services\AdmissionService;
use App\Services\FeeResolver;
use App\Services\InvoiceService;
use App\Services\ScoreSheetService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Sample people and activity so every screen has something on it:
 *  - the first sample cohort (2025/2026 entry) with a full year of published results (including a carry-over),
 *    now in year two (200 level) with first-semester score sheets at every approval stage;
 *  - a new 2026/2027 cohort, most paid and registered, a few not yet paid (so still without a matric number);
 *  - applicants at every screening stage, including one admitted and waiting to pay acceptance.
 *
 * Every account uses StaffSeeder::DEMO_PASSWORD. Names are fictional.
 */
class DemoDataSeeder extends Seeder
{
    private const FIRST = ['Abubakar', 'Aisha', 'Chiamaka', 'Daniel', 'Emmanuel', 'Fatima', 'Grace', 'Hadiza', 'Ibrahim', 'Joy', 'Kabir', 'Khadija', 'Musa', 'Maryam', 'Nafisa', 'Obinna', 'Peter', 'Rukayya', 'Samuel', 'Sadiq', 'Tolulope', 'Umar', 'Victoria', 'Yusuf', 'Zainab', 'Bilkisu', 'Godwin', 'Habiba', 'Ishaya', 'Jamila'];

    private const FEMALE = ['Aisha', 'Chiamaka', 'Fatima', 'Grace', 'Hadiza', 'Joy', 'Khadija', 'Maryam', 'Nafisa', 'Rukayya', 'Tolulope', 'Victoria', 'Zainab', 'Bilkisu', 'Habiba', 'Jamila'];

    private const SURNAMES = ['Abdullahi', 'Adebayo', 'Aliyu', 'Bawa', 'Danladi', 'Eze', 'Garba', 'Gyang', 'Haruna', 'Idris', 'Jatau', 'Kure', 'Lawal', 'Mohammed', 'Nuhu', 'Okafor', 'Sani', 'Tukur', 'Usman', 'Yakubu', 'Zakari', 'Ayuba', 'Bulus', 'Dogo', 'Ishaku', 'Maikudi'];

    /** Two electives per semester, by track: [100 S1, 100 S2, 200 S1]. */
    private const ELECTIVES = [
        'Science' => [['CHM101', 'BIO101'], ['CHM102', 'BIO102'], ['CSC207', 'INS203']],
        'Social' => [['ECO101', 'SOC101'], ['ECO102', 'SOC102'], ['CYB201', 'CSC209']],
    ];

    private AcademicSession $prev;

    private AcademicSession $cur;

    private string $password;

    private int $provisional = 0;

    public function __construct(
        private InvoiceService $invoices,
        private FeeResolver $fees,
        private ScoreSheetService $sheets,
        private AdmissionService $admissions,
    ) {
    }

    public function run(): void
    {
        mt_srand(2026);
        // Demo payments and decisions would otherwise email every sample applicant and student.
        \Illuminate\Support\Facades\Notification::fake();
        $this->password = StaffSeeder::DEMO_PASSWORD;
        $this->prev = AcademicSession::where('name', '2025/2026')->firstOrFail();
        $this->cur = AcademicSession::where('name', '2026/2027')->firstOrFail();

        if (Student::query()->exists()) {
            $this->command?->warn('Demo data already present; skipping DemoDataSeeder.');

            return;
        }

        $staff = Staff::pluck('id', 'staff_no')->map(fn ($id) => Staff::find($id));
        $csc = Programme::where('code', 'CSC')->firstOrFail();

        $this->allocate($staff);

        // ---- Pilot cohort: 2025/2026 results published, now in year two ----
        $pilot = collect();
        $pilot->push($this->makeStudent($csc, $this->prev, ['first_name' => 'Maryam', 'surname' => 'Abubakar', 'email' => 'student@gumiuniversity.example', 'gender' => 'female']));
        foreach (range(1, 13) as $i) {
            $pilot->push($this->makeStudent($csc, $this->prev));
        }
        $ability = $pilot->mapWithKeys(fn ($s, $i) => [$s->id => $i === 0 ? 72 : mt_rand(60, 80)]);
        $track = $pilot->mapWithKeys(fn ($s, $i) => [$s->id => $i % 2 === 0 ? 'Science' : 'Social']);

        foreach ($pilot as $s) {
            $this->payFees($s, $this->prev);
        }
        foreach ([1, 2] as $sem) {
            foreach ($pilot as $s) {
                $this->registerCurriculum($s->fresh(), $this->prev, 100, $sem, self::ELECTIVES[$track[$s->id]][$sem - 1]);
            }
        }
        foreach ($this->sheetCoursesFor($this->prev) as $course) {
            $this->scoreCourse($course, $this->prev, $ability, $staff, upTo: 'published');
        }

        Student::whereIn('id', $pilot->pluck('id'))->update(['current_level' => 200]);
        foreach ($pilot as $i => $s) {
            $s->refresh();
            if ($i === 13) {
                continue; // one student has not paid this session
            }
            $this->payFees($s, $this->cur);
            $this->registerCurriculum($s, $this->cur, 200, 1, self::ELECTIVES[$track[$s->id]][2], withCarryovers: true);
        }

        $stages = ['CSC203' => 'submitted', 'COS201' => 'partial', 'IFT211' => 'hod_approved', 'MTH201' => 'dean_approved'];
        foreach ($stages as $code => $stage) {
            $this->scoreCourse(Course::where('code', $code)->first(), $this->cur, $ability, $staff, upTo: $stage);
        }

        // ---- New 2026/2027 cohort ----
        $fresh = collect([$this->makeStudent($csc, $this->cur, ['first_name' => 'Tunde', 'surname' => 'Ogunleye', 'email' => 'newstudent@gumiuniversity.example', 'gender' => 'male'])]);
        foreach (range(1, 15) as $i) {
            $fresh->push($this->makeStudent($csc, $this->cur));
        }
        foreach ($fresh as $i => $s) {
            if ($i === 0 || $i % 7 === 3) {
                continue; // the demo "new student" and a few others still need to pay, so they have no matric number yet
            }
            $this->payFees($s, $this->cur);
            if ($i % 5 !== 4) {
                $this->registerCurriculum($s->fresh(), $this->cur, 100, 1, self::ELECTIVES[$i % 2 ? 'Social' : 'Science'][0]);
            }
        }

        // A student who has paid the first semester's instalment only.
        $part = $this->makeStudent($csc, $this->cur, ['first_name' => 'Ibrahim', 'surname' => 'Musa', 'email' => 'pgstudent@gumiuniversity.example', 'gender' => 'male']);
        $invoice = $this->invoices->findOrCreate($part, 'school_fees', $this->cur, $this->fees->forStudent($part, $this->cur));
        $this->invoices->recordPayment($invoice, InvoiceService::nextInstallment($invoice), 'fake', 'SEED-PG1');

        $this->applicants($staff);
        $this->leaveAndNotices($staff);
        $this->oldPortalExtras($staff, $pilot);
    }

    // ------------------------------------------------------------------

    /**
     * New students carry an application number until school fees are paid; payFees() then issues the matric number,
     * exactly as a real payment does.
     */
    private function makeStudent(Programme $programme, AcademicSession $entry, array $overrides = []): Student
    {
        $kaduna = State::where('name', 'Kaduna')->first();
        $other = State::whereIn('name', ['Kano', 'Plateau', 'Niger', 'Benue', 'Lagos', 'FCT'])->inRandomOrder()->first();
        $isKaduna = mt_rand(1, 10) <= 6;
        $state = $isKaduna ? $kaduna : $other;
        $first = $overrides['first_name'] ?? self::FIRST[array_rand(self::FIRST)];
        $surname = $overrides['surname'] ?? self::SURNAMES[array_rand(self::SURNAMES)];
        $year = str_replace('/20', '', substr($entry->name, 2));

        $student = Student::create([
            'matric_no' => sprintf('APP/%s/%05d', $year, 90000 + ++$this->provisional),
            'surname' => $surname,
            'first_name' => $first,
            'gender' => $overrides['gender'] ?? (in_array($first, self::FEMALE, true) ? 'female' : 'male'),
            'date_of_birth' => now()->subYears(mt_rand(18, 23))->subDays(mt_rand(0, 364))->toDateString(),
            'nationality' => 'Nigeria',
            'country_of_residence' => 'Nigeria',
            'email' => $overrides['email'] ?? strtolower($first.'.'.$surname.mt_rand(10, 999).'@students.gumiuniversity.example'),
            'phone' => '080'.mt_rand(10000000, 99999999),
            'password' => $this->password,
            'programme_id' => $programme->id,
            'entry_session_id' => $entry->id,
            'entry_level' => 100,
            'current_level' => 100,
            'entry_mode' => 'UTME',
            'state_id' => $state->id,
            'lga_id' => $state->lgas()->inRandomOrder()->value('id'),
            'residency' => $isKaduna ? 'indigene' : 'non_indigene',
            'status' => 'active',
        ]);

        StudentProfile::create([
            'student_id' => $student->id,
            'contact_address' => mt_rand(1, 40).' '.['Ahmadu Bello Way', 'Independence Way', 'Constitution Road', 'Kachia Road', 'Rabah Road'][mt_rand(0, 4)].', Kaduna',
            'nok_name' => self::FIRST[array_rand(self::FIRST)].' '.$surname,
            'nok_relationship' => ['Uncle', 'Brother', 'Sister', 'Father', 'Mother'][mt_rand(0, 4)],
            'nok_phone' => '080'.mt_rand(10000000, 99999999),
        ]);

        return $student;
    }

    private function payFees(Student $student, AcademicSession $session): void
    {
        $invoice = $this->invoices->findOrCreate($student, 'school_fees', $session, $this->fees->forStudent($student, $session));
        $this->invoices->markPaid($invoice, 'fake', 'SEED-'.$invoice->reference);
        $invoice->update(['paid_at' => ($session->starts_on ?? now())->copy()->addDays(mt_rand(3, 40))]);
    }

    private function registerCurriculum(Student $student, AcademicSession $session, int $level, int $semester, array $electives = [], bool $withCarryovers = false): void
    {
        $courseIds = ProgrammeCourse::query()
            ->where('programme_id', $student->programme_id)
            ->where('level', $level)->where('semester', $semester)
            ->where(fn ($q) => $q->where('status', 'C')->orWhereHas('course', fn ($c) => $c->whereIn('code', $electives)))
            ->pluck('course_id');

        $carry = collect();
        if ($withCarryovers) {
            $codes = $student->latestStanding()?->carryovers ?? [];
            $carry = Course::whereIn('code', $codes)->where('semester', $semester)->pluck('id');
        }

        foreach ($courseIds->merge($carry)->unique() as $courseId) {
            CourseRegistration::firstOrCreate(
                ['student_id' => $student->id, 'course_id' => $courseId, 'session_id' => $session->id],
                ['semester' => $semester, 'level' => $level, 'is_carryover' => $carry->contains($courseId)]
            );
        }
    }

    /** Courses that have registrations in a session. */
    private function sheetCoursesFor(AcademicSession $session)
    {
        return Course::whereIn('id', CourseRegistration::where('session_id', $session->id)->distinct()->pluck('course_id'))->orderBy('semester')->orderBy('code')->get();
    }

    private function scoreCourse(Course $course, AcademicSession $session, $ability, $staff, string $upTo): void
    {
        $lecturerId = CourseAllocation::where('course_id', $course->id)->where('session_id', $session->id)->value('staff_id');
        $lecturer = $lecturerId ? Staff::find($lecturerId) : $staff['SP/1201'];
        $sheet = $this->sheets->forCourse($course, $session);

        $regs = CourseRegistration::where('course_id', $course->id)->where('session_id', $session->id)->get();
        $scores = [];
        foreach ($regs as $i => $reg) {
            if ($upTo === 'partial' && $i % 3 === 2) {
                continue; // leave a third unscored
            }
            $mean = $ability[$reg->student_id] ?? mt_rand(60, 74);
            // One weaker student fails Quantitative Methods last session, giving a carry-over to show.
            $target = $course->code === 'MTH101' && $reg->student_id === $ability->keys()[5] ? 31 : max(45, min(94, $mean + mt_rand(-7, 7)));
            $ca = min(config('university.results.ca_max'), max(8, round($target * 0.3 + mt_rand(-3, 3))));
            $exam = min(config('university.results.exam_max'), max(0, $target - $ca));
            $scores[$reg->id] = ['ca' => $ca, 'exam' => $exam];
        }
        if (! $scores) {
            return;
        }

        $this->sheets->saveScores($sheet, $scores, $lecturer);
        if (in_array($upTo, ['draft', 'partial'], true)) {
            return;
        }

        $this->sheets->submit($sheet, $lecturer);
        if ($upTo === 'submitted') {
            return;
        }

        $this->sheets->approve($sheet->refresh(), $staff['SP/1201']);
        if ($upTo === 'hod_approved') {
            return;
        }

        $this->sheets->approve($sheet->refresh(), $staff['SP/1002']);
        if ($upTo === 'dean_approved') {
            return;
        }

        $this->sheets->publish($sheet->refresh(), $staff['SP/1015']);
        $sheet->update(['published_at' => ($session->ends_on ?? now())->copy()->subMonths($course->semester === 1 ? 5 : 1)]);
    }

    /** Lecturers for every course, spread across the programme's staff. */
    private function allocate($staff): void
    {
        $tutors = ['SP/1214', 'SP/1229', 'SP/1236', 'SP/1242', 'SP/1015', 'SP/1002'];
        $courses = Course::orderBy('code')->get();

        foreach ([$this->prev, $this->cur] as $session) {
            foreach ($courses as $i => $course) {
                CourseAllocation::firstOrCreate(
                    ['course_id' => $course->id, 'session_id' => $session->id, 'staff_id' => $staff[$tutors[$i % count($tutors)]]->id],
                    ['is_coordinator' => true]
                );
            }
            // The programme coordinator co-facilitates Organisational Design and Dynamics.
            CourseAllocation::firstOrCreate(['course_id' => Course::where('code', 'COS201')->value('id'), 'session_id' => $session->id, 'staff_id' => $staff['SP/1201']->id]);
        }
    }

    private function applicants($staff): void
    {
        $csc = Programme::where('code', 'CSC')->firstOrFail();
        $form = \App\Models\AdmissionSchool::where('code', 'UGA')->value('id');
        $kaduna = State::where('name', 'Kaduna')->first();

        $people = [
            // [first, surname, email, outcome, nationality, country of residence]
            ['Halima', 'Sule', 'applicant@example.com', 'admitted', 'Nigeria', 'Nigeria'],
            ['Chukwuemeka', 'Nwosu', 'newapplicant@example.com', 'draft', null, null],
            ['Ibrahim', 'Zubairu', null, 'awaiting_admissions', 'Nigeria', 'Nigeria'],
            ['Esther', 'Bitrus', null, 'awaiting_department', 'Nigeria', 'Nigeria'],
            ['Nasiru', 'Labaran', null, 'awaiting_department', 'Nigeria', 'Nigeria'],
            ['Moussa', 'Issoufou', null, 'awaiting_admissions', 'Niger', 'Niger'],
            ['Ahmed', 'Rabiu', null, 'not_admitted', 'Nigeria', 'Nigeria'],
            ['Precious', 'Ogbu', null, 'query', 'Nigeria', 'Nigeria'],
            ['Sadiya', 'Mustapha', null, 'submitted', 'Nigeria', 'Nigeria'],
            ['Yohanna', 'Kaura', null, 'olevel_verified', 'Nigeria', 'Nigeria'],
            ["Asma'u", 'Bello', null, 'submitted', 'Nigeria', 'Nigeria'],
            ['Kelechi', 'Ude', null, 'submitted', 'Nigeria', 'Nigeria'],
        ];
        $year = str_replace('/20', '', substr($this->cur->name, 2));

        foreach ($people as $i => [$first, $surname, $email, $outcome, $nationality, $residence]) {
            $draft = $outcome === 'draft';
            $nigerian = $nationality === 'Nigeria';
            $applicant = Applicant::create([
                'application_no' => 'TMP'.$i,
                'session_id' => $this->cur->id,
                'admission_school_id' => $form,
                'entry_mode' => 'UTME',
                'surname' => $surname, 'first_name' => $first,
                'email' => $email ?? strtolower(preg_replace('/[^a-z]/i', '', $first).'.'.$surname.'@example.com'),
                'phone' => '081'.mt_rand(10000000, 99999999),
                'password' => $this->password,
                'gender' => in_array($first, ['Halima', 'Esther', 'Precious', 'Sadiya', "Asma'u"], true) ? 'female' : 'male',
                'date_of_birth' => now()->subYears(mt_rand(17, 21))->subDays(mt_rand(0, 300))->toDateString(),
                'nationality' => $nationality,
                'country_of_residence' => $residence,
                'state_id' => ! $draft && $nigerian ? $kaduna->id : null,
                'lga_id' => ! $draft && $nigerian ? $kaduna->lgas()->inRandomOrder()->value('id') : null,
                'address' => $draft ? null : mt_rand(2, 60).' Kawo New Extension, Kaduna',
                'programme_id' => $draft ? null : $csc->id,
                'jamb_no' => $draft ? null : '2026'.mt_rand(10000000, 99999999).'AB', 'jamb_score' => $draft ? null : mt_rand(190, 288),
                'nok_name' => $draft ? null : self::FIRST[array_rand(self::FIRST)].' '.$surname,
                'nok_relationship' => $draft ? null : ['Uncle', 'Brother', 'Sister', 'Father', 'Mother'][mt_rand(0, 4)],
                'nok_phone' => $draft ? null : '080'.mt_rand(10000000, 99999999),
                'nok_address' => $draft ? null : mt_rand(2, 60).' Kawo New Extension, Kaduna',
            ]);
            $applicant->update(['application_no' => sprintf('APP/%s/%05d', $year, $applicant->id)]);

            if ($draft) {
                continue;
            }

            $invoice = $this->invoices->findOrCreate($applicant, 'application', $this->cur, $this->fees->forApplicant($applicant, 'application'));
            $this->invoices->markPaid($invoice, 'fake', 'SEED-'.$invoice->reference);

            $this->olevels($applicant);
            $this->documents($applicant);
            foreach ([['Dr. Aminu Bello', 'Senior Lecturer', 'Ahmadu Bello University, Zaria', 'Former lecturer'], ['Mrs. Ngozi Eze', 'Branch Manager', 'First Bank of Nigeria', 'Employer']] as $n => [$name, $job, $org, $rel]) {
                $applicant->referees()->create([
                    'position' => $n + 1, 'name' => $name, 'occupation' => $job, 'organisation' => $org, 'relationship' => $rel,
                    'email' => 'referee'.($n + 1).'.'.$applicant->id.'@example.com', 'phone' => '080'.mt_rand(10000000, 99999999),
                ]);
            }
            $applicant->update(['status' => 'submitted', 'submitted_at' => now()->subDays(mt_rand(5, 30))]);

            $adm = $staff['SP/1014'];

            match ($outcome) {
                'olevel_verified' => $this->verify($applicant, $staff, ['olevel']),
                'query' => [
                    $this->verify($applicant, $staff, ['olevel', 'other']),
                    $this->admissions->review($applicant->refresh(), $staff['JP/2023'], 'qualifications', 'query', 'Your JAMB result slip is not legible. Upload a clearer scan.'),
                ],
                'awaiting_department' => $this->verify($applicant, $staff, ['olevel', 'qualifications']),
                'awaiting_admissions' => $this->verify($applicant, $staff),
                'admitted' => [
                    $this->verify($applicant, $staff),
                    $this->admissions->review($applicant->refresh(), $adm, 'admissions', 'approved', null, $csc->id),
                ],
                'not_admitted' => [
                    $this->verify($applicant, $staff),
                    $this->admissions->review($applicant->refresh(), $adm, 'admissions', 'rejected', 'Your UTME score is below the cut-off for this programme. You may choose another programme.'),
                ],
                default => null,
            };
        }
    }

    /** Each document check is approved by the officer who holds it. */
    private function verify(Applicant $applicant, $staff, array $checks = ['olevel', 'qualifications', 'other']): void
    {
        $officers = ['olevel' => 'JP/2022', 'qualifications' => 'JP/2023', 'other' => 'JP/2025'];
        foreach ($checks as $check) {
            $this->admissions->review($applicant->refresh(), $staff[$officers[$check]], $check, 'approved', null);
        }
    }

    private function olevels(Applicant $applicant): void
    {
        $subjects = ['English Language', 'Mathematics', 'Economics', 'Commerce', 'Biology', 'Government', 'Civic Education', 'Geography'];
        $grades = ['A1', 'B2', 'B3', 'C4', 'C5', 'C6', 'B3', 'C4'];
        foreach ($subjects as $k => $subject) {
            ApplicantOlevel::create([
                'applicant_id' => $applicant->id, 'sitting' => 1, 'exam_type' => 'WAEC', 'exam_year' => 2024 + $applicant->id % 3,
                'exam_number' => '41'.mt_rand(10000000, 99999999),
                'centre_name' => ['Government Secondary School, Kawo', 'Queen Amina College, Kaduna', 'Rimi College, Kaduna', 'Alhudahuda College, Zaria'][$applicant->id % 4],
                'centre_number' => '41'.str_pad((string) (101 + $applicant->id % 4), 5, '0', STR_PAD_LEFT),
                'subject' => $subject,
                'grade' => $grades[($k + $applicant->id) % count($grades)],
            ]);
        }
    }

    /** Small placeholder files so reviewers can open each document. */
    private function documents(Applicant $applicant): void
    {
        foreach ($applicant->requiredDocuments() as $type => $label) {
            $path = "applicants/{$applicant->id}/{$type}.pdf";
            Storage::disk('local')->put($path, $this->placeholderPdf("{$label} for {$applicant->full_name}"));
            ApplicantDocument::create(['applicant_id' => $applicant->id, 'type' => $type, 'path' => $path, 'original_name' => "{$type}.pdf"]);
        }
    }

    private function placeholderPdf(string $text): string
    {
        $text = str_replace(['(', ')', '\\'], '', $text);
        $stream = "BT /F1 18 Tf 72 720 Td ({$text}) Tj ET\nBT /F1 11 Tf 72 690 Td (Sample document created by the demo seeder.) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $obj) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$obj}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= str_pad((string) $o, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    /** Calendar, exam timetable, evaluations, a verification request, a deferment and a warning. */
    private function oldPortalExtras($staff, $pilot): void
    {
        $support = $staff['SP/1040'] ?? $staff['SP/1001'];

        foreach ([
            ['Orientation for new students', '2026-10-12', null, 'academic'],
            ['First semester course registration', '2026-10-05', '2026-11-06', 'registration'],
            ['Add and drop period', '2026-11-09', '2026-11-20', 'registration'],
            ['Matriculation ceremony', '2026-11-28', null, 'academic'],
            ['Examination registration closes', '2027-01-08', null, 'exams'],
            ['Christmas and New Year break', '2026-12-19', '2027-01-03', 'holiday'],
            ['First semester examinations', '2027-02-01', '2027-02-12', 'exams'],
            ['Second semester lectures begin', '2027-03-08', null, 'academic'],
            ['Second semester examinations', '2027-07-05', '2027-07-16', 'exams'],
            ['Applications close', now()->addWeeks(5)->toDateString(), null, 'admissions'],
            ['Screening results published', now()->addWeeks(7)->toDateString(), null, 'admissions'],
            ['Admission list and acceptance', now()->addWeeks(8)->toDateString(), now()->addWeeks(10)->toDateString(), 'admissions'],
        ] as [$title, $from, $to, $cat]) {
            \App\Models\CalendarEvent::create(['session_id' => $this->cur->id, 'title' => $title, 'starts_on' => $from, 'ends_on' => $to, 'category' => $cat]);
        }
        $this->cur->update(['registration_closes_on' => now()->addDays(14)->toDateString(), 'add_drop_closes_on' => now()->addDays(28)->toDateString()]);

        $day = now()->addWeeks(6)->startOfWeek();
        $slots = [['09:00', '12:00'], ['14:00', '17:00']];
        $i = 0;
        foreach ($this->sheetCoursesFor($this->cur)->where('semester', 1) as $course) {
            [$start, $end] = $slots[$i % 2];
            \App\Models\ExamTimetableEntry::create([
                'session_id' => $this->cur->id, 'semester' => 1, 'course_id' => $course->id,
                'exam_date' => $day->copy()->addDays(intdiv($i, 2))->toDateString(), 'starts_at' => $start, 'ends_at' => $end,
                'venue' => ['Lecture Theatre A', 'CBT Centre', 'Main Hall'][$i % 3], 'mode' => $i % 3 === 1 ? 'CBT' : 'Paper',
            ]);
            $i++;
        }

        foreach (CourseRegistration::where('session_id', $this->prev->id)->limit(60)->get() as $reg) {
            \App\Models\CourseEvaluation::create([
                'course_registration_id' => $reg->id, 'course_id' => $reg->course_id, 'session_id' => $reg->session_id,
                'ratings' => collect(\App\Models\CourseEvaluation::QUESTIONS)->map(fn () => mt_rand(3, 5))->all(),
                'comment' => mt_rand(1, 4) === 1 ? ['More practical sessions would help.', 'The lecture notes were clear and well organised.', 'Assignments should be returned faster.'][mt_rand(0, 2)] : null,
            ]);
        }

        $result = \App\Models\Result::where('student_id', $pilot[1]->id)->first();
        \App\Models\ResultVerification::create(['student_id' => $pilot[1]->id, 'result_id' => $result->id, 'reason' => 'My practical and assignment marks do not seem to be included in the CA.', 'status' => 'pending', 'old_total' => $result->total]);

        \App\Models\Deferment::create(['student_id' => $pilot[2]->id, 'session_id' => $this->cur->id, 'sessions' => 1, 'reason' => 'I am recovering from surgery and my doctor has advised rest for this session. Medical report attached.', 'status' => 'requested']);
        \App\Models\DisciplinaryAction::create(['student_id' => $pilot[3]->id, 'offence' => 'Submitting an assignment copied from another student', 'action' => 'warning', 'starts_on' => now()->subDays(20)->toDateString(), 'status' => 'active', 'recorded_by' => $support->id]);
    }

    private function leaveAndNotices($staff): void
    {
        LeaveRequest::create(['staff_id' => $staff['SP/1229']->id, 'type' => 'casual', 'starts_on' => now()->addDays(10), 'ends_on' => now()->addDays(13), 'reason' => 'Family wedding in Zaria.']);
        LeaveRequest::create(['staff_id' => $staff['SP/1236']->id, 'type' => 'annual', 'starts_on' => now()->subDays(40), 'ends_on' => now()->subDays(26), 'status' => 'approved', 'reviewed_by' => $staff['SP/1201']->id, 'reviewed_at' => now()->subDays(45)]);

        $admin = $staff['SP/1001']->id;
        Announcement::create(['audience' => 'all', 'title' => 'Sample notice: 2026/2027 applications', 'body' => 'This is a sample notice. Admission opens only after the university is licensed.', 'created_by' => $admin, 'published_at' => now()->subDays(12)]);
        Announcement::create(['audience' => 'students', 'title' => 'First semester course registration closes in two weeks', 'body' => 'Pay your school fees and register your courses, including your electives, before the deadline.', 'created_by' => $admin, 'published_at' => now()->subDays(4)]);
        Announcement::create(['audience' => 'staff', 'title' => 'Score sheet deadline', 'body' => 'Lecturers should mark all assessments and submit first semester score sheets to the Head of Department within one week of each examination.', 'created_by' => $admin, 'published_at' => now()->subDays(2)]);
    }
}
