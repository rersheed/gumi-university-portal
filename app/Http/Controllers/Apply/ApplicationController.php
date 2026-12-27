<?php

namespace App\Http\Controllers\Apply;

use App\Http\Controllers\Controller;
use App\Models\AdmissionOffering;
use App\Models\Applicant;
use App\Models\ApplicantOlevel;
use App\Models\AuditLog;
use App\Models\Lga;
use App\Models\Programme;
use App\Models\State;
use App\Services\AdmissionService;
use App\Services\FeeResolver;
use App\Services\InvoiceService;
use App\Support\Countries;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ApplicationController extends Controller
{
    public function __construct(private AdmissionService $admissions)
    {
    }

    private function applicant(Request $request): Applicant
    {
        return $request->user('applicant');
    }

    private function ensureEditable(Applicant $applicant): void
    {
        abort_unless($applicant->status === 'draft', 403, 'Your application has been submitted and can no longer be changed.');
    }

    /** Programmes this applicant may choose: those opened for their school this session. */
    private function selectableProgrammes(Applicant $applicant)
    {
        $school = $applicant->school;
        if ($school) {
            $recorded = AdmissionOffering::query()
                ->where('admission_school_id', $school->id)
                ->where('session_id', $applicant->session_id);
            if ((clone $recorded)->exists()) {
                return Programme::query()->where('is_active', true)->whereIn(
                    'id',
                    (clone $recorded)->where('is_open', true)->select('programme_id'),
                );
            }
        }

        return Programme::query()
            ->where('is_active', true)
            ->where('level_type', $applicant->entry_mode === 'PG' ? 'PG' : 'UG');
    }

    public function dashboard(Request $request): Response
    {
        $applicant = $this->applicant($request)->load(['programme.department.faculty', 'admittedProgramme', 'reviews', 'session', 'invoices']);

        $latest = $applicant->reviews->sortBy('id')->groupBy('stage')->map->last();
        $stages = collect(config('university.screening_stages'))->map(function ($stage, $key) use ($latest) {
            $review = $latest->get($key) ?? (in_array($key, \App\Services\AdmissionService::DOCUMENT_CHECKS, true) ? $latest->get('documents') : null);

            return [
                'key' => $key,
                'label' => $stage['label'],
                'decision' => $review?->decision,
                'comment' => $review?->decision === 'approved' ? null : $review?->comment,
                'at' => $review?->created_at?->toDateString(),
            ];
        })->values();

        return Inertia::render('Apply/Dashboard', [
            'applicant' => $applicant->only([
                'id', 'application_no', 'entry_mode', 'jamb_no', 'full_name', 'email', 'phone', 'status',
                'submitted_at', 'admitted_at', 'jamb_score', 'putme_score',
            ]) + [
                'programme' => $applicant->programme?->display_name,
                'admitted_programme' => $applicant->admittedProgramme?->display_name,
                'session' => $applicant->session->name,
                'photo_url' => $applicant->photo_path ? route('files.show', ['applicant-photo', $applicant->id]) : null,
            ],
            'missing' => $applicant->status === 'draft' ? $applicant->missingItems() : [],
            'paid' => [
                'application' => $applicant->hasPaid('application'),
                'acceptance' => $applicant->hasPaid('acceptance'),
            ],
            'invoices' => $applicant->invoices->sortByDesc('created_at')->values()->map->only(['reference', 'purpose_label', 'amount', 'status', 'paid_at']),
            'stages' => $stages,
            'acceptanceDue' => in_array($applicant->status, ['admitted', 'accepted'], true) && $this->admissions->acceptanceOutstanding($applicant),
            'deadline' => $applicant->status === 'draft' ? $this->deadline($applicant) : null,
            'student' => $applicant->student ? [
                'login' => $applicant->student->matric_no,
                'matric_no' => $applicant->student->hasMatricNumber() ? $applicant->student->matric_no : null,
            ] : null,
        ]);
    }

    public function editDetails(Request $request): Response
    {
        $applicant = $this->applicant($request);

        return Inertia::render('Apply/Details', [
            'applicant' => array_merge($applicant->only([
                'surname', 'first_name', 'other_names', 'gender', 'date_of_birth', 'nationality', 'country_of_residence', 'phone', 'state_id', 'lga_id',
                'address', 'nok_name', 'nok_relationship', 'nok_phone', 'nok_address', 'guardian_name', 'guardian_relationship', 'guardian_occupation',
                'guardian_phone', 'guardian_email', 'guardian_address', 'programme_id', 'jamb_no', 'jamb_score', 'entry_mode', 'status',
            ]), ['date_of_birth' => $applicant->date_of_birth?->toDateString()]), // a plain Y-m-d string for the date input
            'states' => State::query()->orderBy('name')->get(['id', 'name']),
            'countries' => Countries::ALL,
            'nameLocked' => (bool) \App\Models\PortalSetting::get('lock_applicant_name'),
            'guardian' => $applicant->sectionMode('guardian'),
            'programmes' => $this->selectableProgrammes($applicant)
                ->with('department.faculty:id,name')
                ->orderBy('name')
                ->get()
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->display_name, 'faculty' => $p->department->faculty->name]),
        ]);
    }

    public function updateDetails(Request $request): RedirectResponse
    {
        $applicant = $this->applicant($request);
        $this->ensureEditable($applicant);

        // When the admin locks names, they stay as given at sign-up; only the admissions office or ICT can correct them.
        $nameLocked = (bool) \App\Models\PortalSetting::get('lock_applicant_name');
        $guardian = $applicant->sectionMode('guardian');
        $needsGuardian = $guardian === 'required' || ($guardian === 'optional' && filled($request->input('guardian_name')));
        $nigerian = $request->input('nationality') === Countries::HOME;
        $data = $request->validate([
            ...($nameLocked ? [] : [
                'surname' => ['required', 'string', 'max:60'],
                'first_name' => ['required', 'string', 'max:60'],
                'other_names' => ['nullable', 'string', 'max:60'],
            ]),
            ...($guardian === 'off' ? [] : [
                'guardian_name' => [Rule::requiredIf($needsGuardian), 'nullable', 'string', 'max:120'],
                'guardian_relationship' => [Rule::requiredIf($needsGuardian), 'nullable', 'string', 'max:40'],
                'guardian_occupation' => ['nullable', 'string', 'max:120'],
                'guardian_phone' => [Rule::requiredIf($needsGuardian), 'nullable', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
                'guardian_email' => ['nullable', 'email', 'max:191'],
                'guardian_address' => [Rule::requiredIf($needsGuardian), 'nullable', 'string', 'max:255'],
            ]),
            'gender' => ['required', Rule::in(['male', 'female'])],
            'date_of_birth' => ['required', 'date', 'before:-14 years'],
            'nationality' => ['required', Rule::in(Countries::ALL)],
            'country_of_residence' => ['required', Rule::in(Countries::ALL)],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
            // State and LGA of origin apply to Nigerians only.
            'state_id' => [Rule::requiredIf($nigerian), 'nullable', 'exists:states,id'],
            // LGA is required wherever the state's LGAs are loaded (all of them once the legacy import runs).
            'lga_id' => [
                Rule::requiredIf(fn () => $nigerian && Lga::query()->where('state_id', $request->input('state_id'))->exists()),
                'nullable',
                Rule::exists('lgas', 'id')->where('state_id', $request->input('state_id')),
            ],
            'address' => ['required', 'string', 'max:255'],
            'nok_name' => ['required', 'string', 'max:120'],
            'nok_relationship' => ['required', 'string', 'max:40'],
            'nok_phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
            'nok_address' => ['required', 'string', 'max:255'],
            'programme_id' => ['required', Rule::in($this->selectableProgrammes($applicant)->pluck('id')->all())],
            'jamb_score' => [Rule::requiredIf($applicant->entry_mode === 'UTME'), 'nullable', 'integer', 'between:0,400'],
        ], [
            'date_of_birth.before' => 'Applicants must be at least 14 years old.',
            'lga_id.exists' => 'Choose an LGA in the state you selected.',
            'nok_phone.regex' => "Enter your next of kin's phone number with 10 to 14 digits.",
            'guardian_phone.regex' => "Enter your guardian's phone number with 10 to 14 digits.",
        ]);

        if (! $nigerian) {
            $data['state_id'] = null;
            $data['lga_id'] = null;
        }
        $applicant->update($data);

        return redirect()->route('apply.olevels')->with('success', 'Details saved. Next, enter your O\'level results.');
    }

    public function editOlevels(Request $request): Response
    {
        $applicant = $this->applicant($request);

        return Inertia::render('Apply/Olevels', [
            'olevels' => $applicant->olevels()->get(['sitting', 'exam_type', 'exam_year', 'exam_number', 'centre_name', 'centre_number', 'subject', 'grade']),
            'subjects' => ApplicantOlevel::SUBJECTS,
            'grades' => ApplicantOlevel::GRADES,
            'editable' => $applicant->status === 'draft',
        ]);
    }

    public function updateOlevels(Request $request): RedirectResponse
    {
        $applicant = $this->applicant($request);
        $this->ensureEditable($applicant);

        $data = $request->validate([
            'sittings' => ['required', 'array', 'min:1', 'max:2'],
            'sittings.*.exam_type' => ['required', Rule::in(['WAEC', 'NECO', 'NABTEB', 'GCE'])],
            'sittings.*.exam_year' => ['required', 'integer', 'between:1980,'.now()->year],
            'sittings.*.exam_number' => ['required', 'string', 'max:20'],
            'sittings.*.centre_name' => ['required', 'string', 'max:150'],
            'sittings.*.centre_number' => ['required', 'string', 'max:20'],
            'sittings.*.results' => ['required', 'array', 'min:1', 'max:9'],
            'sittings.*.results.*.subject' => ['required', Rule::in(ApplicantOlevel::SUBJECTS)],
            'sittings.*.results.*.grade' => ['required', Rule::in(ApplicantOlevel::GRADES)],
        ], [], [
            'sittings.*.exam_number' => 'exam number',
            'sittings.*.centre_name' => 'centre name',
            'sittings.*.centre_number' => 'centre number',
            'sittings.*.results.*.subject' => 'subject',
            'sittings.*.results.*.grade' => 'grade',
        ]);

        $rows = [];
        foreach (array_values($data['sittings']) as $i => $sitting) {
            $seen = [];
            foreach ($sitting['results'] as $r) {
                if (isset($seen[$r['subject']])) {
                    return back()->withErrors(['sittings' => "{$r['subject']} is listed twice in sitting ".($i + 1).'.']);
                }
                $seen[$r['subject']] = true;
                $rows[] = [
                    'applicant_id' => $applicant->id,
                    'sitting' => $i + 1,
                    'exam_type' => $sitting['exam_type'],
                    'exam_year' => $sitting['exam_year'],
                    'exam_number' => strtoupper($sitting['exam_number']),
                    'centre_name' => trim($sitting['centre_name']),
                    'centre_number' => strtoupper(trim($sitting['centre_number'])),
                    'subject' => $r['subject'],
                    'grade' => $r['grade'],
                ];
            }
        }

        $subjects = collect($rows)->pluck('subject');
        foreach (['English Language', 'Mathematics'] as $core) {
            if (! $subjects->contains($core)) {
                return back()->withErrors(['sittings' => "{$core} is required for admission."]);
            }
        }

        DB::transaction(function () use ($applicant, $rows) {
            $applicant->olevels()->delete();
            ApplicantOlevel::insert($rows);
        });

        return $this->next($applicant, 'olevels', 'O\'level results saved.');
    }

    /** The step after $current that this applicant's level uses: A-levels, referees, then documents. */
    private function next(Applicant $applicant, string $current, string $saved): RedirectResponse
    {
        $order = ['olevels', 'alevels', 'referees', 'documents'];
        $labels = ['alevels' => 'enter your A-level results', 'referees' => 'add your referees', 'documents' => 'upload your documents'];
        foreach (array_slice($order, array_search($current, $order, true) + 1) as $step) {
            if ($step === 'documents' || $applicant->sectionMode($step) !== 'off') {
                return redirect()->route("apply.{$step}")->with('success', "{$saved} Next, {$labels[$step]}.");
            }
        }

        return redirect()->route('apply.documents')->with('success', $saved);
    }

    public function editAlevels(Request $request): Response
    {
        $applicant = $this->applicant($request);
        abort_if($applicant->sectionMode('alevels') === 'off', 404);

        return Inertia::render('Apply/Alevels', [
            'alevels' => $applicant->alevels()->get(['sitting', 'exam_type', 'exam_year', 'exam_number', 'subject', 'grade']),
            'exams' => \App\Models\ApplicantAlevel::EXAMS,
            'grades' => \App\Models\ApplicantAlevel::GRADES,
            'required' => $applicant->sectionMode('alevels') === 'required',
            'editable' => $applicant->status === 'draft',
        ]);
    }

    public function updateAlevels(Request $request): RedirectResponse
    {
        $applicant = $this->applicant($request);
        abort_if($applicant->sectionMode('alevels') === 'off', 404);
        $this->ensureEditable($applicant);
        $required = $applicant->sectionMode('alevels') === 'required';

        $data = $request->validate([
            'sittings' => [$required ? 'required' : 'present', 'array', $required ? 'min:1' : 'min:0', 'max:2'],
            'sittings.*.exam_type' => ['required', Rule::in(\App\Models\ApplicantAlevel::EXAMS)],
            'sittings.*.exam_year' => ['required', 'integer', 'between:1980,'.now()->year],
            'sittings.*.exam_number' => ['required', 'string', 'max:20'],
            'sittings.*.results' => ['required', 'array', 'min:1', 'max:5'],
            'sittings.*.results.*.subject' => ['required', 'string', 'max:60'],
            'sittings.*.results.*.grade' => ['required', Rule::in(\App\Models\ApplicantAlevel::GRADES)],
        ], ['sittings.required' => 'Enter at least one sitting of A-level results.'], [
            'sittings.*.exam_number' => 'exam number',
            'sittings.*.results.*.subject' => 'subject',
            'sittings.*.results.*.grade' => 'grade',
        ]);

        $rows = [];
        foreach (array_values($data['sittings'] ?? []) as $i => $sitting) {
            $seen = [];
            foreach ($sitting['results'] as $r) {
                $subject = trim($r['subject']);
                if (isset($seen[mb_strtolower($subject)])) {
                    return back()->withErrors(['sittings' => "{$subject} is listed twice in sitting ".($i + 1).'.']);
                }
                $seen[mb_strtolower($subject)] = true;
                $rows[] = [
                    'applicant_id' => $applicant->id, 'sitting' => $i + 1, 'exam_type' => $sitting['exam_type'], 'exam_year' => $sitting['exam_year'],
                    'exam_number' => strtoupper(trim($sitting['exam_number'])), 'subject' => $subject, 'grade' => $r['grade'],
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }

        DB::transaction(function () use ($applicant, $rows) {
            $applicant->alevels()->delete();
            \App\Models\ApplicantAlevel::insert($rows);
        });

        return $this->next($applicant, 'alevels', 'A-level results saved.');
    }

    public function editReferees(Request $request): Response
    {
        $applicant = $this->applicant($request);
        $section = $applicant->sections()['referees'];
        abort_if($section['mode'] === 'off', 404);

        return Inertia::render('Apply/Referees', [
            'referees' => $applicant->referees()->get(['position', 'name', 'occupation', 'organisation', 'email', 'phone', 'relationship']),
            'count' => $section['count'],
            'required' => $section['mode'] === 'required',
            'editable' => $applicant->status === 'draft',
        ]);
    }

    public function updateReferees(Request $request): RedirectResponse
    {
        $applicant = $this->applicant($request);
        $section = $applicant->sections()['referees'];
        abort_if($section['mode'] === 'off', 404);
        $this->ensureEditable($applicant);
        $required = $section['mode'] === 'required';

        $data = $request->validate([
            'referees' => [$required ? 'required' : 'present', 'array', 'min:'.($required ? $section['count'] : 0), 'max:'.$section['count']],
            'referees.*.name' => ['required', 'string', 'max:120'],
            'referees.*.occupation' => ['required', 'string', 'max:120'],
            'referees.*.organisation' => ['nullable', 'string', 'max:150'],
            'referees.*.email' => ['required', 'email', 'max:191'],
            'referees.*.phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,14}$/'],
            'referees.*.relationship' => ['nullable', 'string', 'max:60'],
        ], [
            'referees.min' => 'Give '.$section['count'].' referee'.($section['count'] > 1 ? 's' : '').'.',
            'referees.*.phone.regex' => 'Enter a phone number with 10 to 14 digits.',
        ], [
            'referees.*.name' => 'name', 'referees.*.occupation' => 'occupation or position', 'referees.*.email' => 'email', 'referees.*.phone' => 'phone',
        ]);

        $emails = collect($data['referees'] ?? [])->pluck('email')->map(fn ($e) => strtolower($e));
        if ($emails->contains(strtolower($applicant->email))) {
            return back()->withErrors(['referees' => 'A referee cannot be you. Use your referees\' own email addresses.']);
        }
        if ($emails->duplicates()->isNotEmpty()) {
            return back()->withErrors(['referees' => 'Each referee needs a different email address.']);
        }

        DB::transaction(function () use ($applicant, $data) {
            $applicant->referees()->delete();
            foreach (array_values($data['referees'] ?? []) as $i => $r) {
                $applicant->referees()->create([...$r, 'position' => $i + 1, 'email' => strtolower($r['email'])]);
            }
        });

        return $this->next($applicant, 'referees', 'Referees saved.');
    }

    public function documents(Request $request): Response
    {
        $applicant = $this->applicant($request);
        $uploaded = $applicant->documents()->get()->keyBy('type');

        return Inertia::render('Apply/Documents', [
            'required' => collect($applicant->documentTypes())->map(fn ($label, $type) => [
                'type' => $type,
                'label' => $label,
                'optional' => ! array_key_exists($type, $applicant->requiredDocuments()),
                'file' => $uploaded->has($type) ? [
                    'name' => $uploaded[$type]->original_name,
                    'url' => route('files.show', ['applicant-document', $uploaded[$type]->id]),
                ] : null,
            ])->values(),
            'photoUrl' => $applicant->photo_path ? route('files.show', ['applicant-photo', $applicant->id]) : null,
            'photoLocked' => (bool) \App\Models\PortalSetting::get('lock_applicant_photo'),
            'editable' => $applicant->status === 'draft',
            'missing' => $applicant->missingItems(),
        ]);
    }

    public function uploadDocument(Request $request): RedirectResponse
    {
        $applicant = $this->applicant($request);
        $this->ensureEditable($applicant);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys($applicant->documentTypes()))],
            'file' => $request->input('type') === 'proposal'
                ? ['required', 'file', 'mimes:pdf', 'max:5120']
                : ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [
            'file.max' => $request->input('type') === 'proposal' ? 'The proposal must be 5 MB or smaller.' : 'Files must be 2 MB or smaller.',
            'file.mimes' => $request->input('type') === 'proposal' ? 'Upload the proposal as a PDF.' : 'Upload a PDF, JPG or PNG file.',
        ]);

        $existing = $applicant->documents()->where('type', $data['type'])->first();
        $path = $this->storePrivate($data['file'], "applicants/{$applicant->id}");

        if ($existing) {
            Storage::disk('local')->delete($existing->path);
        }
        $applicant->documents()->updateOrCreate(
            ['type' => $data['type']],
            ['path' => $path, 'original_name' => $data['file']->getClientOriginalName()]
        );

        return back()->with('success', 'Document uploaded.');
    }

    public function uploadPhoto(Request $request): RedirectResponse
    {
        $applicant = $this->applicant($request);
        $this->ensureEditable($applicant);
        // When the admin locks photos, it cannot be swapped once uploaded; the admissions office can release it if it must change.
        if ($applicant->photo_path && \App\Models\PortalSetting::get('lock_applicant_photo')) {
            return back()->with('error', 'Your passport photograph is already uploaded and locked. Contact the admissions office if it must be changed.');
        }

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:1024', 'dimensions:min_width=200,min_height=200'],
        ], ['photo.dimensions' => 'Use a photo at least 200 × 200 pixels.', 'photo.max' => 'The photo must be 1 MB or smaller.']);

        if ($applicant->photo_path) {
            Storage::disk('local')->delete($applicant->photo_path);
        }
        $applicant->update(['photo_path' => $this->storePrivate($request->file('photo'), "applicants/{$applicant->id}")]);

        return back()->with('success', 'Photo uploaded.');
    }

    /** Relations the application record needs (preview and printed form). */
    private const RECORD_RELATIONS = [
        'programme.department.faculty', 'session', 'state', 'lga', 'school', 'olevels', 'alevels', 'referees', 'documents', 'invoices.payments',
    ];

    /**
     * Everything shown on the application preview. The printed application form uses the same data,
     * so the printout always matches what the applicant saw before submitting.
     */
    private function record(Applicant $applicant): array
    {
        return [
            'applicant' => [
                'application_no' => $applicant->application_no,
                'session' => $applicant->session?->name,
                'school' => $applicant->school?->name,
                'entry_mode' => \App\Models\AdmissionSchool::MODES[$applicant->entry_mode]['label'] ?? $applicant->entry_mode,
                'name' => $applicant->full_name,
                'gender' => $applicant->gender,
                'date_of_birth' => $applicant->date_of_birth?->format('j M Y'),
                'email' => $applicant->email,
                'phone' => $applicant->phone,
                'address' => $applicant->address,
                'guardian' => $applicant->guardian_name ? ['name' => $applicant->guardian_name, 'relationship' => $applicant->guardian_relationship, 'occupation' => $applicant->guardian_occupation, 'phone' => $applicant->guardian_phone, 'email' => $applicant->guardian_email, 'address' => $applicant->guardian_address] : null,
                'next_of_kin' => $applicant->nok_name ? ['name' => $applicant->nok_name, 'relationship' => $applicant->nok_relationship, 'phone' => $applicant->nok_phone, 'address' => $applicant->nok_address] : null,
                'nationality' => $applicant->nationality,
                'country_of_residence' => $applicant->country_of_residence,
                'state' => $applicant->state?->name,
                'lga' => $applicant->lga?->name,
                'programme' => $applicant->programme?->display_name,
                'department' => $applicant->programme?->department?->name,
                'faculty' => $applicant->programme?->department?->faculty?->name,
                'jamb_no' => $applicant->jamb_no,
                'jamb_score' => $applicant->jamb_score,
                'photo_url' => $applicant->photo_path ? route('files.show', ['applicant-photo', $applicant->id]) : null,
                'submitted_at' => $applicant->submitted_at?->format('j M Y, g:i a'),
            ],
            'olevels' => $applicant->olevels->groupBy('sitting')->map(fn ($rows) => [
                'exam' => $rows->first()->exam_type.' '.$rows->first()->exam_year,
                'exam_number' => $rows->first()->exam_number,
                'centre_name' => $rows->first()->centre_name,
                'centre_number' => $rows->first()->centre_number,
                'results' => $rows->map->only(['subject', 'grade'])->values(),
            ])->values(),
            'sections' => $applicant->sections(),
            'alevels' => $applicant->alevels->groupBy('sitting')->map(fn ($rows) => [
                'exam' => $rows->first()->exam_type.' '.$rows->first()->exam_year,
                'exam_number' => $rows->first()->exam_number,
                'results' => $rows->map->only(['subject', 'grade'])->values(),
            ])->values(),
            'referees' => $applicant->referees->map->only(['name', 'occupation', 'organisation', 'email', 'phone', 'relationship'])->values(),
            'documents' => collect($applicant->documentTypes())->map(function ($label, $type) use ($applicant) {
                $file = $applicant->documents->firstWhere('type', $type);
                if (! $file && ! array_key_exists($type, $applicant->requiredDocuments())) {
                    return null; // optional and not supplied
                }

                return [
                    'label' => $label,
                    'name' => $file?->original_name,
                    'url' => $file ? route('files.show', ['applicant-document', $file->id]) : null,
                ];
            })->filter()->values(),
            'payments' => $applicant->invoices->sortByDesc('id')->values()->map(fn ($invoice) => [
                'reference' => $invoice->reference,
                'purpose' => $invoice->purpose_label,
                'amount' => $invoice->amount,
                'amount_paid' => $invoice->amount_paid,
                'status' => $invoice->status,
                'paid_at' => $invoice->paid_at?->format('j M Y'),
            ]),
        ];
    }

    public function preview(Request $request): Response
    {
        $applicant = $this->applicant($request)->load(self::RECORD_RELATIONS);

        return Inertia::render('Apply/Preview', [
            'editable' => $applicant->status === 'draft',
            'missing' => $applicant->status === 'draft' ? $applicant->missingItems() : [],
            'statements' => self::statements(),
            ...$this->record($applicant),
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        $applicant = $this->applicant($request);
        $this->ensureEditable($applicant);

        $request->validate([
            'declaration' => ['accepted'],
            'policies' => ['accepted'],
            'privacy' => ['accepted'],
        ], [
            'declaration.accepted' => 'Confirm that the details on this application are correct.',
            'policies.accepted' => 'Accept the admission policies before you submit.',
            'privacy.accepted' => 'Accept the privacy statement before you submit.',
        ]);

        if ($missing = $applicant->missingItems()) {
            return back()->with('error', 'Your application is not complete yet: '.implode('; ', $missing).'.');
        }
        if ($closed = $this->formClosedMessage($applicant)) {
            return back()->with('error', $closed);
        }

        $applicant->update(['status' => 'submitted', 'submitted_at' => now()]);
        AuditLog::record('applicant.submitted', $applicant);
        app(\App\Services\Notifier::class)->applicationSubmitted($applicant->load('programme'));

        return redirect()->route('apply.dashboard')->with('success', 'Application submitted. We will update your status here as screening progresses.');
    }

    /** The applicant's form window for their session, read fresh so a just-changed date applies at once. */
    private function window(Applicant $applicant): ?\App\Models\AdmissionWindow
    {
        return $applicant->admission_school_id
            ? \App\Models\AdmissionWindow::query()->where('admission_school_id', $applicant->admission_school_id)->where('session_id', $applicant->session_id)->first()
            : null;
    }

    /** @return array{closes_on: ?string, days_left: ?int, closed: ?string}|null */
    private function deadline(Applicant $applicant): ?array
    {
        $window = $this->window($applicant);
        if (! $window || (! $window->closes_on && $window->state() === 'open')) {
            return null;
        }

        return [
            'closes_on' => $window->closes_on?->format('j M Y'),
            'days_left' => $window->closes_on && $window->state() === 'open' ? (int) now()->startOfDay()->diffInDays($window->closes_on) : null,
            'closed' => $this->formClosedMessage($applicant),
        ];
    }

    /** Why the applicant's form cannot be submitted now (before it opens or after it closes), or null if it can. */
    private function formClosedMessage(Applicant $applicant): ?string
    {
        $window = $this->window($applicant);
        if (! $window) {
            return null;
        }

        return match ($window->state()) {
            'ended' => 'The application form closed on '.$window->closes_on->format('j M Y').', so applications can no longer be submitted.',
            'upcoming' => 'The application form opens on '.$window->opens_on->format('j M Y').'. You can submit from then.',
            'off' => 'The application form is closed, so applications cannot be submitted at the moment.',
            default => null,
        };
    }

    /** @return array<int, array{key: string, title: string, body: string}> */
    private static function statements(): array
    {
        return [
            ['key' => 'declaration', 'title' => 'Declaration of correctness', 'body' => 'I declare that the personal, educational and other information on this application is correct and complete. I understand that Sheikh Abubakar Gumi University may withdraw this application, or any admission, if any part of it is false.'],
            ['key' => 'policies', 'title' => 'Admission policies', 'body' => 'I accept the admission rules. Screening is compulsory. Original certificates are checked at registration. An offer can be withdrawn if a document is false, or if a required fee is not paid within the time the university gives.'],
            ['key' => 'privacy', 'title' => 'Privacy statement', 'body' => 'I agree that the university may keep and use the information and documents on this form to process my admission, and may share them with JAMB and the officers who screen the application. They will not be used for any other purpose.'],
        ];
    }

    public function pay(Request $request, string $purpose, FeeResolver $fees, InvoiceService $invoices): RedirectResponse
    {
        $applicant = $this->applicant($request);

        if ($purpose === 'acceptance') {
            abort_unless($applicant->status === 'admitted', 403, 'You can pay the acceptance fee once you have been offered admission.');
        }

        try {
            $invoice = $invoices->findOrCreate($applicant, $purpose, $applicant->session, $fees->forApplicant($applicant, $purpose));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('payments.checkout', $invoice);
    }

    public function letter(Request $request): Response|RedirectResponse
    {
        $applicant = $this->applicant($request)->load(['admittedProgramme.department.faculty', 'session']);
        abort_unless(in_array($applicant->status, ['admitted', 'accepted'], true), 404);
        if ($this->admissions->acceptanceOutstanding($applicant)) {
            return redirect()->route('apply.dashboard')->with('error', 'Pay the acceptance fee to download your admission letter.');
        }

        $p = $applicant->admittedProgramme;

        return Inertia::render('Apply/AdmissionLetter', [
            'verifyUrl' => \App\Services\DocumentVerifier::url('admission_letter', $applicant->id),
            'letter' => [
                'application_no' => $applicant->application_no,
                'jamb_no' => $applicant->jamb_no,
                'name' => $applicant->full_name,
                'programme' => $p->display_name,
                'department' => $p->department->name,
                'faculty' => $p->department->faculty->name,
                'duration' => $p->duration_years,
                'session' => $applicant->session->name,
                'entry_mode' => $applicant->entry_mode,
                'date' => $applicant->admitted_at?->format('j F Y'),
                'photo_url' => $applicant->photo_path ? route('files.show', ['applicant-photo', $applicant->id]) : null,
            ],
        ]);
    }

    /** Printable copy of the submitted application, laid out exactly like the preview. */
    public function applicationForm(Request $request): Response
    {
        $applicant = $this->applicant($request)->load(self::RECORD_RELATIONS);
        abort_if($applicant->status === 'draft', 404);

        return Inertia::render('Apply/ApplicationForm', [
            'verifyUrl' => \App\Services\DocumentVerifier::url('application', $applicant->id),
            'statements' => self::statements(),
            ...$this->record($applicant),
        ]);
    }

    /** Acknowledgement slip: proof that the application was received, with basic details only. */
    public function acknowledgement(Request $request): Response
    {
        $applicant = $this->applicant($request)->load(['programme', 'session', 'school']);
        abort_if($applicant->status === 'draft', 404);

        return Inertia::render('Apply/Acknowledgement', [
            'verifyUrl' => \App\Services\DocumentVerifier::url('acknowledgement', $applicant->id),
            'slip' => [
                'application_no' => $applicant->application_no,
                'name' => $applicant->full_name,
                'session' => $applicant->session?->name,
                'form' => $applicant->school?->name,
                'entry_mode' => \App\Models\AdmissionSchool::MODES[$applicant->entry_mode]['label'] ?? $applicant->entry_mode,
                'programme' => $applicant->programme?->display_name,
                'email' => $applicant->email,
                'phone' => $applicant->phone,
                'submitted_at' => $applicant->submitted_at?->format('j M Y, g:i a'),
                'photo_url' => $applicant->photo_path ? route('files.show', ['applicant-photo', $applicant->id]) : null,
            ],
        ]);
    }

    public function accept(Request $request): RedirectResponse
    {
        try {
            $student = $this->admissions->accept($this->applicant($request));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('apply.dashboard')->with('success', "Welcome to the Sheikh Abubakar Gumi University. Sign in to the Student portal with {$student->matric_no} (or your email) and your current password, then pay your school fees. Your matric number is issued as soon as your school fees are paid.");
    }
}
