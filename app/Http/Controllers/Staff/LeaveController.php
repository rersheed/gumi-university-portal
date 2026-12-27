<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LeaveController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Staff/Leave', [
            'requests' => $request->user('staff')->leaveRequests()->with('reviewer:id,title,surname,first_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $staff = $request->user('staff');

        $data = $request->validate([
            'type' => ['required', Rule::in(['annual', 'casual', 'sick', 'study', 'maternity'])],
            'starts_on' => ['required', 'date', 'after_or_equal:today'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $overlap = $staff->leaveRequests()
            ->whereIn('status', ['pending', 'approved'])
            ->where('starts_on', '<=', $data['ends_on'])
            ->where('ends_on', '>=', $data['starts_on'])
            ->exists();

        if ($overlap) {
            return back()->withErrors(['starts_on' => 'These dates overlap a leave request you already have.']);
        }

        $staff->leaveRequests()->create($data);

        return back()->with('success', 'Leave request sent for approval.');
    }

    public function approvals(Request $request): Response
    {
        $staff = $request->user('staff');

        $query = LeaveRequest::query()
            ->with('staff:id,staff_no,title,surname,first_name,other_names,department_id', 'staff.department:id,name')
            ->when(! $staff->hasPermission('leave.approve_all'), fn ($q) => $q->whereHas('staff', fn ($s) => $s->where('department_id', $staff->department_id)))
            ->where('staff_id', '!=', $staff->id)
            ->orderByRaw("status = 'pending' desc")
            ->latest();

        return Inertia::render('Staff/LeaveApprovals', [
            'requests' => $query->limit(100)->get(),
        ]);
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $staff = $request->user('staff');
        abort_if((int) $leaveRequest->staff_id === (int) $staff->id, 403, 'You cannot approve your own leave.');
        abort_unless($staff->hasPermission('leave.approve_all') || (int) $leaveRequest->staff->department_id === (int) $staff->department_id, 403);
        abort_unless($leaveRequest->status === 'pending', 422, 'This request has already been decided.');

        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'comment' => ['nullable', 'string', 'max:255', 'required_if:decision,rejected'],
        ], ['comment.required_if' => 'Give a reason when rejecting a request.']);

        $leaveRequest->update([
            'status' => $data['decision'],
            'review_comment' => $data['comment'] ?? null,
            'reviewed_by' => $staff->id,
            'reviewed_at' => now(),
        ]);
        AuditLog::record("leave.{$data['decision']}", $leaveRequest);

        return back()->with('success', 'Leave request '.$data['decision'].'.');
    }
}
