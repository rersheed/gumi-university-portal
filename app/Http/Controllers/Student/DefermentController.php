<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Deferment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DefermentController extends Controller
{
    public function index(Request $request): Response
    {
        $student = $request->user('student');

        return Inertia::render('Student/Deferment', [
            'status' => $student->status,
            'session' => $this->currentSession()->name,
            'requests' => $student->deferments()->with('session:id,name')->get()->map(fn ($d) => [
                'id' => $d->id, 'session' => $d->session->name, 'sessions' => $d->sessions, 'reason' => $d->reason,
                'status' => $d->status, 'comment' => $d->comment, 'created_at' => $d->created_at->format('j M Y'),
            ]),
            'hasOpen' => $student->deferments()->whereIn('status', ['requested', 'approved'])->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $student = $request->user('student');
        abort_if($student->deferments()->whereIn('status', ['requested', 'approved'])->exists(), 422, 'You already have a deferment request or an active deferment.');

        $data = $request->validate([
            'sessions' => ['required', 'integer', 'between:1,2'],
            'reason' => ['required', 'string', 'min:20', 'max:2000'],
        ], ['reason.min' => 'Give enough detail for the Registry to decide (at least 20 characters).']);

        $deferment = $student->deferments()->create([...$data, 'session_id' => $this->currentSession()->id, 'source' => 'student']);
        AuditLog::record('deferment.requested', $deferment);

        return back()->with('success', 'Deferment request sent to the Registry. You will see the decision here.');
    }
}
