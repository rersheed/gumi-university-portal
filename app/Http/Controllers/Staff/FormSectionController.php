<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AdmissionSchool;
use App\Models\ApplicationSection;
use App\Models\AuditLog;
use App\Models\PortalSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Application form setup: per level, whether the form asks for referees, A-levels, a proposal and a guardian; and the name/photo locks. */
class FormSectionController extends Controller
{
    public function index(): Response
    {
        $usedBy = AdmissionSchool::query()->applicationForms()->get(['name', 'entry_modes'])
            ->flatMap(fn ($s) => collect($s->entry_modes ?? [])->map(fn ($m) => [$m, $s->name]))
            ->groupBy(0)->map(fn ($rows) => $rows->pluck(1)->unique()->values());

        return Inertia::render('Staff/FormSections', [
            'levels' => collect(AdmissionSchool::MODES)->map(fn ($mode, $key) => [
                'key' => $key,
                'label' => $mode['label'],
                'note' => $mode['note'],
                'used_by' => $usedBy[$key] ?? [],
                'sections' => ApplicationSection::for($key),
            ])->values(),
            'sections' => collect(ApplicationSection::SECTIONS)->map(fn ($s, $key) => ['key' => $key, ...$s])->values(),
            'modes' => ApplicationSection::MODES,
            'maxReferees' => ApplicationSection::MAX_REFEREES,
            'locks' => [
                'name' => (bool) PortalSetting::get('lock_applicant_name'),
                'photo' => (bool) PortalSetting::get('lock_applicant_photo'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $levels = array_keys(AdmissionSchool::MODES);
        $data = $request->validate([
            'levels' => ['required', 'array'],
            'levels.*.key' => ['required', Rule::in($levels)],
            'levels.*.sections.referees.mode' => ['required', Rule::in(array_keys(ApplicationSection::MODES))],
            'levels.*.sections.referees.count' => ['required', 'integer', 'between:1,'.ApplicationSection::MAX_REFEREES],
            'levels.*.sections.alevels.mode' => ['required', Rule::in(array_keys(ApplicationSection::MODES))],
            'levels.*.sections.proposal.mode' => ['required', Rule::in(array_keys(ApplicationSection::MODES))],
            'levels.*.sections.guardian.mode' => ['required', Rule::in(array_keys(ApplicationSection::MODES))],
            'locks.name' => ['required', 'boolean'],
            'locks.photo' => ['required', 'boolean'],
        ]);

        $before = collect($levels)->mapWithKeys(fn ($l) => [$l => ApplicationSection::for($l)])->all();
        $beforeLocks = ['name' => (bool) PortalSetting::get('lock_applicant_name'), 'photo' => (bool) PortalSetting::get('lock_applicant_photo')];
        DB::transaction(function () use ($data) {
            PortalSetting::put('lock_applicant_name', (bool) $data['locks']['name']);
            PortalSetting::put('lock_applicant_photo', (bool) $data['locks']['photo']);
            foreach ($data['levels'] as $level) {
                foreach (array_keys(ApplicationSection::SECTIONS) as $section) {
                    ApplicationSection::updateOrCreate(
                        ['entry_mode' => $level['key'], 'section' => $section],
                        ['mode' => $level['sections'][$section]['mode'], 'count' => $section === 'referees' ? (int) $level['sections'][$section]['count'] : null],
                    );
                }
            }
        });
        AuditLog::record('form_sections.updated', null, [
            'before' => $before + ['locks' => $beforeLocks],
            'after' => collect($levels)->mapWithKeys(fn ($l) => [$l => ApplicationSection::for($l)])->all() + ['locks' => $data['locks']],
        ]);

        return back()->with('success', 'Application form sections saved. Applicants see the change the next time they open their form.');
    }
}
