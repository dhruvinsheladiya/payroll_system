<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\PayrollStatus;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Payroll;
use App\Support\DateRange;

class DashboardService
{
    /**
     * Employee self-service metrics, scoped to the employee and date range.
     * Single aggregate query for the attendance figures (no N+1, no collections).
     *
     * @return array<string, mixed>
     */
    public function employeeMetrics(Employee $employee, DateRange $range): array
    {
        $row = $employee->attendances()
            ->whereBetween('date', [$range->startDate(), $range->endDate()])
            ->selectRaw('COUNT(*) as total_working_days')
            ->selectRaw('COALESCE(SUM(status = ?), 0) as present_days', [AttendanceStatus::Present->value])
            ->selectRaw('COALESCE(SUM(status = ?), 0) as leave_days', [AttendanceStatus::Leave->value])
            ->selectRaw('COALESCE(SUM(overtime_hours), 0) as overtime_hours')
            ->first();

        return [
            'total_working_days' => (int) $row->total_working_days,
            'present_days' => (int) $row->present_days,
            'leave_days' => (int) $row->leave_days,
            'overtime_hours' => (float) $row->overtime_hours,
            'latest_slip' => $employee->salarySlips()
                ->where('is_current', true)
                ->latest('generated_at')
                ->first(),
        ];
    }

    /**
     * Organisation-wide HR metrics. Attendance + processed payrolls honour the
     * date range; employee/pending counts are live snapshots.
     *
     * @return array<string, int>
     */
    public function hrMetrics(DateRange $range): array
    {
        return [
            'total_employees' => Employee::active()->count(),
            'total_attendance_records' => Attendance::whereBetween('date', [$range->startDate(), $range->endDate()])->count(),
            'pending_leaves' => Leave::where('status', LeaveStatus::Pending)->count(),
            'processed_payrolls' => Payroll::where('status', PayrollStatus::Completed)
                ->whereBetween('processed_at', [$range->start, $range->end])
                ->count(),
        ];
    }
}
