<?php

namespace App\Console\Commands;

use App\Enums\AttendanceStatus;
use App\Models\Employee;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CloseAttendanceCommand extends Command
{
    protected $signature = 'attendance:close {--date= : Date to close (YYYY-MM-DD), defaults to today}';

    protected $description = 'Close the day: close dangling open sessions, finalize summaries, mark no-shows Absent';

    public function handle(AttendanceService $service): int
    {
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : Carbon::today();

        // Close open sessions at "now" for today, or the end of the target day
        // when finalizing a past date.
        $closeAt = $date->isToday() ? Carbon::now() : $date->copy()->endOfDay();

        $absent = 0;
        $closed = 0;

        Employee::active()->chunkById(200, function ($employees) use ($service, $date, $closeAt, &$absent, &$closed): void {
            foreach ($employees as $employee) {
                $attendance = $employee->attendances()
                    ->whereDate('date', $date)
                    ->with('sessions')
                    ->first();

                if ($attendance) {
                    // Dangling open session (clocked in, never clocked out) → close
                    // it and recompute the day's summary from the now-complete set.
                    if ($attendance->isOpen()) {
                        $service->closeDanglingSession($attendance, $closeAt);
                        $closed++;
                    }

                    continue;
                }

                // No record. Skip employees on approved leave (leave rows are
                // written on approval); everyone else is a no-show → Absent.
                $onLeave = $employee->leaves()
                    ->approved()
                    ->where('start_date', '<=', $date->toDateString())
                    ->where('end_date', '>=', $date->toDateString())
                    ->exists();

                if ($onLeave) {
                    continue;
                }

                $employee->attendances()->create([
                    'date' => $date->toDateString(),
                    'status' => AttendanceStatus::Absent,
                    'total_work_minutes' => 0,
                    'total_break_minutes' => 0,
                    'overtime_hours' => 0,
                    'late_minutes' => 0,
                    'remarks' => 'Auto-marked absent',
                ]);
                $absent++;
            }
        });

        $this->info("Attendance closed for {$date->toDateString()}: {$absent} marked Absent, {$closed} dangling session(s) closed.");

        return self::SUCCESS;
    }
}
