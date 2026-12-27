<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\CourseRegistration;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Invoice;
use App\Models\Programme;
use App\Models\State;
use App\Models\Student;
use App\Reports\ReportCatalog;
use App\Services\DocumentVerifier;
use App\Support\RouteTokens;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The old portal's Reports menu: general, statistics, course registration and payment reports, plus bulk exam cards. */
class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $staff = $request->user('staff');

        return Inertia::render('Staff/Reports/Index', [
            'groups' => collect(ReportCatalog::all())
                ->filter(fn ($r) => $staff->hasPermission($r['permission']))
                ->map(fn ($r, $key) => ['key' => $key, 'title' => $r['title'], 'description' => $r['description'], 'group' => $r['group']])
                ->groupBy('group')
                ->map(fn ($list, $group) => ['group' => $group, 'reports' => $list->values()])
                ->values(),
            'canBulkCards' => $staff->hasPermission('exam_cards.print'),
            'programmes' => Programme::orderBy('name')->get(['id', 'code', 'name', 'award'])->map(fn ($p) => ['id' => $p->code, 'name' => $p->display_name]),
        ]);
    }

    public function show(Request $request, string $report): Response
    {
        $def = $this->authorised($request, $report);
        $filters = $this->filters($request, $def['filters']);
        $result = ReportCatalog::run($report, $this->resolvedFilters($filters), 500);

        return Inertia::render('Staff/Reports/Show', [
            'reportKey' => $report,
            'title' => $def['title'],
            'description' => $def['description'],
            'filterKeys' => $def['filters'],
            'filters' => $filters,
            'options' => $this->options($def['filters']),
            'columns' => $result['columns'],
            'rows' => collect($result['rows'])->take(500)->values(),
            'total' => $result['total'],
        ]);
    }

    public function export(Request $request, string $report): StreamedResponse
    {
        $def = $this->authorised($request, $report);
        $result = ReportCatalog::run($report, $this->resolvedFilters($this->filters($request, $def['filters'])));
        $name = str_replace('.', '-', $report).'-'.now()->format('Ymd-His').'.csv';

        @set_time_limit(0);

        return response()->streamDownload(function () use ($result) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // so Excel opens names with accents correctly
            fputcsv($out, array_map(fn ($c) => $c[1], $result['columns']));
            foreach ($result['rows'] as $i => $row) {
                fputcsv($out, array_values($row));
                if ($i % 2000 === 0) {
                    flush(); // send as we go: big exports start downloading at once
                }
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** "Generate CCE Exam Cards": printable exam cards for a whole class at once. */
    public function examCards(Request $request): Response
    {
        abort_unless($request->user('staff')->hasPermission('exam_cards.print'), 403);
        $data = $request->validate([
            'programme' => ['required', 'string'],
            'level' => ['required', 'integer'],
            'semester' => ['nullable', 'in:1,2'],
            'session' => ['nullable', 'string'],
            'paid_only' => ['nullable', 'boolean'],
        ]);
        $programme = RouteTokens::findProgramme($data['programme']);
        $session = isset($data['session']) && $data['session'] !== '' ? RouteTokens::findSession($data['session']) : $this->currentSession();
        $semester = (int) ($data['semester'] ?? $session->current_semester);

        $students = Student::query()->where('programme_id', $programme->id)->where('current_level', $data['level'])->where('status', 'active')
            ->with('programme.department.faculty')->orderBy('matric_no')->get()
            ->filter(fn ($s) => empty($data['paid_only']) || $s->hasPaidFeesFor($session, $semester));

        $regs = CourseRegistration::query()->where('session_id', $session->id)->where('semester', $semester)
            ->whereIn('student_id', $students->pluck('id'))->with('course:id,code,title,units')->get()->groupBy('student_id');

        return Inertia::render('Staff/Reports/ExamCards', [
            'session' => $session->name,
            'semester' => $semester,
            'cards' => $students->filter(fn ($s) => isset($regs[$s->id]))->values()->map(fn ($s) => [
                'name' => $s->full_name, 'matric_no' => $s->matric_no, 'level' => $s->current_level,
                'programme' => $s->programme->display_name, 'department' => $s->programme->department->name, 'faculty' => $s->programme->department->faculty->name,
                'photo_url' => $s->photo_path ? route('files.show', ['student-photo', $s->id]) : null,
                'verifyUrl' => DocumentVerifier::url('exam_card', $s->id.'-'.$session->id),
                'courses' => $regs[$s->id]->sortBy('course.code')->values()->map(fn ($r) => ['code' => $r->course->code, 'title' => $r->course->title, 'units' => $r->course->units]),
            ]),
        ]);
    }

    private function authorised(Request $request, string $report): array
    {
        $def = ReportCatalog::all()[$report] ?? abort(404);
        abort_unless($request->user('staff')->hasPermission($def['permission']), 403);

        return $def;
    }

    private function filters(Request $request, array $keys): array
    {
        $values = [];
        foreach ($keys as $k) {
            $v = $request->query($k);
            if ($v !== null && $v !== '') {
                $values[$k] = is_string($v) ? trim($v) : $v;
            }
        }
        if (in_array('session', $keys, true) && empty($values['session'])) {
            $values['session'] = RouteTokens::sessionKey($this->currentSession());
        }

        return $values;
    }

    /** Turn codes and session names back into ids for the report queries. */
    private function resolvedFilters(array $filters): array
    {
        foreach (['faculty' => 'facultyId', 'department' => 'departmentId', 'programme' => 'programmeId', 'state' => 'stateId'] as $key => $method) {
            if (! empty($filters[$key])) {
                $filters[$key] = RouteTokens::{$method}((string) $filters[$key]);
            }
        }
        if (! empty($filters['session'])) {
            $filters['session'] = RouteTokens::findSession((string) $filters['session'])->id;
        }

        return $filters;
    }

    private function options(array $keys): array
    {
        $opt = fn (string $k) => in_array($k, $keys, true);

        return array_filter([
            'faculty' => $opt('faculty') ? Faculty::orderBy('name')->get(['code', 'name'])->map(fn ($f) => ['id' => $f->code, 'name' => $f->name]) : null,
            'department' => $opt('department') ? Department::orderBy('name')->get(['code', 'name'])->map(fn ($d) => ['id' => $d->code, 'name' => $d->name]) : null,
            'programme' => $opt('programme') ? Programme::orderBy('name')->get(['code', 'name', 'award'])->map(fn ($p) => ['id' => $p->code, 'name' => $p->display_name]) : null,
            'state' => $opt('state') ? State::orderBy('name')->get(['name'])->map(fn ($s) => ['id' => Str::slug($s->name), 'name' => $s->name]) : null,
            'session' => $opt('session') ? AcademicSession::orderByDesc('name')->get(['name'])->map(fn ($s) => ['id' => RouteTokens::sessionKey($s), 'name' => $s->name]) : null,
            'purpose' => $opt('purpose') ? collect(Invoice::PURPOSES)->map(fn ($l, $k) => ['id' => $k, 'name' => $l])->values() : null,
            'invoice_status' => $opt('invoice_status') ? collect(Invoice::STATUSES)->map(fn ($l, $k) => ['id' => $k, 'name' => $l])->values() : null,
        ]);
    }
}
