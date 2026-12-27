<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\Student;
use App\Services\HostelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/** Student Affairs: hostels, rooms and bed allocations. */
class HostelController extends Controller
{
    public function __construct(private HostelService $hostels)
    {
    }

    public function index(Request $request): Response
    {
        $session = $this->currentSession();
        $this->hostels->releaseExpired($session);

        $hostels = Hostel::query()->withCount('rooms')->with('rooms')->orderBy('name')->get();
        $holding = HostelAllocation::query()->holding()->where('session_id', $session->id)->get()->groupBy('hostel_room_id');
        $selected = $hostels->firstWhere('id', $request->integer('hostel')) ?? $hostels->first();

        return Inertia::render('Staff/Hostels', [
            'session' => $session->name,
            'hostels' => $hostels->map(fn ($h) => [
                'id' => $h->id, 'name' => $h->name, 'gender' => $h->gender, 'campus' => $h->campus, 'price' => $h->price, 'is_active' => $h->is_active,
                'rooms' => $h->rooms_count,
                'capacity' => $h->rooms->where('is_available', true)->sum('capacity'),
                'occupied' => $h->rooms->sum(fn ($r) => ($holding[$r->id] ?? collect())->count()),
            ]),
            'selected' => $selected ? [
                'id' => $selected->id,
                'name' => $selected->name,
                'rooms' => $selected->rooms->map(fn ($r) => [
                    'id' => $r->id, 'block' => $r->block, 'room_no' => $r->room_no, 'capacity' => $r->capacity, 'is_available' => $r->is_available,
                    'occupants' => HostelAllocation::query()->where('session_id', $session->id)->where('hostel_room_id', $r->id)
                        ->with('student:id,matric_no,surname,first_name,other_names')->orderBy('bed_no')->get()
                        ->map(fn ($a) => ['id' => $a->id, 'bed' => $a->bed_no, 'status' => $a->status, 'name' => $a->student->full_name, 'matric_no' => $a->student->matric_no]),
                ]),
            ] : null,
        ]);
    }

    public function storeHostel(Request $request): RedirectResponse
    {
        Hostel::create($this->validateHostel($request));

        return back()->with('success', 'Hostel added. Now add its rooms.');
    }

    public function updateHostel(Request $request, Hostel $hostel): RedirectResponse
    {
        $hostel->update($this->validateHostel($request));

        return back()->with('success', 'Hostel updated.');
    }

    /** Adds a run of rooms in one go, e.g. Block A rooms 1 to 40, four beds each. */
    public function storeRooms(Request $request, Hostel $hostel): RedirectResponse
    {
        $data = $request->validate([
            'block' => ['required', 'string', 'max:20'],
            'from' => ['required', 'integer', 'min:1', 'max:999'],
            'to' => ['required', 'integer', 'gte:from', 'max:999'],
            'capacity' => ['required', 'integer', 'between:1,12'],
            'prefix' => ['nullable', 'string', 'max:5'],
        ]);
        abort_if($data['to'] - $data['from'] > 300, 422, 'Add at most 300 rooms at a time.');

        $added = 0;
        for ($n = $data['from']; $n <= $data['to']; $n++) {
            $room = HostelRoom::firstOrCreate(
                ['hostel_id' => $hostel->id, 'block' => strtoupper($data['block']), 'room_no' => ($data['prefix'] ?? '').$n],
                ['capacity' => $data['capacity']]
            );
            $added += $room->wasRecentlyCreated ? 1 : 0;
        }

        return back()->with('success', "{$added} rooms added to {$hostel->name}.");
    }

    public function updateRoom(Request $request, HostelRoom $room): RedirectResponse
    {
        $room->update($request->validate(['capacity' => ['required', 'integer', 'between:1,12'], 'is_available' => ['boolean']]));

        return back()->with('success', 'Room updated.');
    }

    public function allocate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'matric_no' => ['required', 'exists:students,matric_no'],
            'room_id' => ['required', 'exists:hostel_rooms,id'],
        ], ['matric_no.exists' => 'No student has that matric number.']);

        $room = HostelRoom::with('hostel')->findOrFail($data['room_id']);
        $student = Student::where('matric_no', strtoupper(trim($data['matric_no'])))->firstOrFail();

        try {
            $this->hostels->reserve($student, $this->currentSession(), $room->hostel, $room, $request->user('staff'));
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "{$student->matric_no} allocated to {$room->label}. They must pay the accommodation fee to confirm it.");
    }

    public function release(HostelAllocation $allocation): RedirectResponse
    {
        abort_if($allocation->invoice && $allocation->invoice->amount_paid > 0, 422, 'This bed has been paid for. Refunds and moves are handled by the Bursary first.');
        $this->hostels->release($allocation);

        return back()->with('success', 'Bed released.');
    }

    private function validateHostel(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['male', 'female', 'mixed'])],
            'campus' => ['nullable', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);
    }
}
