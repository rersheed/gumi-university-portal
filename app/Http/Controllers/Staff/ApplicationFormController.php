<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\AdmissionSchool;
use App\Models\AdmissionOffering;
use App\Models\AdmissionWindow;
use App\Models\AuditLog;
use App\Models\Programme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Directors and ICT assistants open or close the application form for their college, school or institution. */
class ApplicationFormController extends Controller
{
    public function index(Request $request): Response
    {
        $session = AcademicSession::current();
        $ids = $request->user('staff')->formUnitIds();

        $forms = AdmissionSchool::query()->applicationForms()
            ->with(['windows', 'parent:id,name'])
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->orderBy('sort')
            ->get()
            ->map(function (AdmissionSchool $school) use ($session) {
                $form = $school->toPublic($session);
                $form['programmes'] = $school->programmeChoices($session);

                return $form;
            });

        return Inertia::render('Staff/ApplicationForms', [
            'sessionName' => $session?->name,
            'forms' => $forms,
        ]);
    }

    public function update(Request $request, AdmissionSchool $school): RedirectResponse
    {
        abort_unless($school->accepts_applications, 404);
        $ids = $request->user('staff')->formUnitIds();
        abort_unless($ids === null || in_array($school->id, $ids, true), 403, 'You can only open forms for your own unit.');

        $data = $request->validate([
            'is_open' => ['required', 'boolean'],
            'opens_on' => ['sometimes', 'nullable', 'date'],
            'closes_on' => ['sometimes', 'nullable', 'date', 'after_or_equal:opens_on'],
        ], ['closes_on.after_or_equal' => 'The closing date cannot be before the opening date.']);
        $session = AcademicSession::current();
        abort_unless($session, 403, 'There is no current session.');

        $window = AdmissionWindow::firstOrNew(['session_id' => $session->id, 'admission_school_id' => $school->id]);
        $before = ['is_open' => (bool) $window->is_open, 'opens_on' => $window->opens_on?->toDateString(), 'closes_on' => $window->closes_on?->toDateString()];
        $window->fill(['is_open' => $data['is_open']]);
        if (array_key_exists('opens_on', $data)) {
            $window->opens_on = $data['opens_on'];
        }
        if (array_key_exists('closes_on', $data)) {
            $window->closes_on = $data['closes_on'];
        }
        $window->save();

        $session->update([
            'admission_open' => AdmissionWindow::query()->where('session_id', $session->id)->where('is_open', true)->exists(),
        ]);
        $after = ['is_open' => (bool) $window->is_open, 'opens_on' => $window->opens_on?->toDateString(), 'closes_on' => $window->closes_on?->toDateString()];
        $extended = $before['closes_on'] && $after['closes_on'] && $after['closes_on'] > $before['closes_on'];
        AuditLog::record($extended ? 'admission.form.extended' : 'admission.form.updated', $school, ['before' => $before, 'after' => $after]);

        $message = match ($window->state()) {
            'open' => $school->name.' is open'.($window->closes_on ? ' until '.$window->closes_on->format('j M Y') : '').'.',
            'upcoming' => $school->name.' will open on '.$window->opens_on->format('j M Y').'.',
            'ended' => $school->name.' closed on '.$window->closes_on->format('j M Y').'. Set a later closing date to extend it.',
            default => $school->name.' is switched off.',
        };

        return back()->with('success', ($extended ? 'Form extended. ' : '').$message);
    }

    public function updateProgramme(Request $request, AdmissionSchool $school, string $programme): RedirectResponse
    {
        abort_unless($school->accepts_applications, 404);
        $ids = $request->user('staff')->formUnitIds();
        abort_unless($ids === null || in_array($school->id, $ids, true), 403, 'You can only open programmes for your own unit.');

        $programme = Programme::query()->where('code', $programme)->firstOrFail();
        abort_unless($school->candidateProgrammes()->whereKey($programme->id)->exists(), 404);
        $data = $request->validate(['is_open' => ['required', 'boolean']]);
        $session = AcademicSession::current();
        abort_unless($session, 403, 'There is no current session.');

        AdmissionOffering::updateOrCreate(
            ['session_id' => $session->id, 'admission_school_id' => $school->id, 'programme_id' => $programme->id],
            ['is_open' => $data['is_open']],
        );
        AuditLog::record('admission.programme.'.($data['is_open'] ? 'opened' : 'closed'), $programme, ['school' => $school->code]);

        return back()->with('success', $programme->display_name.' is now '.($data['is_open'] ? 'open' : 'closed').' for '.$school->name.'.');
    }
}
