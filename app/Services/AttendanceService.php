<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Multi-session attendance. A day can hold many work sessions (clock-in /
 * clock-out pairs); clocking out does NOT finalize the day — the employee may
 * clock in again later. After every punch the day's `Attendance` summary
 * (first_in, last_out, work/break minutes, late, overtime, status) is
 * recomputed from its sessions.
 */
class AttendanceService
{
    /**
     * Open a new work session. Rejected if a session is already open.
     */
    public function clockIn(Employee $employee): Attendance
    {
        return DB::transaction(function () use ($employee): Attendance {
            $attendance = $this->dayRecord($employee, Carbon::today());

            if ($attendance->isOpen()) {
                throw new AttendanceException('You are already clocked in.');
            }

            $attendance->sessions()->create(['clock_in' => Carbon::now()]);

            return $this->recompute($attendance);
        });
    }

    /**
     * Close the open session. Rejected if no session is open. The day stays
     * open — the employee can clock in again afterwards.
     */
    public function clockOut(Employee $employee): Attendance
    {
        return DB::transaction(function () use ($employee): Attendance {
            $attendance = $employee->attendances()
                ->whereDate('date', Carbon::today())
                ->first();

            $open = $attendance?->openSession();

            if (! $open) {
                throw new AttendanceException('You are not currently clocked in.');
            }

            $now = Carbon::now();
            $open->update([
                'clock_out' => $now,
                'duration_minutes' => $this->minutesBetween($open->clock_in, $now),
            ]);

            return $this->recompute($attendance);
        });
    }

    /**
     * Close a dangling open session (used by the nightly close command) at the
     * given time, then finalize the day's summary. No-op if nothing is open.
     */
    public function closeDanglingSession(Attendance $attendance, CarbonInterface $at): Attendance
    {
        $open = $attendance->openSession();

        if (! $open) {
            return $this->recompute($attendance);
        }

        $open->update([
            'clock_out' => $at,
            'duration_minutes' => $this->minutesBetween($open->clock_in, $at),
        ]);

        return $this->recompute($attendance, ['remarks' => 'Auto-closed: no clock-out']);
    }

    /**
     * Get (or create the skeleton of) today's summary row for the employee.
     * Matched with whereDate because the `date` cast persists midnight time.
     */
    private function dayRecord(Employee $employee, CarbonInterface $date): Attendance
    {
        $attendance = $employee->attendances()->whereDate('date', $date)->first();

        return $attendance ?? $employee->attendances()->create([
            'date' => $date->toDateString(),
            'status' => AttendanceStatus::Present,
        ]);
    }

    /**
     * Recompute the day's summary from its sessions and persist it.
     *
     * @param  array<string, mixed>  $extra  Extra columns to write (e.g. remarks).
     */
    private function recompute(Attendance $attendance, array $extra = []): Attendance
    {
        $sessions = $attendance->sessions()->get();
        $closed = $sessions->whereNotNull('clock_out');
        $hasOpenSession = $sessions->count() > $closed->count();

        $firstIn = $sessions->min('clock_in');
        $lastOut = $closed->max('clock_out');
        $workMinutes = (int) $closed->sum('duration_minutes');

        // Break = wall-clock span of completed work (first_in → last_out) minus
        // the time actually worked, i.e. the gaps between sessions. A still-open
        // session contributes no break until it is closed.
        $spanMinutes = ($firstIn && $lastOut) ? $this->minutesBetween($firstIn, $lastOut) : 0;
        $breakMinutes = max(0, $spanMinutes - $workMinutes);

        $attendance->fill(array_merge([
            'first_in' => $firstIn,
            'last_out' => $lastOut,
            'total_work_minutes' => $workMinutes,
            'total_break_minutes' => $breakMinutes,
            'late_minutes' => $firstIn ? $this->lateMinutes($attendance->date, $firstIn) : 0,
            'overtime_hours' => $this->overtimeHours($workMinutes),
            'status' => $this->statusFor($workMinutes, $hasOpenSession),
        ], $extra))->save();

        // Keep the cached relation in sync so callers (e.g. the API Resource)
        // read the just-persisted session state without a stale re-query.
        $attendance->setRelation('sessions', $sessions);

        return $attendance;
    }

    /** Minutes late relative to the scheduled start, after the grace window. */
    private function lateMinutes(CarbonInterface $date, CarbonInterface $firstIn): int
    {
        $start = Carbon::parse(
            $date->toDateString().' '.config('attendance.work_start_time'),
            config('app.timezone'),
        );
        $graceCutoff = $start->copy()->addMinutes((int) config('attendance.late_grace_minutes'));

        if ($firstIn->lessThanOrEqualTo($graceCutoff)) {
            return 0;
        }

        return (int) round(abs($start->diffInMinutes($firstIn)));
    }

    private function minutesBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) round(abs($from->diffInMinutes($to)));
    }

    /** Worked hours beyond the standard day count as overtime. */
    private function overtimeHours(int $workMinutes): float
    {
        $workHours = $workMinutes / 60;

        return round(max(0, $workHours - (float) config('attendance.overtime_after_hours')), 2);
    }

    /**
     * Status while the day is in flight: an open session means the employee is
     * present and working. Once everything is closed, a full day (≥ half-day
     * threshold of worked hours) stays Present; less than that is Half Day.
     */
    private function statusFor(int $workMinutes, bool $hasOpenSession): AttendanceStatus
    {
        if ($hasOpenSession) {
            return AttendanceStatus::Present;
        }

        return ($workMinutes / 60) >= (float) config('attendance.half_day_hours')
            ? AttendanceStatus::Present
            : AttendanceStatus::HalfDay;
    }
}
