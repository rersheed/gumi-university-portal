<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AdmissionOffering;
use App\Models\AdmissionSchool;
use App\Models\Programme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Everything the public admissions pages show about programmes and fees, ready to render and cached.
 * The cache key follows the last change to fee rules, programmes, departments, faculties, sessions
 * and site settings, so an edit in the staff portal shows on the public pages at once.
 * Amounts are numbers, or null when the Bursary has set no rule; the pages never invent a figure.
 */
class PublicCatalogue
{
    public function __construct(private FeeResolver $fees)
    {
    }

    /** The session admissions are for: one with admission open, otherwise the current session. */
    public function session(): ?AcademicSession
    {
        return rescue(fn () => AcademicSession::query()->where('admission_open', true)->orderByDesc('name')->first() ?? AcademicSession::current(), null, false);
    }

    public function data(): array
    {
        $open = $this->openProgrammeIds();

        return Cache::remember('public-catalogue:'.$this->version().':'.md5(implode(',', $open)), now()->addDay(), fn () => $this->build($open));
    }

    /**
     * Programmes applicants can apply for today: switched on for an application form that is open now.
     * When a director closes a form (or its closing date passes), its programmes leave the public pages.
     *
     * @return array<int, int>
     */
    public function openProgrammeIds(): array
    {
        $session = rescue(fn () => AcademicSession::current(), null, false);
        if (! $session) {
            return [];
        }
        $schools = AdmissionSchool::query()->applicationForms()->with('windows')->get()
            ->filter(fn (AdmissionSchool $school) => $school->isAccepting($session))
            ->pluck('id');
        if ($schools->isEmpty()) {
            return [];
        }

        return AdmissionOffering::query()
            ->where('session_id', $session->id)
            ->where('is_open', true)
            ->whereIn('admission_school_id', $schools)
            ->distinct()
            ->orderBy('programme_id')
            ->pluck('programme_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /** Changes whenever anything the catalogue depends on changes. */
    private function version(): string
    {
        $stamps = collect(['fee_schedules', 'fee_items', 'programmes', 'departments', 'faculties', 'academic_sessions', 'portal_settings'])
            ->map(fn ($table) => rescue(fn () => DB::table($table)->max('updated_at').'#'.DB::table($table)->count(), '', false));

        return md5($stamps->implode('|').'|'.Cache::get(self::BUMP, 0));
    }

    public const BUMP = 'public-catalogue-bump';

    /** Called when a fee rule, programme, department, faculty, session or setting is saved or deleted. */
    public static function bump(): void
    {
        Cache::forever(self::BUMP, (int) Cache::get(self::BUMP, 0) + 1);
    }

    /** @param  array<int, int>  $open  programme ids on an open form */
    private function build(array $open): array
    {
        $session = $this->session();
        $programmes = Programme::query()->published()->whereIn('id', $open)->with('department.faculty')->orderBy('name')->get();

        $rows = $programmes->map(fn (Programme $p) => $this->programmeRow($p, $session))->values();

        $faculties = $rows->groupBy('faculty.id')->map(function (Collection $list) {
            $applicationFees = $list->pluck('fees.application')->filter(fn ($v) => $v !== null)->unique()->values();
            $indigene = $list->pluck('fees.school_fees.indigene')->filter(fn ($v) => $v !== null);
            $other = $list->pluck('fees.school_fees.non_indigene')->filter(fn ($v) => $v !== null);

            return [
                ...$list->first()['faculty'],
                'programme_count' => $list->count(),
                'application_fee' => $applicationFees->count() === 1 ? $applicationFees->first() : null,
                'application_fee_from' => $applicationFees->count() > 1 ? $applicationFees->min() : null,
                'school_fees_from' => $indigene->isNotEmpty() ? $indigene->min() : null,
                'school_fees' => [
                    'indigene' => $indigene->isNotEmpty() ? ['min' => $indigene->min(), 'max' => $indigene->max()] : null,
                    'non_indigene' => $other->isNotEmpty() ? ['min' => $other->min(), 'max' => $other->max()] : null,
                ],
                'programme_ids' => $list->pluck('id')->values(),
            ];
        })->sortBy('name')->values();

        $applicationFees = $rows->pluck('fees.application')->filter(fn ($v) => $v !== null);
        $acceptanceFees = $rows->pluck('fees.acceptance')->filter(fn ($v) => $v !== null);
        $uniform = $applicationFees->unique()->count() === 1 && $applicationFees->count() === $rows->count();

        return [
            'session' => $session?->name,
            'programmes' => $rows->all(),
            'faculties' => $faculties->all(),
            'application_fee_uniform' => $uniform ? $applicationFees->first() : null,
            'application_fee_from' => ! $uniform && $applicationFees->isNotEmpty() ? $applicationFees->min() : null,
            'acceptance_fee_uniform' => $acceptanceFees->unique()->count() === 1 && $acceptanceFees->count() === $rows->count() ? $acceptanceFees->first() : null,
            'acceptance_fee_from' => $acceptanceFees->isNotEmpty() ? $acceptanceFees->min() : null,
            'entry_modes' => $rows->pluck('entry_modes')->flatten()->unique()->values()->all(),
            'uses_utme' => $rows->contains(fn ($r) => in_array('UTME', $r['entry_modes'], true)),
        ];
    }

    private function programmeRow(Programme $p, ?AcademicSession $session): array
    {
        $sum = fn (string $purpose, ?string $residency) => $session
            ? (fn (Collection $items) => $items->isEmpty() ? null : (float) $items->sum('amount'))($this->fees->forProspective($p, $session, $purpose, $residency))
            : null;

        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'code' => $p->code,
            'name' => $p->name,
            'award' => $p->award,
            'display_name' => $p->display_name,
            'level_type' => $p->level_type,
            'duration_years' => $p->duration_years,
            'entry_modes' => $p->publicEntryModes(),
            'utme_cutoff' => $p->utme_cutoff,
            'summary' => $p->summary,
            'utme_subjects' => $p->utme_subjects,
            'olevel_requirements' => $p->olevel_requirements,
            'de_requirements' => $p->de_requirements,
            'study_topics' => array_values(array_filter($p->study_topics ?? [])),
            'department' => ['name' => $p->department?->name, 'public_email' => $p->department?->public_email],
            'faculty' => ['id' => $p->department?->faculty?->id, 'name' => $p->department?->faculty?->name, 'code' => $p->department?->faculty?->code],
            'fees' => [
                'application' => $sum('application', null),
                'acceptance' => $sum('acceptance', null),
                'school_fees' => [
                    'indigene' => $sum('school_fees', 'indigene'),
                    'non_indigene' => $sum('school_fees', 'non_indigene'),
                ],
            ],
        ];
    }
}
