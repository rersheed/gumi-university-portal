<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToStaffUnit;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Student\ResultController;
use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\CourseRegistration;
use App\Models\CourseRegistrationLog;
use App\Models\DisciplinaryAction;
use App\Models\StudentOverride;
use App\Models\StudentProfile;
use App\Services\MatricNumberGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Models\Programme;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    use ScopesToStaffUnit;

    private const FILTERS = ['search', 'programme', 'faculty', 'level', 'status', 'source', 'signin'];

    /** Where a record came from: legacy_ref is "pg:SAGU/...". */
    public const SOURCES = ['portal' => 'Created in this portal'];

    /** The student list's filters, shared by the page and its CSV export. */
    private function filtered(Request $request, ?array $depts)
    {
        return Student::query()
            ->when($depts !== null, fn ($q) => $q->whereHas('programme', fn ($p) => $p->whereIn('department_id', $depts)))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('matric_no', 'like', "%{$s}%")->orWhere('surname', 'like', "%{$s}%")
                ->orWhere('first_name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")))
            ->when($request->query('programme'), fn ($q, $token) => $q->where('programme_id', \App\Support\RouteTokens::programmeId((string) $token)))
            ->when($request->query('faculty'), fn ($q, $f) => $q->whereIn('programme_id', Programme::query()->whereIn('department_id', \App\Models\Department::query()->where('faculty_id', $f)->select('id'))->select('id')))
            ->when($request->query('level'), fn ($q, $l) => $q->where('current_level', $l))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('source'), fn ($q, $src) => $src === 'portal'
                ? $q->where(fn ($w) => $w->whereNull('legacy_ref')->orWhere('legacy_ref', 'not like', '%:%'))
                : $q->where('legacy_ref', 'like', $src.':%'))
            ->when($request->query('signin'), fn ($q, $state) => match ($state) {
                'none' => $q->where('password', 'like', '!%'),
                'old' => $q->where('password', 'like', 'md5:%'),
                'set' => $q->where('password', 'not like', '!%')->where('password', 'not like', 'md5:%'),
                default => $q,
            });
    }

    /** The filtered list as a spreadsheet, e.g. students who still need a password, with their phone numbers. */
    public function export(Request $request)
    {
        $query = $this->filtered($request, $this->departmentScope($request->user('staff')))
            ->with('programme:id,name,award')->orderBy('matric_no');
        \App\Models\AuditLog::record('students.export', null, $request->only(self::FILTERS));

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Matric number', 'Surname', 'First name', 'Other names', 'Programme', 'Level', 'Status', 'Email', 'Phone', 'Can sign in']);
            $query->chunk(2000, function ($students) use ($out) {
                foreach ($students as $s) {
                    $password = $s->getAuthPassword();
                    fputcsv($out, [
                        $s->matric_no, $s->surname, $s->first_name, $s->other_names,
                        trim(($s->programme->award ?? '').' '.($s->programme->name ?? '')), $s->current_level, $s->status, $s->email, $s->phone,
                        str_starts_with($password, '!') ? 'No password yet' : (str_starts_with($password, 'md5:') ? 'Old portal password' : 'Yes'),
                    ]);
                }
            });
            fclose($out);
        }, 'students-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function index(Request $request): Response
    {
        $staff = $request->user('staff');
        $depts = $this->departmentScope($staff);

        $students = $this->filtered($request, $depts)
            ->with('programme:id,name,award,department_id')
            ->orderBy('matric_no')
            ->paginate(30)
            ->withQueryString()
            ->through(fn (Student $s) => [
                'id' => $s->id,
                'matric_no' => $s->matric_no,
                'name' => $s->full_name,
                'programme' => $s->programme->display_name,
                'level' => $s->current_level,
                'status' => $s->status,
            ]);

        return Inertia::render('Staff/Students/Index', [
            'students' => $students,
            'filters' => $request->only(self::FILTERS),
            'faculties' => \App\Models\Faculty::query()->orderBy('name')->get(['id', 'name']),
            'sources' => self::SOURCES,
            'programmes' => Programme::query()->when($depts !== null && ! $staff->hasPermission('students.create'), fn ($q) => $q->whereIn('department_id', $depts))->orderBy('name')->get()
                ->map(fn (Programme $p) => ['id' => $p->id, 'code' => $p->code, 'name' => $p->name, 'award' => $p->award, 'levels' => $p->levelList()]),
            // Active students per programme and level, for "Move students to another level".
            'levelCounts' => Student::query()->where('status', 'active')
                ->when($depts !== null, fn ($q) => $q->whereHas('programme', fn ($p) => $p->whereIn('department_id', $depts)))
                ->selectRaw('programme_id, current_level, count(*) as n')->groupBy('programme_id', 'current_level')->get()
                ->groupBy('programme_id')->map(fn ($rows) => $rows->pluck('n', 'current_level')),
            'canMoveLevels' => $staff->hasPermission('students.edit'),
            'canCreate' => $staff->hasPermission('students.create'),
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(['id', 'name']),
            'states' => \App\Models\State::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Student $student): Response
    {
        $this->authoriseScope($request, $student);
        $student->load(['programme.department.faculty', 'profile', 'state', 'lga', 'entrySession', 'sessionRegistrations.session', 'schools']);
        $staff = $request->user('staff');
        $current = $this->currentSession();

        return Inertia::render('Staff/Students/Show', [
            'student' => [
                ...$student->only(['id', 'matric_no', 'surname', 'first_name', 'other_names', 'full_name', 'email', 'phone', 'gender', 'status', 'current_level', 'entry_level', 'entry_mode', 'residency', 'programme_id']),
                'programme' => $student->programme->display_name,
                'department' => $student->programme->department->name,
                'faculty' => $student->programme->department->faculty->name,
                'date_of_birth' => $student->date_of_birth?->format('j M Y'),
                'dob' => $student->date_of_birth?->toDateString(),
                'origin' => trim(($student->lga?->name ? $student->lga->name.', ' : '').($student->state?->name ?? '')),
                'entry_session' => $student->entrySession?->name,
                'photo_url' => $student->photo_path ? route('files.show', ['student-photo', $student->id]) : null,
                'profile' => $student->profile,
            ],
            'registrations' => $student->sessionRegistrations->sortByDesc('session.name')->values()->map(fn ($r) => [
                'session' => $r->session->name, 'level' => $r->level, 'status' => $r->status,
            ]),
            'invoices' => $student->invoices()->with(['session:id,name', 'payments.recorder:id,staff_no'])->latest()->get()->map(fn ($i) => [
                'id' => $i->id, 'reference' => $i->reference, 'purpose' => $i->purpose_label, 'session' => $i->session->name,
                'amount' => $i->amount, 'amount_paid' => $i->amount_paid, 'status' => $i->status, 'paid_at' => $i->paid_at?->format('j M Y'),
                'payments' => $i->payments->map(fn ($p) => [
                    'amount' => $p->amount, 'kind' => $p->kind, 'channel' => $p->channel, 'reference' => $p->reference,
                    'date' => $p->paid_at->format('j M Y'), 'by' => $p->recorder?->staff_no,
                ]),
            ]),
            'courseRegistrations' => CourseRegistration::query()->where('student_id', $student->id)
                ->with(['course:id,code,title,units', 'session:id,name', 'result:id,course_registration_id,total,grade'])
                ->get()
                ->groupBy(fn ($r) => $r->session->name)
                ->sortKeysDesc()
                ->map(fn ($regs, $session) => [
                    'session' => $session,
                    'session_id' => $regs->first()->session_id,
                    'semesters' => $regs->groupBy('semester')->sortKeys()->map(fn ($list, $sem) => [
                        'semester' => $sem,
                        'units' => $list->sum(fn ($r) => $r->course->units),
                        'courses' => $list->sortBy('course.code')->values()->map(fn ($r) => [
                            'code' => $r->course->code, 'title' => $r->course->title, 'units' => $r->course->units,
                            'carryover' => $r->is_carryover, 'grade' => $r->result?->grade,
                        ]),
                    ])->values(),
                ])->values(),
            'registrationLog' => CourseRegistrationLog::query()->where('student_id', $student->id)->with('course:id,code')->latest('id')->limit(30)->get()
                ->map(fn ($l) => ['code' => $l->course->code, 'action' => $l->action, 'window' => $l->window, 'at' => $l->created_at?->format('j M Y, g:i a')]),
            'overrides' => $student->overrides()->with(['session:id,name', 'granter:id,staff_no'])->latest()->get()->map(fn ($o) => [
                'id' => $o->id, 'type' => StudentOverride::TYPES[$o->type] ?? $o->type, 'session' => $o->session->name,
                'expires_at' => $o->expires_at?->format('j M Y, g:i a'), 'active' => ! $o->expires_at || $o->expires_at->isFuture(),
                'note' => $o->note, 'by' => $o->granter?->staff_no,
            ]),
            'deferments' => $student->deferments()->with('session:id,name')->get()->map(fn ($d) => [
                'session' => $d->session->name, 'sessions' => $d->sessions, 'status' => $d->status, 'reason' => $d->reason, 'comment' => $d->comment,
            ]),
            'discipline' => $student->disciplinaryActions()->get()->map(fn ($d) => [
                'offence' => $d->offence, 'action' => DisciplinaryAction::ACTIONS[$d->action] ?? $d->action, 'status' => $d->status,
                'starts_on' => $d->starts_on?->format('j M Y'), 'ends_on' => $d->ends_on?->format('j M Y'),
            ]),
            'schools' => $student->schools->map->only(['name', 'qualification', 'from_year', 'to_year']),
            'semesters' => ResultController::semestersFor($student),
            'currentSession' => $current->only(['id', 'name']),
            'sessions' => AcademicSession::query()->orderByDesc('name')->get(['id', 'name']),
            'can' => [
                'edit' => $staff->hasPermission('students.edit'),
                'delete' => $staff->hasPermission('students.delete'),
                'access' => $staff->hasPermission('students.access'),
                'payments' => $staff->hasPermission('payments.manage'),
            ],
            'canEdit' => $staff->hasPermission('students.edit'),
            'programmes' => Programme::query()->orderBy('name')->get()->map(fn (Programme $p) => ['id' => $p->id, 'name' => $p->name, 'award' => $p->award, 'levels' => $p->levelList()]),
        ]);
    }

    public function update(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'matric_no' => ['required', 'string', 'max:30', Rule::unique('students', 'matric_no')->ignore($student->id)],
            'surname' => ['required', 'string', 'max:60'],
            'first_name' => ['required', 'string', 'max:60'],
            'other_names' => ['nullable', 'string', 'max:60'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date', 'before:-12 years'],
            'email' => ['nullable', 'email', 'max:191', Rule::unique('students', 'email')->ignore($student->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', Rule::in(['active', 'deferred', 'suspended', 'withdrawn', 'graduated'])],
            'current_level' => ['required', 'integer', Rule::in(config('university.levels')), $this->levelOf($request->input('programme_id'))],
            'programme_id' => ['required', 'exists:programmes,id'],
            'residency' => ['required', Rule::in(['indigene', 'non_indigene', 'foreign'])],
            'reason' => ['required', 'string', 'max:255'],
        ], ['reason.required' => 'Record why this change is being made.']);

        $data['matric_no'] = strtoupper(trim($data['matric_no']));
        $tracked = ['matric_no', 'surname', 'first_name', 'other_names', 'gender', 'email', 'phone', 'status', 'current_level', 'programme_id', 'residency'];
        $before = $student->only($tracked);
        $student->update(collect($data)->except('reason')->all());
        $before = array_intersect_key($before, array_filter($student->getChanges(), fn ($k) => in_array($k, $tracked, true), ARRAY_FILTER_USE_KEY));
        AuditLog::record('student.updated', $student, ['before' => $before, 'after' => $student->only(array_keys($before)), 'reason' => $data['reason'], 'by' => $request->user('staff')->staff_no]);

        return back()->with('success', 'Student record updated.');
    }

    /** Move every active student of a programme from one level to another (e.g. Computer Science 100 -> 200 at the end of year one). */
    public function moveLevel(Request $request): RedirectResponse
    {
        $staff = $request->user('staff');
        $data = $request->validate([
            'programme_id' => ['required', 'exists:programmes,id'],
            'from_level' => ['required', 'integer', 'different:to_level', $this->levelOf($request->input('programme_id'))],
            'to_level' => ['required', 'integer', $this->levelOf($request->input('programme_id'))],
            'reason' => ['required', 'string', 'max:255'],
        ], ['to_level.different' => 'Choose a different level to move to.', 'from_level.different' => 'Choose a different level to move to.', 'reason.required' => 'Record why these students are moving.']);

        $programme = Programme::findOrFail($data['programme_id']);
        $depts = $this->departmentScope($staff);
        abort_unless($depts === null || in_array((int) $programme->department_id, array_map('intval', $depts), true), 403);

        $students = Student::query()->where('programme_id', $programme->id)->where('current_level', $data['from_level'])->where('status', 'active');
        $ids = $students->pluck('id')->all();
        if (! $ids) {
            return back()->with('error', "No active {$programme->display_name} students are at {$data['from_level']} level.");
        }

        Student::query()->whereIn('id', $ids)->update(['current_level' => $data['to_level']]);
        AuditLog::record('students.level_moved', $programme, [
            'from' => $data['from_level'], 'to' => $data['to_level'], 'count' => count($ids), 'student_ids' => $ids, 'reason' => $data['reason'], 'by' => $staff->staff_no,
        ]);

        return back()->with('success', count($ids).' '.$programme->display_name." student(s) moved from {$data['from_level']} to {$data['to_level']} level.");
    }

    public function resetPassword(Request $request, Student $student): RedirectResponse
    {
        // Passwords are hashed, so they can never be "retrieved"; Registry issues a one-time password instead.
        $temporary = Str::upper(Str::random(4)).random_int(1000, 9999);
        $student->update(['password' => $temporary]);
        AuditLog::record('student.password_reset', $student);

        return back()->with('success', "Temporary password for {$student->matric_no}: {$temporary}. Give it to the student in person; they should change it after signing in.");
    }

    /** "Add Student": one student, typed in by Registry or ICT. */
    public function store(Request $request, MatricNumberGenerator $matric): RedirectResponse
    {
        $data = $request->validate($this->studentRules($request->input('programme_id')));
        $temporary = $this->temporaryPassword();
        $student = DB::transaction(function () use ($data, $matric, $temporary) {
            $programme = Programme::with('department')->findOrFail($data['programme_id']);
            $entry = AcademicSession::findOrFail($data['entry_session_id']);
            $data['matric_no'] = filled($data['matric_no'] ?? null) ? strtoupper(trim($data['matric_no'])) : $matric->next($programme, $entry);
            $data['email'] = filled($data['email'] ?? null) ? strtolower($data['email']) : null;

            return Student::create([...$data, 'password' => $temporary, 'status' => 'active']);
        });
        StudentProfile::firstOrCreate(['student_id' => $student->id]);
        AuditLog::record('student.created', $student);

        return redirect()->route('staff.students.show', $student)->with('success', "Student {$student->matric_no} added. Temporary password: {$temporary}");
    }

    /** "Upload Students": a CSV of many students. Rows with problems are reported and skipped. */
    public function upload(Request $request, MatricNumberGenerator $matric): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), fgetcsv($handle) ?: []);
        $programmes = Programme::with('department')->get()->keyBy(fn ($p) => strtoupper($p->code));
        $sessions = AcademicSession::pluck('id', 'name');
        $states = \App\Models\State::pluck('id', 'name')->mapWithKeys(fn ($id, $n) => [strtolower($n) => $id]);

        $created = [];
        $errors = [];
        $line = 1;

        while (($cols = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($cols, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $row = [];
            foreach ($header as $i => $column) {
                $row[$column] = trim((string) ($cols[$i] ?? ''));
            }

            $input = [
                'matric_no' => $row['matric_no'] ?? null,
                'surname' => $row['surname'] ?? null,
                'first_name' => $row['first_name'] ?? null,
                'other_names' => $row['other_names'] ?? null,
                'gender' => strtolower($row['gender'] ?? '') ?: null,
                'date_of_birth' => ($row['date_of_birth'] ?? '') ?: null,
                'email' => strtolower($row['email'] ?? '') ?: null,
                'phone' => ($row['phone'] ?? '') ?: null,
                'programme_id' => $programmes[strtoupper($row['programme_code'] ?? '')]->id ?? null,
                'entry_session_id' => $sessions[$row['entry_session'] ?? ''] ?? null,
                'entry_level' => (int) ($row['entry_level'] ?? 0) ?: ($programmes[strtoupper($row['programme_code'] ?? '')] ?? null)?->entryLevel(strtoupper($row['entry_mode'] ?? '')) ?? 100,
                'current_level' => (int) ($row['current_level'] ?? $row['entry_level'] ?? 0) ?: ($programmes[strtoupper($row['programme_code'] ?? '')] ?? null)?->entryLevel(strtoupper($row['entry_mode'] ?? '')) ?? 100,
                'entry_mode' => strtoupper($row['entry_mode'] ?? 'UTME') ?: 'UTME',
                'residency' => strtolower($row['residency'] ?? 'indigene') ?: 'indigene',
                'state_id' => $states[strtolower($row['state'] ?? '')] ?? null,
            ];

            $v = Validator::make($input, $this->studentRules($input['programme_id']), [
                'programme_id.required' => 'unknown programme_code',
                'entry_session_id.required' => 'unknown entry_session (use e.g. 2025/2026)',
            ]);
            if ($v->fails()) {
                $errors[] = "Line {$line}: ".implode('; ', $v->errors()->all());

                continue;
            }

            $data = $v->validated();
            $temporary = $this->temporaryPassword();
            $student = DB::transaction(function () use ($data, $matric, $temporary) {
                $programme = Programme::with('department')->find($data['programme_id']);
                $data['matric_no'] = filled($data['matric_no'] ?? null) ? strtoupper($data['matric_no']) : $matric->next($programme, AcademicSession::find($data['entry_session_id']));

                return Student::create([...$data, 'password' => $temporary, 'status' => 'active']);
            });
            StudentProfile::firstOrCreate(['student_id' => $student->id]);
            $created[] = ['matric_no' => $student->matric_no, 'name' => $student->full_name, 'password' => $temporary];
        }
        fclose($handle);

        AuditLog::record('student.uploaded', null, ['created' => count($created), 'errors' => count($errors)]);

        return back()
            ->with('success', count($created).' students added.'.($errors ? ' '.count($errors).' rows skipped; see the list below.' : ''))
            ->with('import', ['created' => $created, 'errors' => array_slice($errors, 0, 200)]);
    }

    public function template()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['matric_no', 'surname', 'first_name', 'other_names', 'gender', 'date_of_birth', 'email', 'phone', 'programme_code', 'entry_session', 'entry_level', 'current_level', 'entry_mode', 'residency', 'state']);
            fputcsv($out, ['', 'Bello', 'Aisha', 'Hauwa', 'female', '2006-04-12', 'aisha.bello@example.com', '08031234567', 'CSC', AcademicSession::current()?->name ?? '2025/2026', '100', '100', 'UTME', 'indigene', 'Kaduna']);
            fclose($out);
        }, 'students-template.csv', ['Content-Type' => 'text/csv']);
    }

    /** "Delete Student": only for records created by mistake. Anyone with payments or results must be withdrawn instead. */
    public function destroy(Request $request, Student $student): RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'in:'.$student->matric_no]], ['confirm.in' => 'Type the matric number exactly to confirm.']);

        if ($student->invoices()->where('amount_paid', '>', 0)->exists() || $student->results()->exists()) {
            return back()->with('error', 'This student has payments or results, so the record cannot be deleted. Set their status to withdrawn instead.');
        }

        AuditLog::record('student.deleted', null, ['matric_no' => $student->matric_no, 'name' => $student->full_name, 'by' => $request->user('staff')->staff_no]);
        $student->delete();

        return redirect()->route('staff.students')->with('success', 'Student record deleted.');
    }

    /** "Reset Course Registration": clears a semester's registration so the student can register again. */
    public function resetRegistration(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'session_id' => ['required', 'exists:academic_sessions,id'],
            'semester' => ['nullable', 'in:1,2'],
        ]);

        $regs = CourseRegistration::query()->where('student_id', $student->id)->where('session_id', $data['session_id'])
            ->when($data['semester'] ?? null, fn ($q, $s) => $q->where('semester', $s))
            ->doesntHave('result')->get();

        foreach ($regs as $reg) {
            CourseRegistrationLog::create(['student_id' => $student->id, 'course_id' => $reg->course_id, 'session_id' => $reg->session_id, 'action' => 'reset', 'window' => 'staff', 'staff_id' => $request->user('staff')->id]);
            $reg->delete();
        }
        AuditLog::record('student.registration_reset', $student, $data + ['removed' => $regs->count()]);

        return back()->with('success', "Removed {$regs->count()} course registrations. Courses that already have scores were kept.");
    }

    /**
     * "Enable Fees Payment", "Open Portal for One Student" and "Enable Returning Student".
     * Overrides apply to one session and can expire.
     */
    public function grantAccess(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['fees', 'registration', 'returning'])],
            'session_id' => ['required', 'exists:academic_sessions,id'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'note' => ['required', 'string', 'max:255'],
        ], ['note.required' => 'Record why access is being granted.']);

        if ($data['type'] === 'returning') {
            // Returning after deferment or suspension: reactivate and allow fees and registration.
            $student->update(['status' => 'active']);
            foreach (['fees', 'registration'] as $type) {
                StudentOverride::updateOrCreate(
                    ['student_id' => $student->id, 'session_id' => $data['session_id'], 'type' => $type],
                    ['expires_at' => $data['expires_at'] ?? null, 'note' => 'Returning student: '.$data['note'], 'granted_by' => $request->user('staff')->id]
                );
            }
            $student->deferments()->where('status', 'approved')->update(['status' => 'ended']);
        } else {
            StudentOverride::updateOrCreate(
                ['student_id' => $student->id, 'session_id' => $data['session_id'], 'type' => $data['type']],
                ['expires_at' => $data['expires_at'] ?? null, 'note' => $data['note'], 'granted_by' => $request->user('staff')->id]
            );
        }
        AuditLog::record("student.access.{$data['type']}", $student, $data);

        return back()->with('success', match ($data['type']) {
            'fees' => 'The student can now pay school fees for that session.',
            'registration' => 'Course registration is open for this student'.(isset($data['expires_at']) ? ' until '.\Illuminate\Support\Carbon::parse($data['expires_at'])->format('j M Y, g:i a') : '').'.',
            'returning' => 'Student reactivated. They can pay fees and register courses.',
        });
    }

    public function revokeAccess(Request $request, StudentOverride $override): RedirectResponse
    {
        AuditLog::record('student.access.revoked', $override->student, ['type' => $override->type]);
        $override->delete();

        return back()->with('success', 'Access removed.');
    }

    /** Validation rule: the level must be one the programme has (Setup > Programmes). */
    private function levelOf(mixed $programmeId): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($programmeId) {
            $programme = $programmeId ? Programme::find($programmeId) : null;
            if ($programme && ! $programme->hasLevel((int) $value)) {
                $fail("{$programme->display_name} has these levels only: ".implode(', ', $programme->levelList()).'.');
            }
        };
    }

    private function studentRules(mixed $programmeId = null): array
    {
        return [
            'matric_no' => ['nullable', 'string', 'max:30', 'unique:students,matric_no'],
            'surname' => ['required', 'string', 'max:60'],
            'first_name' => ['required', 'string', 'max:60'],
            'other_names' => ['nullable', 'string', 'max:60'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'date_of_birth' => ['nullable', 'date', 'before:-12 years'],
            'email' => ['nullable', 'email', 'max:191', 'unique:students,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'programme_id' => ['required', 'exists:programmes,id'],
            'entry_session_id' => ['required', 'exists:academic_sessions,id'],
            'entry_level' => ['required', 'integer', Rule::in(config('university.levels')), $this->levelOf($programmeId)],
            'current_level' => ['required', 'integer', Rule::in(config('university.levels')), $this->levelOf($programmeId)],
            'entry_mode' => ['required', Rule::in(['UTME', 'DE', 'PG', 'DIPLOMA', 'CCE', 'REMEDIAL', 'TRANSFER'])],
            'residency' => ['required', Rule::in(['indigene', 'non_indigene', 'foreign'])],
            'state_id' => ['nullable', 'exists:states,id'],
        ];
    }

    private function temporaryPassword(): string
    {
        return Str::upper(Str::random(4)).random_int(1000, 9999);
    }

    private function authoriseScope(Request $request, Student $student): void
    {
        $depts = $this->departmentScope($request->user('staff'), ['registry', 'admissions', 'bursary', 'hr', 'exams_officer', 'ict', 'student_affairs']);
        if ($depts !== null) {
            abort_unless(in_array((int) $student->programme->department_id, array_map('intval', $depts), true), 403);
        }
    }
}
