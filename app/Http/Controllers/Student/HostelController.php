<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\Page;
use App\Services\HostelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Accommodation: reservation, room status and room mates. */
class HostelController extends Controller
{
    public function __construct(private HostelService $hostels)
    {
    }

    public function index(Request $request): Response
    {
        $student = $request->user('student');
        $session = $this->currentSession();
        $this->hostels->releaseExpired($session);

        $allocation = HostelAllocation::query()->where('session_id', $session->id)->where('student_id', $student->id)
            ->with(['room.hostel', 'invoice'])->first();

        $roommates = $allocation ? HostelAllocation::query()->holding()
            ->where('session_id', $session->id)
            ->where('hostel_room_id', $allocation->hostel_room_id)
            ->where('student_id', '!=', $student->id)
            ->with('student.programme:id,name,award')
            ->orderBy('bed_no')
            ->get()
            ->map(fn ($a) => [
                'bed' => $a->bed_no, 'name' => $a->student->full_name, 'matric_no' => $a->student->matric_no,
                'programme' => $a->student->programme->display_name, 'level' => $a->student->current_level, 'phone' => $a->student->phone,
            ]) : collect();

        return Inertia::render('Student/Hostel', [
            'session' => $session->name,
            'eligible' => $this->hostels->eligibilityProblem($student, $session),
            'allocation' => $allocation ? [
                'hostel' => $allocation->room->hostel->name,
                'room' => $allocation->room->label,
                'bed' => $allocation->bed_no,
                'capacity' => $allocation->room->capacity,
                'status' => $allocation->status,
                'expires_at' => $allocation->expires_at?->format('j M Y, g:i a'),
                'price' => $allocation->invoice?->amount ?? $allocation->room->hostel->price,
                'invoice' => $allocation->invoice?->only(['reference', 'status']),
            ] : null,
            'roommates' => $roommates,
            'hostels' => $allocation ? [] : $this->hostels->availability($session, $student->gender),
            'rules' => Page::text('hostel-rules')?->body,
            'holdHours' => config('university.hostel_hold_hours'),
        ]);
    }

    public function reserve(Request $request): RedirectResponse
    {
        $data = $request->validate(['hostel_id' => ['required', 'exists:hostels,id']]);

        try {
            $allocation = $this->hostels->reserve($request->user('student'), $this->currentSession(), Hostel::findOrFail($data['hostel_id']));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return $allocation->invoice
            ? redirect()->route('payments.checkout', $allocation->invoice)
            : back()->with('success', 'Bed allocated.');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $allocation = HostelAllocation::query()->where('session_id', $this->currentSession()->id)
            ->where('student_id', $request->user('student')->id)->where('status', 'reserved')->firstOrFail();

        $this->hostels->release($allocation);

        return back()->with('success', 'Reservation cancelled. The bed is free for others.');
    }
}
