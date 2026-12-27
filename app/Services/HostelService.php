<?php

namespace App\Services;

use App\Models\AcademicSession;
use App\Models\AuditLog;
use App\Models\Hostel;
use App\Models\HostelAllocation;
use App\Models\HostelRoom;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Bed allocation. A student reserves a bed in a hostel of their gender; the bed is held for a few
 * hours while they pay, then released automatically. Paying confirms it (see InvoiceService).
 */
class HostelService
{
    public function __construct(private InvoiceService $invoices)
    {
    }

    /** Unpaid reservations whose hold has passed free their beds. */
    public function releaseExpired(AcademicSession $session): void
    {
        HostelAllocation::query()->where('session_id', $session->id)->where('status', 'reserved')
            ->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->get()->each(fn ($a) => $this->release($a));
    }

    public function release(HostelAllocation $allocation): void
    {
        DB::transaction(function () use ($allocation) {
            $invoice = $allocation->invoice;
            if ($invoice && $invoice->amount_paid <= 0 && $invoice->status === 'pending') {
                $invoice->update(['status' => 'cancelled', 'note' => 'Hostel reservation released']);
            }
            AuditLog::record('hostel.released', $allocation->student, ['room' => $allocation->hostel_room_id, 'bed' => $allocation->bed_no]);
            $allocation->delete();
        });
    }

    public function eligibilityProblem(Student $student, AcademicSession $session): ?string
    {
        return match (true) {
            $student->status !== 'active' => 'Only active students can apply for accommodation.',
            ! $student->gender => 'Your sex is not on record. Ask the Registry or ICT to update your record first.',
            $student->feeClearance($session) === 'none' => 'Pay your school fees first. Accommodation opens to students who have paid.',
            default => null,
        };
    }

    /** Hostels the student may choose from, with free beds. */
    public function availability(AcademicSession $session, ?string $gender): Collection
    {
        return Hostel::query()->where('is_active', true)
            ->whereIn('gender', array_filter([$gender, 'mixed']))
            ->with('rooms')
            ->orderBy('name')
            ->get()
            ->map(function (Hostel $h) use ($session) {
                $rooms = $h->rooms->where('is_available', true);
                $capacity = $rooms->sum('capacity');
                $taken = HostelAllocation::query()->holding()->where('session_id', $session->id)->whereIn('hostel_room_id', $rooms->pluck('id'))->count();

                return [
                    'id' => $h->id, 'name' => $h->name, 'campus' => $h->campus, 'gender' => $h->gender,
                    'price' => $h->price, 'capacity' => $capacity, 'free' => max(0, $capacity - $taken),
                ];
            })
            ->values();
    }

    public function reserve(Student $student, AcademicSession $session, Hostel $hostel, ?HostelRoom $room = null, ?Staff $by = null): HostelAllocation
    {
        if ($problem = $this->eligibilityProblem($student, $session)) {
            throw new RuntimeException($problem);
        }
        if (! $hostel->is_active || ! in_array($hostel->gender, [$student->gender, 'mixed'], true)) {
            throw new RuntimeException("{$hostel->name} is not open to you.");
        }
        $this->releaseExpired($session);

        return DB::transaction(function () use ($student, $session, $hostel, $room, $by) {
            if (HostelAllocation::query()->where('session_id', $session->id)->where('student_id', $student->id)->lockForUpdate()->exists()) {
                throw new RuntimeException('You already have a bed for this session.');
            }

            [$roomId, $bed] = $this->freeBed($session, $hostel, $room) ?? throw new RuntimeException("{$hostel->name} is full. Choose another hostel.");

            $allocation = HostelAllocation::create([
                'session_id' => $session->id,
                'student_id' => $student->id,
                'hostel_room_id' => $roomId,
                'bed_no' => $bed,
                'status' => $hostel->price > 0 ? 'reserved' : 'confirmed',
                'expires_at' => $hostel->price > 0 ? now()->addHours((int) config('university.hostel_hold_hours', 48)) : null,
                'allocated_by' => $by?->id,
            ]);

            if ($hostel->price > 0) {
                $invoice = $this->invoices->findOrCreate($student, 'hostel', $session, collect([[
                    'fee_item_id' => null, 'description' => "Accommodation: {$hostel->name}", 'amount' => $hostel->price,
                ]]));
                $allocation->update(['invoice_id' => $invoice->id]);
            }
            AuditLog::record('hostel.reserved', $student, ['hostel' => $hostel->name, 'room' => $roomId, 'bed' => $bed]);

            return $allocation->load('invoice');
        });
    }

    /** @return array{0: int, 1: int}|null [room id, bed number] */
    private function freeBed(AcademicSession $session, Hostel $hostel, ?HostelRoom $only): ?array
    {
        $rooms = $only ? collect([$only]) : $hostel->rooms()->where('is_available', true)->get();

        foreach ($rooms as $room) {
            $taken = HostelAllocation::query()->where('session_id', $session->id)->where('hostel_room_id', $room->id)
                ->lockForUpdate()->pluck('bed_no')->all();
            for ($bed = 1; $bed <= $room->capacity; $bed++) {
                if (! in_array($bed, $taken, true)) {
                    return [$room->id, $bed];
                }
            }
        }

        return null;
    }
}
