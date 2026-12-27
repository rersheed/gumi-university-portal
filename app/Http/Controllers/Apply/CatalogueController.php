<?php

namespace App\Http\Controllers\Apply;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AdmissionSchool;
use App\Services\PublicCatalogue;
use App\Services\SiteSettings;
use App\Support\AdmissionsHost;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Public pages: which application form is open for each school, in the public admissions design. */
class CatalogueController extends Controller
{
    public function __construct(private PublicCatalogue $catalogue, private SiteSettings $settings)
    {
    }

    /** Header, footer and fee details shared with the other public admissions pages. */
    private function common(): array
    {
        $data = $this->catalogue->data();

        return [
            'site' => $this->settings->all(),
            'applyHref' => AdmissionsHost::url('/apply/schools'),
            'applicationFee' => $data['application_fee_uniform'],
            'applicationFeeFrom' => $data['application_fee_from'],
            // Fees per programme, by public address, for the programme lists on each form.
            'programmeFees' => collect($data['programmes'])->mapWithKeys(fn ($p) => [$p['slug'] => [
                'application' => $p['fees']['application'],
                'school_fees' => $p['fees']['school_fees']['indigene'],
            ]]),
        ];
    }

    public function index(): Response
    {
        $session = AcademicSession::current();
        $roots = AdmissionSchool::query()->applicationForms()
            ->whereNull('parent_id')
            ->with([
                'windows',
                'offerings' => fn ($query) => AdmissionSchool::constrainOpenOfferings($query, $session),
                'children' => fn ($query) => $query->with([
                    'windows',
                    'offerings' => fn ($offerings) => AdmissionSchool::constrainOpenOfferings($offerings, $session),
                ]),
            ])
            ->orderBy('sort')
            ->get();
        // Only forms open today with a programme switched on are listed. A closed form's open sub-forms stand on their own.
        $schools = $roots->map(fn (AdmissionSchool $school) => $school->toPublic($session))
            ->flatMap(function (array $school) {
                $children = collect($school['children'] ?? [])->where('offered', true)->values();
                if (! $school['offered']) {
                    return $children;
                }
                $school['children'] = $children;

                return [$school];
            })
            ->values();
        $forms = $schools->flatMap(fn ($school) => collect([$school])->merge($school['children'] ?? []));

        return Inertia::render('Apply/Catalogue', [
            ...$this->common(),
            'sessionName' => $session?->name,
            'schools' => $schools,
            'openCount' => $forms->count(),
        ]);
    }

    public function show(AdmissionSchool $school): Response|RedirectResponse
    {
        $session = AcademicSession::current();
        // A closed form is not shown: old links go back to the forms that are open.
        if (! $school->isOpenToApplicants($session)) {
            return redirect()->route('apply.schools');
        }
        $school->load([
            'windows',
            'parent',
            'offerings' => fn ($query) => AdmissionSchool::constrainOpenOfferings($query, $session),
            'children' => fn ($query) => $query->with([
                'windows',
                'offerings' => fn ($offerings) => AdmissionSchool::constrainOpenOfferings($offerings, $session),
            ]),
        ]);

        $public = $school->toPublic($session);
        $public['children'] = collect($public['children'] ?? [])->where('offered', true)->values();

        return Inertia::render('Apply/School', [
            ...$this->common(),
            'sessionName' => $session?->name,
            'school' => $public,
        ]);
    }
}
