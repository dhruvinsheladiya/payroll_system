<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Per-day attendance summary. The day is made of one or more
 * {@see AttendanceSession} rows; the columns here (first_in, last_out, totals,
 * status…) are recomputed from those sessions by the AttendanceService.
 */
class Attendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'date',
        'first_in',
        'last_out',
        'total_work_minutes',
        'total_break_minutes',
        'late_minutes',
        'overtime_hours',
        'status',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'first_in' => 'datetime',
            'last_out' => 'datetime',
            'total_work_minutes' => 'integer',
            'total_break_minutes' => 'integer',
            'late_minutes' => 'integer',
            'overtime_hours' => 'decimal:2',
            'status' => AttendanceStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** All work sessions for the day, oldest first. */
    public function sessions(): HasMany
    {
        return $this->hasMany(AttendanceSession::class)->orderBy('clock_in');
    }

    /** The currently open session (clocked in, not yet out), if any. */
    public function openSession(): ?AttendanceSession
    {
        return $this->sessions->firstWhere('clock_out', null);
    }

    /** Whether the employee is currently clocked in for the day. */
    public function isOpen(): bool
    {
        return $this->openSession() !== null;
    }

    /** Worked time as decimal hours (for display/reports). */
    public function workHours(): float
    {
        return round($this->total_work_minutes / 60, 2);
    }

    /** Break time as decimal hours (for display). */
    public function breakHours(): float
    {
        return round($this->total_break_minutes / 60, 2);
    }
}
