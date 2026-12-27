<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\ScopesToStaffUnit;
use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\AuditLog;
use App\Models\Programme;
use App\Models\Staff;
use App\Services\AdmissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdmissionController extends Controller
{
    use ScopesToStaffUnit;

    public function __construct(private AdmissionService $admissions)
    {
    }

    public function index(Request $request): Response
    {
        $staff = $request->user('staff');
        $session = $this->currentSession();
        $depts = $this->departmentScope($staff);
        $mine = $this->admissions->stagesFor($staff);
        $status = $request->query('status', $mine ? 'mine' : 'pending');

        $base = fn () => Applicant::query()
            ->where('session_id', $session->id)
            ->when($depts !== null, fn ($q) => $q->whereHas('programme', fn ($p) => $p->whereIn('department_id', $depts)));

        $query = $base()
            ->with(['programme:id,name,award,department_id', 'reviews:id,applicant_id,stage,decision'])
            ->when($request->query('programme'), fn ($q, $token) => $q->where('programme_id', \App\Support\RouteTokens::programmeId((string) $token)))
            ->when($request->query('search'), fn ($q, $s) => $q->where(fn ($w) => $w
                ->where('surname', 'like', "%{$s}%")->orWhere('first_name', 'like', "%{$s}%")
                ->orWhere('application_no', 'like', "%{$s}%")->orWhere('jamb_no', 'like', "%{$s}%")))
            ->when(match ($status) {
                'pending', 'mine' => ['submitted', 'under_review'],
                'admitted' => ['admitted', 'accepted'],
                'not_admitted' => ['not_admitted'],
                'draft' => ['draft'],
                default => null,
            }, fn ($q, $statuses) => $q->whereIn('status', $statuses))
            ->orderByDesc('aggregate')
            ->orderBy('submitted_at');

        $waitingForMe = fn (Applicant $a) => (bool) array_intersect($this->admissions->openStages($a), $mine);
        $row = fn (Applicant $a) => [
            'id' => $a->id,
            'application_no' => $a->application_no,
            'name' => $a->full_name,
            'entry_mode' => $a->entry_mode,
            'programme' => $a->programme?->display_name,
            'jamb_score' => $a->jamb_score,
            'aggregate' => $a->aggregate,
            'status' => $a->status,
            'stage' => $this->admissions->pendingStage($a),
            'open' => $this->admissions->openStages($a),
            'for_me' => array_values(array_intersect($this->admissions->openStages($a), $mine)),
        ];

        if ($status === 'mine') {
            // "Waiting for me" depends on each application's checks, so it is filtered here rather than in SQL.
            $rows = $query->get()->filter($waitingForMe)->values();
            $page = max(1, (int) $request->query('page', 1));
            $applicants = (new \Illuminate\Pagination\LengthAwarePaginator($rows->forPage($page, 25)->values()->map($row), $rows->count(), 25, $page, [
                'path' => $request->url(), 'query' => $request->query(),
            ]));
        } else {
            $applicants = $query->paginate(25)->withQueryString()->through($row);
        }

        $counts = $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $mineCount = $mine ? $base()->whereIn('status', ['submitted', 'under_review'])->with('reviews:id,applicant_id,stage,decision')->get()->filter($waitingForMe)->count() : 0;

        return Inertia::render('Staff/Admissions/Index', [
            'applicants' => $applicants,
            'counts' => [
                'mine' => $mineCount,
                'pending' => ($counts['submitted'] ?? 0) + ($counts['under_review'] ?? 0),
                'admitted' => ($counts['admitted'] ?? 0) + ($counts['accepted'] ?? 0),
                'not_admitted' => $counts['not_admitted'] ?? 0,
                'draft' => $counts['draft'] ?? 0,
            ],
            'filters' => ['status' => $status, 'search' => $request->query('search'), 'programme' => $request->query('programme')],
            'programmes' => Programme::query()->when($depts !== null, fn ($q) => $q->whereIn('department_id', $depts))->orderBy('name')->get(['id', 'code', 'name', 'award']),
            'stages' => collect($this->admissions->stages())->map(fn ($stage) => $stage['label']),
            'myStages' => $mine,
        ]);
    }

    public function show(Request $request, Applicant $applicant): Response
    {
        $staff = $request->user('staff');
        $this->authoriseScope($staff, $applicant);
        $applicant->load(['programme.department.faculty', 'admittedProgramme', 'state', 'lga', 'olevels', 'alevels', 'referees', 'documents', 'reviews.staff:id,title,surname,first_name', 'session']);

        $stages = $this->admissions->stages();
        $decisions = $this->admissions->decisions($applicant);
        $open = $this->admissions->openStages($applicant);
        $mine = $this->admissions->stagesFor($staff);
        $whole = $this->admissions->seesWholeApplication($staff);
        $seesOlevels = $whole || collect($mine)->contains(fn ($key) => ! empty($stages[$key]['olevels']));
        $seesAlevels = $whole || collect($mine)->contains(fn ($key) => ! empty($stages[$key]['alevels']));
        $seesReferees = $whole || collect($mine)->contains(fn ($key) => ! empty($stages[$key]['referees']));
        $sections = $applicant->sections();
        $latest = $applicant->reviews->sortBy('id')->groupBy('stage')->map->last();
        $legacy = $latest->get('documents');

        $documents = $applicant->documents
            ->filter(fn ($d) => $this->admissions->canSeeDocument($staff, $d->type))
            ->map(fn ($d) => [
                'label' => $applicant->documentTypes()[$d->type] ?? $d->type,
                'name' => $d->original_name,
                'url' => route('files.show', ['applicant-document', $d->id]),
                'check' => $this->admissions->stageForDocument($d->type),
            ])->values();

        $checks = collect($stages)->map(function ($stage, $key) use ($decisions, $open, $mine, $latest, $legacy, $applicant, $sections) {
            $review = $latest->get($key) ?? (in_array($key, AdmissionService::DOCUMENT_CHECKS, true) ? $legacy : null);

            return [
                'key' => $key,
                'label' => $stage['label'],
                'decision' => $decisions[$key],
                'comment' => $review?->comment,
                'by' => $review ? trim(($review->staff->title ?? '').' '.$review->staff->full_name) : null,
                'at' => $review?->created_at->format('j M Y'),
                'open' => in_array($key, $open, true),
                'mine' => in_array($key, $mine, true),
                'waiting_on' => collect($stage['after'] ?? [])->reject(fn ($k) => ($decisions[$k] ?? null) === 'approved')->map(fn ($k) => config("university.screening_stages.{$k}.label"))->values(),
                'covers' => collect($stage['documents'] ?? [])->filter(fn ($t) => array_key_exists($t, $applicant->documentTypes()))
                    ->map(fn ($t) => $applicant->documentTypes()[$t])->values()
                    ->when(! empty($stage['olevels']), fn ($c) => $c->prepend("O'level results"))
                    ->when(! empty($stage['alevels']) && $sections['alevels']['mode'] !== 'off', fn ($c) => $c->prepend('A-level results'))
                    ->when(! empty($stage['referees']) && $sections['referees']['mode'] !== 'off', fn ($c) => $c->push('Referees'))
                    ->when(! empty($stage['photo']), fn ($c) => $c->prepend('Passport photo and personal details')),
            ];
        })->values();

        return Inertia::render('Staff/Admissions/Show', [
            'applicant' => [
                ...$applicant->only(['id', 'application_no', 'jamb_no', 'entry_mode', 'full_name', 'email', 'phone', 'gender', 'address', 'status', 'jamb_score', 'putme_score', 'aggregate']),
                'date_of_birth' => $applicant->date_of_birth?->format('j M Y'),
                'origin' => trim(($applicant->lga?->name ? $applicant->lga->name.', ' : '').($applicant->state?->name ?? '')),
                'guardian' => $applicant->guardian_name ? ['name' => $applicant->guardian_name, 'relationship' => $applicant->guardian_relationship, 'occupation' => $applicant->guardian_occupation, 'phone' => $applicant->guardian_phone, 'email' => $applicant->guardian_email, 'address' => $applicant->guardian_address] : null,
                'next_of_kin' => $applicant->nok_name ? ['name' => $applicant->nok_name, 'relationship' => $applicant->nok_relationship, 'phone' => $applicant->nok_phone, 'address' => $applicant->nok_address] : null,
                'nationality' => $applicant->nationality,
                'country_of_residence' => $applicant->country_of_residence,
                'programme' => $applicant->programme?->display_name,
                'programme_id' => $applicant->programme_id,
                'department' => $applicant->programme?->department?->name,
                'admitted_programme' => $applicant->admittedProgramme?->display_name,
                'submitted_at' => $applicant->submitted_at?->format('j M Y'),
                'photo_url' => $applicant->photo_path ? route('files.show', ['applicant-photo', $applicant->id]) : null,
                'application_fee_paid' => $applicant->hasPaid('application'),
            ],
            'olevels' => $seesOlevels ? $applicant->olevels->groupBy('sitting')->map(fn ($rows) => [
                'exam' => $rows->first()->exam_type.' '.$rows->first()->exam_year,
                'exam_number' => $rows->first()->exam_number,
                'centre_name' => $rows->first()->centre_name,
                'centre_number' => $rows->first()->centre_number,
                'results' => $rows->map->only(['subject', 'grade'])->values(),
            ])->values() : null,
            'alevels' => $seesAlevels && $sections['alevels']['mode'] !== 'off' ? $applicant->alevels->groupBy('sitting')->map(fn ($rows) => [
                'exam' => $rows->first()->exam_type.' '.$rows->first()->exam_year,
                'exam_number' => $rows->first()->exam_number,
                'results' => $rows->map->only(['subject', 'grade'])->values(),
            ])->values() : null,
            'referees' => $seesReferees && $sections['referees']['mode'] !== 'off'
                ? $applicant->referees->map->only(['name', 'occupation', 'organisation', 'email', 'phone', 'relationship'])->values() : null,
            'documents' => $documents,
            'wholeApplication' => $whole,
            'checks' => $checks,
            'reviews' => $applicant->reviews->sortByDesc('id')->values()->map(fn ($r) => [
                'stage' => config("university.screening_stages.{$r->stage}.label", $r->stage === 'documents' ? 'Document verification' : $r->stage),
                'decision' => $r->decision,
                'comment' => $r->comment,
                'by' => trim(($r->staff->title ?? '').' '.$r->staff->full_name),
                'at' => $r->created_at->format('j M Y, g:i a'),
            ]),
            'canEditRecord' => $staff->hasPermission('admissions.edit_record'),
            'canReleasePhoto' => $staff->hasPermission('admissions.release_photo'),
            'record' => $applicant->only(['surname', 'first_name', 'other_names', 'email', 'phone', 'jamb_no', 'jamb_score', 'programme_id']),
            'allProgrammes' => Programme::query()->orderBy('name')->get(['id', 'name', 'award']),
            'programmes' => in_array('admissions', $open, true) && in_array('admissions', $mine, true)
                ? Programme::query()->where('is_active', true)->where('level_type', $applicant->entry_mode === 'PG' ? 'PG' : 'UG')->orderBy('name')->get(['id', 'name', 'award'])
                : [],
        ]);
    }

    /** Records a decision on one check. Without a "stage", the first open check this member can decide is used. */
    public function review(Request $request, Applicant $applicant): RedirectResponse
    {
        $staff = $request->user('staff');
        $this->authoriseScope($staff, $applicant);
        $applicant->load('reviews');

        $open = $this->admissions->openStages($applicant);
        abort_unless($open, 422, 'This application is not waiting for screening.');
        $mine = $this->admissions->stagesFor($staff);
        $stage = $request->input('stage') ?: collect($open)->first(fn ($key) => in_array($key, $mine, true));

        abort_unless($stage && array_key_exists($stage, $this->admissions->stages()), 403, 'You do not have access to any check that is open on this application.');
        abort_unless(in_array($stage, $mine, true), 403, 'You do not have access to this check.');
        abort_unless(in_array($stage, $open, true), 422, 'This check is not open: it is already approved or waits for an earlier check.');

        $data = $request->validate([
            'stage' => ['nullable', 'string'],
            'decision' => ['required', Rule::in(['approved', 'rejected', 'query'])],
            'comment' => ['nullable', 'string', 'max:1000', 'required_unless:decision,approved'],
            'programme_id' => ['nullable', Rule::exists('programmes', 'id')],
        ], ['comment.required_unless' => 'Explain the decision so the applicant knows what to do.']);

        // Admission is only given once every document check is approved, even when the decision opened early after a refusal.
        $decisions = $this->admissions->decisions($applicant);
        if ($stage === 'admissions' && $data['decision'] === 'approved'
            && collect(config('university.screening_stages.admissions.after', []))->contains(fn ($k) => ($decisions[$k] ?? null) !== 'approved')) {
            return back()->with('error', "Admission can only be given after the O'level, A-level and other-upload checks are all approved.");
        }

        $this->admissions->review($applicant, $staff, $stage, $data['decision'], $data['comment'] ?? null, $data['programme_id'] ?? null);

        $label = config("university.screening_stages.{$stage}.label");
        $message = match (true) {
            $stage === 'admissions' && $data['decision'] === 'approved' => "{$applicant->full_name} has been offered admission.",
            $data['decision'] === 'approved' => "{$label} approved.",
            default => "{$label}: decision recorded.",
        };

        // Move on to the next application waiting for this member, if any.
        $next = Applicant::query()->where('session_id', $applicant->session_id)->whereIn('status', ['submitted', 'under_review'])
            ->where('id', '!=', $applicant->id)->with('reviews')->orderByDesc('aggregate')->get()
            ->first(fn (Applicant $a) => (bool) array_intersect($this->admissions->openStages($a), $mine) && $this->inScope($staff, $a));

        return $next
            ? redirect()->route('staff.admissions.show', $next)->with('success', $message.' Showing the next application waiting for you.')
            : redirect()->route('staff.admissions')->with('success', $message);
    }

    public function updateRecord(Request $request, Applicant $applicant): RedirectResponse
    {
        $data = $request->validate([
            'surname' => ['required', 'string', 'max:60'],
            'first_name' => ['required', 'string', 'max:60'],
            'other_names' => ['nullable', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:191', Rule::unique('applicants', 'email')->ignore($applicant->id)],
            'phone' => ['required', 'string', 'max:20'],
            'jamb_no' => ['nullable', 'string', 'max:20', Rule::unique('applicants', 'jamb_no')->ignore($applicant->id)],
            'jamb_score' => ['nullable', 'integer', 'between:0,400'],
            'programme_id' => ['nullable', Rule::exists('programmes', 'id')],
            'reopen' => ['boolean'],
            'reason' => ['required', 'string', 'max:255'],
        ], ['reason.required' => 'Record why this change is being made.']);

        $before = $applicant->only(['surname', 'first_name', 'other_names', 'email', 'phone', 'jamb_no', 'jamb_score', 'programme_id', 'status']);
        $changes = collect($data)->except(['reopen', 'reason'])->all();
        $changes['email'] = strtolower($changes['email']);
        $changes['jamb_no'] = filled($changes['jamb_no'] ?? null) ? strtoupper($changes['jamb_no']) : null;

        // Re-opening lets the applicant fix their own form; only before an admission decision.
        if (! empty($data['reopen']) && in_array($applicant->status, ['submitted', 'under_review'], true)) {
            $changes['status'] = 'draft';
            $changes['submitted_at'] = null;
        }

        $applicant->update($changes);
        AuditLog::record('applicant.record_updated', $applicant, ['before' => $before, 'after' => $applicant->only(array_keys($before)), 'reason' => $data['reason']]);

        return back()->with('success', ! empty($changes['status']) ? 'Record updated and the form re-opened for the applicant.' : 'Applicant record updated.');
    }

    /**
     * Applicants cannot replace their passport photo once uploaded. If it must change,
     * the admissions office or ICT removes it here so the applicant can upload a new one.
     */
    public function releasePhoto(Request $request, Applicant $applicant): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Record why the photo is being released.']);
        abort_unless($applicant->photo_path, 422, 'This applicant has no photo to release.');

        Storage::disk('local')->delete($applicant->photo_path);
        $applicant->update(['photo_path' => null]);
        AuditLog::record('applicant.photo_released', $applicant, ['reason' => $data['reason']]);

        return back()->with('success', 'Photo removed. The applicant can now upload a new passport photograph'.($applicant->status === 'draft' ? '.' : ' once the form is re-opened.'));
    }

    public function resetPassword(Applicant $applicant): RedirectResponse
    {
        $temporary = Str::upper(Str::random(4)).random_int(1000, 9999);
        $applicant->update(['password' => $temporary]);
        AuditLog::record('applicant.password_reset', $applicant);

        return back()->with('success', "Temporary password for {$applicant->application_no}: {$temporary}. Give it to the applicant; they should change it after signing in.");
    }

    private function inScope(Staff $staff, Applicant $applicant): bool
    {
        $depts = $this->departmentScope($staff);

        return $depts === null || ($applicant->programme && in_array((int) $applicant->programme->department_id, array_map('intval', $depts), true));
    }

    private function authoriseScope(Staff $staff, Applicant $applicant): void
    {
        abort_unless($this->inScope($staff, $applicant), 403);
    }
}
