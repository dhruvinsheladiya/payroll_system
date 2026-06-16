<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class AttendanceService
{
    /**
     * Open today's attendance for an employee. Rejects a second clock-in.
     */
    public function clockIn(Employee $employee): Attendance
    {
        $date = Carbon::today();

        $existing = $employee->attendances()->whereDate('date', $date)->first();

        if ($existing && $existing->clock_in) {
            throw new AttendanceException('You have already clocked in today.');
        }

        $now = Carbon::now();

        return $employee->attendances()->create([
            'date' => $date->toDateString(),
            'clock_in' => $now,
            'late_minutes' => $this->lateMinutes($date, $now),
            'overtime_hours' => 0,
            'total_hours' => 0,
            'status' => AttendanceStatus::Present,
        ]);
    }

    /**
     * Close today's attendance, computing hours / overtime / status. Rejects a
     * clock-out with no prior clock-in, or a second clock-out.
     */
    public function clockOut(Employee $employee): Attendance
    {
        $date = Carbon::today();

        $attendance = $employee->attendances()->whereDate('date', $date)->first();

        if (! $attendance || ! $attendance->clock_in) {
            throw new AttendanceException('You need to clock in before clocking out.');
        }

        if ($attendance->clock_out) {
            throw new AttendanceException('You have already clocked out today.');
        }

        $now = Carbon::now();
        $totalHours = $this->hoursBetween($attendance->clock_in, $now);

        $attendance->update([
            'clock_out' => $now,
            'total_hours' => $totalHours,
            'overtime_hours' => $this->overtimeHours($totalHours),
            'status' => $this->statusForHours($totalHours),
        ]);

        return $attendance->refresh();
    }

    /** Minutes late relative to the scheduled start, after the grace window. */
    private function lateMinutes(CarbonInterface $date, CarbonInterface $clockIn): int
    {
        $start = Carbon::parse(
            $date->toDateString().' '.config('attendance.work_start_time'),
            config('app.timezone'),
        );
        $graceCutoff = $start->copy()->addMinutes((int) config('attendance.late_grace_minutes'));

        if ($clockIn->lessThanOrEqualTo($graceCutoff)) {
            return 0;
        }

        return (int) round(abs($start->diffInMinutes($clockIn)));
    }

    private function hoursBetween(CarbonInterface $clockIn, CarbonInterface $clockOut): float
    {
        return round(abs($clockIn->diffInMinutes($clockOut)) / 60, 2);
    }

    private function overtimeHours(float $totalHours): float
    {
        return round(max(0, $totalHours - (float) config('attendance.overtime_after_hours')), 2);
    }

    private function statusForHours(float $totalHours): AttendanceStatus
    {
        return $totalHours >= (float) config('attendance.half_day_hours')
            ? AttendanceStatus::Present
            : AttendanceStatus::HalfDay;
    }
}
