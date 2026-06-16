<?php

namespace App\Console\Commands;

use App\Enums\AttendanceStatus;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CloseAttendanceCommand extends Command
{
    protected $signature = 'attendance:close {--date= : Date to close (YYYY-MM-DD), defaults to today}';

    protected $description = 'Close the day: mark no-shows Absent and dangling open records Half Day';

    public function handle(): int
    {
        $date = $this->option('date')
            ? Carbon::parse($this->option('date'))->startOfDay()
            : Carbon::today();

        $absent = 0;
        $halfDay = 0;

        Employee::active()->chunkById(200, function ($employees) use ($date, &$absent, &$halfDay): void {
            foreach ($employees as $employee) {
                $attendance = $employee->attendances()->whereDate('date', $date)->first();

                if ($attendance) {
                    // Dangling open record (clocked in, never clocked out) → Half Day.
                    if ($attendance->clock_in && ! $attendance->clock_out) {
                        $attendance->update([
                            'status' => AttendanceStatus::HalfDay,
                            'remarks' => 'Auto-closed: no clock-out',
                        ]);
                        $halfDay++;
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
                    'total_hours' => 0,
                    'overtime_hours' => 0,
                    'late_minutes' => 0,
                    'remarks' => 'Auto-marked absent',
                ]);
                $absent++;
            }
        });

        $this->info("Attendance closed for {$date->toDateString()}: {$absent} marked Absent, {$halfDay} marked Half Day.");

        return self::SUCCESS;
    }
}
