<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Attendance business rules
    |--------------------------------------------------------------------------
    |
    | All attendance thresholds live here — never hardcode them in services.
    | Times are interpreted in the application timezone (config/app.php).
    |
    */

    // Scheduled start of the working day (HH:MM, 24h).
    'work_start_time' => env('ATTENDANCE_WORK_START', '09:30'),

    // Minutes of grace after the start time before a clock-in counts as late.
    'late_grace_minutes' => (int) env('ATTENDANCE_LATE_GRACE', 15),

    // Standard paid working hours in a full day.
    'standard_hours' => (float) env('ATTENDANCE_STANDARD_HOURS', 8),

    // Worked hours at/above this count as a full Present day; below it is Half Day.
    'half_day_hours' => (float) env('ATTENDANCE_HALF_DAY_HOURS', 4),

    // Worked hours beyond this threshold are counted as overtime.
    'overtime_after_hours' => (float) env('ATTENDANCE_OVERTIME_AFTER', 8),

];
