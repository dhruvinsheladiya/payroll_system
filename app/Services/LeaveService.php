<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;

class LeaveService
{
    /**
     * Submit a leave request (Pending). total_days is the inclusive span.
     *
     * @param  array<string, mixed>  $data
     */
    public function apply(Employee $employee, array $data): Leave
    {
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);

        return $employee->leaves()->create([
            'leave_type' => $data['leave_type'],
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'total_days' => (int) $start->diffInDays($end) + 1,
            'reason' => $data['reason'],
            'status' => LeaveStatus::Pending,
        ]);
    }

    /**
     * Approve a leave and write Leave-status attendance rows across the span.
     * Approval + attendance writes are atomic.
     */
    public function approve(Leave $leave, User $approver): Leave
    {
        return DB::transaction(function () use ($leave, $approver): Leave {
            $leave->update([
                'status' => LeaveStatus::Approved,
                'approved_by' => $approver->id,
                'approved_at' => Carbon::now(),
            ]);

            foreach (CarbonPeriod::create($leave->start_date, $leave->end_date) as $day) {
                $attendance = Attendance::updateOrCreate(
                    ['employee_id' => $leave->employee_id, 'date' => $day->toDateString()],
                    [
                        'status' => AttendanceStatus::Leave,
                        'first_in' => null,
                        'last_out' => null,
                        'total_work_minutes' => 0,
                        'total_break_minutes' => 0,
                        'overtime_hours' => 0,
                        'late_minutes' => 0,
                        'remarks' => "On approved leave #{$leave->id}",
                    ],
                );

                // Drop any sessions so the Leave summary stays consistent.
                $attendance->sessions()->delete();
            }

            // NOTE (Step 11): the leave-status-change Observer records the
            // old/new status (and acting user) here.

            return $leave->refresh();
        });
    }

    /** Reject a leave. No attendance rows are written. */
    public function reject(Leave $leave, User $approver, ?string $note = null): Leave
    {
        $leave->update([
            'status' => LeaveStatus::Rejected,
            'approved_by' => $approver->id,
            'approved_at' => Carbon::now(),
            'decision_note' => $note,
        ]);

        // NOTE (Step 11): the leave-status-change Observer records the change here.

        return $leave->refresh();
    }
}
