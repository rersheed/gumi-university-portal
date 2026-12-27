<?php

namespace App\Reports;

use App\Models\AcademicSession;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Programme;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Every report from the old portal's Reports mega-menu, defined in one place.
 * Each report declares its filters and returns columns plus rows; the controller shows the
 * first rows on screen and streams the full set as CSV.
 */
class ReportCatalog
{
    public static function all(): array
    {
        return [
            // General reports
            'students.list' => [
                'group' => 'General reports', 'title' => 'Students list',
                'description' => 'Students by faculty, department, programme, level, status, state or LGA. Use Student type for the New and Returning students lists.',
                'permission' => 'reports.students', 'filters' => ['faculty', 'department', 'programme', 'level', 'status', 'student_type', 'state', 'gender'],
            ],
            'students.data' => [
                'group' => 'General reports', 'title' => 'Students data report',
                'description' => 'Full biodata, contacts and next of kin for the students you filter.',
                'permission' => 'reports.students', 'filters' => ['faculty', 'department', 'programme', 'level', 'status', 'student_type', 'state', 'gender'],
            ],
            // Statistics
            'students.stats' => [
                'group' => 'Statistics reports', 'title' => 'Student statistics',
                'description' => 'Counts of male, female and all students by level, state, LGA, faculty, department, programme, entry session or status.',
                'permission' => 'reports.statistics', 'filters' => ['group_by', 'faculty', 'department', 'programme', 'level', 'status'],
            ],
            'registration.status' => [
                'group' => 'Statistics reports', 'title' => 'Registration statistics',
                'description' => 'For each programme and level: active students, fees paid, course registration done and not done.',
                'permission' => 'reports.statistics', 'filters' => ['session', 'faculty', 'department'],
            ],
            // Course registration
            'registration.by_course' => [
                'group' => 'Course registration reports', 'title' => 'Registration by course code',
                'description' => 'How many students registered each course, and how many as carry-over.',
                'permission' => 'reports.registration', 'filters' => ['session', 'semester', 'faculty', 'department', 'level'],
            ],
            'registration.by_units' => [
                'group' => 'Course registration reports', 'title' => 'Registration by total credit units',
                'description' => 'Each student\'s registered units, flagged when below the minimum or above the maximum.',
                'permission' => 'reports.registration', 'filters' => ['session', 'semester', 'programme', 'level', 'units_flag'],
            ],
            'registration.examslogic' => [
                'group' => 'Course registration reports', 'title' => 'List for ExamsLOGIC / CBT',
                'description' => 'One row per student per registered course, for loading into the CBT or ExamsLOGIC system.',
                'permission' => 'reports.examslogic', 'filters' => ['session', 'semester', 'programme', 'level'],
            ],
            // Payments
            'payments.list' => [
                'group' => 'Payments reports', 'title' => 'Payment report',
                'description' => 'Every invoice with what was paid, the balance, channel and date.',
                'permission' => 'reports.payments', 'filters' => ['session', 'purpose', 'invoice_status', 'programme', 'date_from', 'date_to'],
            ],
            'payments.by_programme' => [
                'group' => 'Payments reports', 'title' => 'Payment by programme',
                'description' => 'Totals billed, received and outstanding per programme.',
                'permission' => 'reports.payments', 'filters' => ['session', 'purpose'],
            ],
            'payments.by_fee_item' => [
                'group' => 'Payments reports', 'title' => 'Payment by fee item',
                'description' => 'Money received per fee item (tuition, ICT, library, …) on fully paid invoices.',
                'permission' => 'reports.payments', 'filters' => ['session', 'date_from', 'date_to'],
            ],
            'payments.by_purpose' => [
                'group' => 'Payments reports', 'title' => 'Payment by fee type',
                'description' => 'Application, acceptance, school fees, accommodation and verification: billed, received, waived and outstanding.',
                'permission' => 'reports.payments', 'filters' => ['session', 'date_from', 'date_to'],
            ],
        ];
    }

    /**
     * Runs a report. With $limit (the screen) rows holds at most that many; without it (the CSV export)
     * rows is a lazy stream, so even millions of registrations never sit in memory at once.
     *
     * @return array{columns: array, rows: iterable, total: int}
     */
    public static function run(string $key, array $f, ?int $limit = null): array
    {
        return match ($key) {
            'students.list' => self::studentsList($f, $limit),
            'students.data' => self::studentsData($f, $limit),
            'students.stats' => self::studentStats($f),
            'registration.status' => self::registrationStatus($f),
            'registration.by_course' => self::byCourse($f),
            'registration.by_units' => self::byUnits($f),
            'registration.examslogic' => self::examsLogic($f, $limit),
            'payments.list' => self::paymentsList($f, $limit),
            'payments.by_programme' => self::paymentsByProgramme($f),
            'payments.by_fee_item' => self::paymentsByFeeItem($f),
            'payments.by_purpose' => self::paymentsByPurpose($f),
        };
    }

    /** One row per record: the first $limit for the screen, or everything streamed in chunks. */
    private static function rows($query, callable $map, ?int $limit, ?string $streamById = null): array
    {
        $total = (clone $query)->count();
        if ($limit !== null) {
            $rows = $query->limit($limit)->get()->map($map)->values();
        } elseif ($streamById) {
            // Keyset paging: offsets over millions of joined rows would re-sort the whole set for every chunk.
            $rows = $query->reorder()->lazyById(2000, $streamById, 'row_id')->map($map);
        } else {
            $rows = $query->lazy(2000)->map($map);
        }

        return ['rows' => $rows, 'total' => $total];
    }

    /** Aggregate reports are small: every row, with the count. */
    private static function everything(Collection $rows): array
    {
        return ['rows' => $rows->values(), 'total' => $rows->count()];
    }

    private static function fullName(?string $surname, ?string $first, ?string $other): string
    {
        return trim(implode(' ', array_filter([mb_strtoupper((string) $surname), $first, $other])));
    }

    // ---------------------------------------------------------------- students

    /** Filters on the students table, with qualified columns so they survive joins. */
    private static function filterStudents($q, array $f)
    {
        $current = AcademicSession::current();
        $inFaculty = fn ($v) => DB::table('programmes')->join('departments', 'departments.id', '=', 'programmes.department_id')->where('departments.faculty_id', $v)->select('programmes.id');

        return $q
            ->when($f['faculty'] ?? null, fn ($q, $v) => $q->whereIn('students.programme_id', $inFaculty($v)))
            ->when($f['department'] ?? null, fn ($q, $v) => $q->whereIn('students.programme_id', DB::table('programmes')->where('department_id', $v)->select('id')))
            ->when($f['programme'] ?? null, fn ($q, $v) => $q->where('students.programme_id', $v))
            ->when($f['level'] ?? null, fn ($q, $v) => $q->where('students.current_level', $v))
            ->when($f['status'] ?? null, fn ($q, $v) => $q->where('students.status', $v))
            ->when($f['gender'] ?? null, fn ($q, $v) => $q->where('students.gender', $v))
            ->when($f['state'] ?? null, fn ($q, $v) => $q->where('students.state_id', $v))
            ->when(($f['student_type'] ?? null) === 'new', fn ($q) => $q->where('students.entry_session_id', $current?->id))
            ->when(($f['student_type'] ?? null) === 'returning', fn ($q) => $q->where('students.entry_session_id', '!=', $current?->id));
    }

    private static function studentsList(array $f, ?int $limit): array
    {
        $query = self::filterStudents(Student::query(), $f)->with(['programme:id,name,award', 'state:id,name', 'lga:id,name', 'entrySession:id,name'])->orderBy('matric_no');

        return ['columns' => [['matric_no', 'Matric number'], ['name', 'Name'], ['gender', 'Sex'], ['programme', 'Programme'], ['level', 'Level'],
            ['entry', 'Entry session'], ['state', 'State'], ['lga', 'LGA'], ['phone', 'Phone'], ['email', 'Email'], ['status', 'Status']]]
            + self::rows($query, fn (Student $s) => [
                $s->matric_no, $s->full_name, ucfirst((string) $s->gender), $s->programme?->display_name, $s->current_level,
                $s->entrySession?->name, $s->state?->name, $s->lga?->name, $s->phone, $s->email, ucfirst($s->status),
            ], $limit);
    }

    private static function studentsData(array $f, ?int $limit): array
    {
        $query = self::filterStudents(Student::query(), $f)
            ->with(['programme.department.faculty', 'state:id,name', 'lga:id,name', 'entrySession:id,name', 'profile'])->orderBy('matric_no');

        return ['columns' => [['matric_no', 'Matric number'], ['surname', 'Surname'], ['first_name', 'First name'], ['other_names', 'Other names'],
            ['gender', 'Sex'], ['dob', 'Date of birth'], ['programme', 'Programme'], ['department', 'Department'], ['faculty', 'Faculty'],
            ['level', 'Level'], ['mode', 'Entry mode'], ['entry', 'Entry session'], ['residency', 'Residency'], ['state', 'State'], ['lga', 'LGA'],
            ['phone', 'Phone'], ['email', 'Email'], ['address', 'Contact address'], ['nok', 'Next of kin'], ['nok_phone', 'Next of kin phone'], ['status', 'Status']]]
            + self::rows($query, fn (Student $s) => [
                $s->matric_no, $s->surname, $s->first_name, $s->other_names, ucfirst((string) $s->gender), $s->date_of_birth?->format('Y-m-d'),
                $s->programme?->display_name, $s->programme?->department?->name, $s->programme?->department?->faculty?->name, $s->current_level,
                $s->entry_mode, $s->entrySession?->name, str_replace('_', '-', $s->residency), $s->state?->name, $s->lga?->name,
                $s->phone, $s->email, $s->profile?->contact_address, $s->profile?->nok_name, $s->profile?->nok_phone, ucfirst($s->status),
            ], $limit);
    }

    /** Counted by the database: one row per group, however many students. */
    private static function studentStats(array $f): array
    {
        $by = $f['group_by'] ?? 'level';
        $q = self::filterStudents(DB::table('students'), $f)
            ->leftJoin('programmes', 'programmes.id', '=', 'students.programme_id')
            ->leftJoin('departments', 'departments.id', '=', 'programmes.department_id')
            ->leftJoin('faculties', 'faculties.id', '=', 'departments.faculty_id')
            ->leftJoin('states', 'states.id', '=', 'students.state_id')
            ->leftJoin('lgas', 'lgas.id', '=', 'students.lga_id')
            ->leftJoin('academic_sessions', 'academic_sessions.id', '=', 'students.entry_session_id');

        // Two parts per group, joined into a label afterwards (no CONCAT, so it runs on MySQL and SQLite alike).
        [$a, $b] = match ($by) {
            'state' => ['states.name', null],
            'lga' => ['lgas.name', 'states.name'],
            'faculty' => ['faculties.name', null],
            'department' => ['departments.name', null],
            'programme' => ['programmes.award', 'programmes.name'],
            'entry_session' => ['academic_sessions.name', null],
            'status' => ['students.status', null],
            'gender' => ['students.gender', null],
            default => ['students.current_level', null],
        };
        $counts = $q->groupBy(array_values(array_filter([$a, $b])))->select([
            DB::raw("{$a} as part_a"), DB::raw(($b ?? 'NULL').' as part_b'),
            DB::raw("SUM(CASE WHEN students.gender = 'male' THEN 1 ELSE 0 END) as male"),
            DB::raw("SUM(CASE WHEN students.gender = 'female' THEN 1 ELSE 0 END) as female"),
            DB::raw('COUNT(*) as total'),
        ])->get();

        $label = fn ($r) => match ($by) {
            'lga' => $r->part_a ? "{$r->part_a} ({$r->part_b})" : 'Not recorded',
            'programme' => trim("{$r->part_a} {$r->part_b}") ?: 'Not recorded',
            'status', 'gender' => $r->part_a ? ucfirst((string) $r->part_a) : 'Not recorded',
            'level' => $r->part_a.' level',
            default => $r->part_a ?: 'Not recorded',
        };
        $rows = $counts->groupBy($label)->sortKeys()->map(fn ($list, $name) => [
            (string) $name, (int) $list->sum('male'), (int) $list->sum('female'), (int) $list->sum('total'),
        ])->values();
        $rows->push(['Total', $rows->sum(1), $rows->sum(2), $rows->sum(3)]);

        return ['columns' => [['group', ucfirst(str_replace('_', ' ', $by))], ['male', 'Male', true], ['female', 'Female', true], ['total', 'Total', true]]] + self::everything($rows);
    }

    // ---------------------------------------------------------------- registration

    private static function sessionId(array $f): ?int
    {
        return (int) ($f['session'] ?? 0) ?: AcademicSession::current()?->id;
    }

    private static function registrationStatus(array $f): array
    {
        $sessionId = self::sessionId($f);
        $paid = DB::table('invoices')->where('session_id', $sessionId)->where('purpose', 'school_fees')->where('amount_paid', '>', 0)
            ->where('payable_type', 'student')->select('payable_id')->distinct();
        $registered = DB::table('course_registrations')->where('session_id', $sessionId)->select('student_id')->distinct();

        $counts = self::filterStudents(DB::table('students'), $f + ['status' => 'active'])
            ->leftJoinSub($paid, 'paid', 'paid.payable_id', '=', 'students.id')
            ->leftJoinSub($registered, 'reg', 'reg.student_id', '=', 'students.id')
            ->groupBy('students.programme_id', 'students.current_level')
            ->get(['students.programme_id', 'students.current_level', DB::raw('COUNT(*) as active'), DB::raw('COUNT(paid.payable_id) as paid'), DB::raw('COUNT(reg.student_id) as registered')]);

        $programmes = Programme::with('department.faculty:id,name')->whereIn('id', $counts->pluck('programme_id')->unique())->get()->keyBy('id');
        $rows = $counts->map(function ($r) use ($programmes) {
            $p = $programmes[$r->programme_id] ?? null;

            return [$p?->department?->faculty?->name ?? '', $p?->display_name ?? '', (int) $r->current_level, (int) $r->active, (int) $r->paid, (int) $r->registered, (int) $r->active - (int) $r->registered];
        })->sortBy(fn ($r) => $r[0].'|'.$r[1].'|'.str_pad((string) $r[2], 4, '0', STR_PAD_LEFT));

        return ['columns' => [['faculty', 'Faculty'], ['programme', 'Programme'], ['level', 'Level'], ['active', 'Active students', true],
            ['paid', 'Fees paid', true], ['registered', 'Registered courses', true], ['not', 'Not registered', true]]] + self::everything($rows);
    }

    private static function registrationQuery(array $f)
    {
        return DB::table('course_registrations')
            ->where('course_registrations.session_id', self::sessionId($f))
            ->when($f['semester'] ?? null, fn ($q, $v) => $q->where('course_registrations.semester', $v))
            ->when($f['level'] ?? null, fn ($q, $v) => $q->where('course_registrations.level', $v))
            ->when($f['programme'] ?? null, fn ($q, $v) => $q->whereIn('course_registrations.student_id', DB::table('students')->where('programme_id', $v)->select('id')));
    }

    private static function byCourse(array $f): array
    {
        $rows = self::registrationQuery($f)
            ->join('courses', 'courses.id', '=', 'course_registrations.course_id')
            ->join('departments', 'departments.id', '=', 'courses.department_id')
            ->when($f['department'] ?? null, fn ($q, $v) => $q->where('courses.department_id', $v))
            ->when($f['faculty'] ?? null, fn ($q, $v) => $q->where('departments.faculty_id', $v))
            ->groupBy('courses.id', 'courses.code', 'courses.title', 'courses.units', 'courses.level', 'departments.name')
            ->orderBy('courses.code')
            ->get([
                'courses.code', 'courses.title', 'courses.units', 'courses.level', 'departments.name as department',
                DB::raw('count(*) as students'), DB::raw('sum(case when course_registrations.is_carryover then 1 else 0 end) as carryover'),
            ])
            ->map(fn ($r) => [$r->code, $r->title, (int) $r->units, (int) $r->level, $r->department, (int) $r->students, (int) $r->carryover]);

        return ['columns' => [['code', 'Course code'], ['title', 'Title'], ['units', 'Units', true], ['level', 'Level'], ['department', 'Department'],
            ['students', 'Students registered', true], ['carryover', 'Of whom carry-over', true]]] + self::everything($rows);
    }

    private static function byUnits(array $f): array
    {
        // Total per student first (one narrow GROUP BY), then add names and limits.
        $totals = self::registrationQuery($f)
            ->join('courses', 'courses.id', '=', 'course_registrations.course_id')
            ->groupBy('course_registrations.student_id')
            ->select(['course_registrations.student_id', DB::raw('COUNT(*) as courses'), DB::raw('SUM(courses.units) as units'), DB::raw('COUNT(DISTINCT course_registrations.semester) as semesters')]);

        $rows = DB::query()->fromSub($totals, 't')
            ->join('students', 'students.id', '=', 't.student_id')
            ->join('programmes', 'programmes.id', '=', 'students.programme_id')
            ->orderBy('students.matric_no')
            ->get(['students.matric_no', 'students.surname', 'students.first_name', 'students.other_names', 'students.current_level',
                'programmes.award', 'programmes.name as programme', 'programmes.min_units', 'programmes.max_units', 't.courses', 't.units', 't.semesters'])
            ->map(function ($r) use ($f) {
                $semesters = ($f['semester'] ?? null) ? 1 : max(1, (int) $r->semesters);
                $units = (int) $r->units;
                $flag = $units < $r->min_units * $semesters ? 'Below minimum' : ($units > $r->max_units * $semesters ? 'Above maximum' : 'Within limits');

                return [$r->matric_no, self::fullName($r->surname, $r->first_name, $r->other_names), "{$r->award} {$r->programme}", (int) $r->current_level, (int) $r->courses, $units, $flag];
            })
            ->filter(fn ($r) => match ($f['units_flag'] ?? null) {
                'below' => $r[6] === 'Below minimum',
                'above' => $r[6] === 'Above maximum',
                default => true,
            });

        return ['columns' => [['matric_no', 'Matric number'], ['name', 'Name'], ['programme', 'Programme'], ['level', 'Level'],
            ['courses', 'Courses', true], ['units', 'Total credit units', true], ['flag', 'Check']]] + self::everything($rows);
    }

    private static function examsLogic(array $f, ?int $limit): array
    {
        $query = self::registrationQuery($f)
            ->join('students', 'students.id', '=', 'course_registrations.student_id')
            ->join('programmes', 'programmes.id', '=', 'students.programme_id')
            ->join('courses', 'courses.id', '=', 'course_registrations.course_id')
            ->select(['course_registrations.id as row_id', 'students.matric_no', 'students.surname', 'students.first_name', 'programmes.code as programme',
                'course_registrations.level', 'courses.code', 'courses.title', 'courses.units', 'course_registrations.semester', 'course_registrations.is_carryover'])
            ->orderBy('students.matric_no')->orderBy('courses.code');

        return ['columns' => [['matric_no', 'Matric number'], ['surname', 'Surname'], ['first_name', 'First name'], ['programme', 'Programme code'],
            ['level', 'Level'], ['course', 'Course code'], ['title', 'Course title'], ['units', 'Units'], ['semester', 'Semester'], ['carryover', 'Carry-over']]]
            + self::rows($query, fn ($r) => [
                $r->matric_no, $r->surname, $r->first_name, $r->programme, (int) $r->level, $r->code, $r->title, (int) $r->units, (int) $r->semester, $r->is_carryover ? 'Y' : 'N',
            ], $limit, 'course_registrations.id');
    }

    // ---------------------------------------------------------------- payments

    /** Invoices with their payer (student or applicant) and programme joined in. */
    private static function invoiceQuery(array $f)
    {
        return DB::table('invoices')
            ->leftJoin('students', fn ($j) => $j->on('students.id', '=', 'invoices.payable_id')->where('invoices.payable_type', '=', 'student'))
            ->leftJoin('applicants', fn ($j) => $j->on('applicants.id', '=', 'invoices.payable_id')->where('invoices.payable_type', '=', 'applicant'))
            ->leftJoin('programmes', 'programmes.id', '=', DB::raw('COALESCE(students.programme_id, applicants.admitted_programme_id, applicants.programme_id)'))
            ->where('invoices.session_id', self::sessionId($f))
            ->where('invoices.status', '!=', 'cancelled')
            ->when($f['purpose'] ?? null, fn ($q, $v) => $q->where('invoices.purpose', $v))
            ->when($f['invoice_status'] ?? null, fn ($q, $v) => $q->where('invoices.status', $v))
            ->when($f['date_from'] ?? null, fn ($q, $v) => $q->whereDate('invoices.paid_at', '>=', $v))
            ->when($f['date_to'] ?? null, fn ($q, $v) => $q->whereDate('invoices.paid_at', '<=', $v))
            ->when($f['programme'] ?? null, fn ($q, $v) => $q->where('invoices.payable_type', 'student')->where('students.programme_id', $v));
    }

    private static function paymentsList(array $f, ?int $limit): array
    {
        $query = self::invoiceQuery($f)
            ->select(['invoices.id as row_id', 'invoices.reference', 'invoices.purpose', 'invoices.amount', 'invoices.amount_paid', 'invoices.status', 'invoices.gateway', 'invoices.paid_at',
                DB::raw('COALESCE(students.surname, applicants.surname) as surname'), DB::raw('COALESCE(students.first_name, applicants.first_name) as first_name'),
                DB::raw('COALESCE(students.other_names, applicants.other_names) as other_names'), DB::raw('COALESCE(students.matric_no, applicants.application_no) as payer_no'),
                'programmes.award', 'programmes.name as programme'])
            ->orderByDesc('invoices.paid_at')->orderByDesc('invoices.id');

        return ['columns' => [['reference', 'Reference'], ['payer', 'Payer'], ['id', 'Matric / application no.'], ['programme', 'Programme'],
            ['purpose', 'For'], ['amount', 'Billed', true, 'money'], ['paid', 'Paid', true, 'money'], ['balance', 'Balance', true, 'money'],
            ['status', 'Status'], ['channel', 'Channel'], ['date', 'Last paid']]]
            + self::rows($query, fn ($r) => [
                $r->reference, self::fullName($r->surname, $r->first_name, $r->other_names), $r->payer_no, $r->programme ? "{$r->award} {$r->programme}" : 'Not recorded',
                Invoice::PURPOSES[$r->purpose] ?? $r->purpose, (float) $r->amount, (float) $r->amount_paid, max(0, round((float) $r->amount - (float) $r->amount_paid, 2)),
                ucfirst(str_replace('_', ' ', $r->status)), $r->gateway, $r->paid_at ? substr((string) $r->paid_at, 0, 16) : null,
            ], $limit, 'invoices.id');
    }

    private static function paymentsByProgramme(array $f): array
    {
        $rows = self::invoiceQuery($f)
            ->groupBy('programmes.award', 'programmes.name')
            ->get(['programmes.award', 'programmes.name', DB::raw('COUNT(*) as invoices'), DB::raw("SUM(CASE WHEN invoices.status = 'paid' THEN 1 ELSE 0 END) as fully_paid"),
                DB::raw('SUM(invoices.amount) as billed'), DB::raw('SUM(invoices.amount_paid) as received'),
                DB::raw('SUM(CASE WHEN invoices.amount > invoices.amount_paid THEN invoices.amount - invoices.amount_paid ELSE 0 END) as outstanding')])
            ->map(fn ($r) => [$r->name ? "{$r->award} {$r->name}" : 'Not recorded', (int) $r->invoices, (int) $r->fully_paid, round((float) $r->billed, 2), round((float) $r->received, 2), round((float) $r->outstanding, 2)])
            ->sortBy(0)->values();
        $rows->push(['Total', $rows->sum(1), $rows->sum(2), $rows->sum(3), $rows->sum(4), $rows->sum(5)]);

        return ['columns' => [['programme', 'Programme'], ['invoices', 'Invoices', true], ['paid', 'Fully paid', true], ['billed', 'Billed', true, 'money'],
            ['received', 'Received', true, 'money'], ['outstanding', 'Outstanding', true, 'money']]] + self::everything($rows);
    }

    private static function paymentsByFeeItem(array $f): array
    {
        $rows = InvoiceItem::query()->whereIn('invoice_id', self::invoiceQuery($f + ['invoice_status' => 'paid'])->select('invoices.id'))
            ->select('description', DB::raw('count(*) as n'), DB::raw('sum(amount) as total'))
            ->groupBy('description')->orderBy('description')->get()
            ->map(fn ($r) => [$r->description, (int) $r->n, round((float) $r->total, 2)]);
        $rows->push(['Total', $rows->sum(1), $rows->sum(2)]);

        return ['columns' => [['item', 'Fee item'], ['invoices', 'Paid invoices', true], ['amount', 'Amount', true, 'money']]] + self::everything($rows);
    }

    private static function paymentsByPurpose(array $f): array
    {
        $waived = DB::table('invoice_payments')->where('invoice_payments.kind', 'waiver')
            ->join('invoices', 'invoices.id', '=', 'invoice_payments.invoice_id')
            ->whereIn('invoice_payments.invoice_id', self::invoiceQuery($f)->select('invoices.id'))
            ->groupBy('invoices.purpose')
            ->pluck(DB::raw('SUM(invoice_payments.amount) as waived'), 'invoices.purpose');

        $rows = self::invoiceQuery($f)->groupBy('invoices.purpose')
            ->get(['invoices.purpose', DB::raw('COUNT(*) as invoices'), DB::raw('SUM(invoices.amount) as billed'), DB::raw('SUM(invoices.amount_paid) as paid'),
                DB::raw('SUM(CASE WHEN invoices.amount > invoices.amount_paid THEN invoices.amount - invoices.amount_paid ELSE 0 END) as outstanding')])
            ->map(fn ($r) => [
                Invoice::PURPOSES[$r->purpose] ?? $r->purpose, (int) $r->invoices, round((float) $r->billed, 2),
                round((float) $r->paid - (float) ($waived[$r->purpose] ?? 0), 2), round((float) ($waived[$r->purpose] ?? 0), 2), round((float) $r->outstanding, 2),
            ])->values();
        $rows->push(['Total', $rows->sum(1), $rows->sum(2), $rows->sum(3), $rows->sum(4), $rows->sum(5)]);

        return ['columns' => [['purpose', 'Fee type'], ['invoices', 'Invoices', true], ['billed', 'Billed', true, 'money'], ['received', 'Received', true, 'money'],
            ['waived', 'Waived', true, 'money'], ['outstanding', 'Outstanding', true, 'money']]] + self::everything($rows);
    }
}

