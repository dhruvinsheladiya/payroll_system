<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single work session: one clock-in/clock-out pair. While the session is
 * open `clock_out` and `duration_minutes` are null. A day's `Attendance`
 * summary is recomputed from all of its sessions by the AttendanceService.
 */
class AttendanceSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_id',
        'clock_in',
        'clock_out',
        'duration_minutes',
    ];

    protected function casts(): array
    {
        return [
            'clock_in' => 'datetime',
            'clock_out' => 'datetime',
            'duration_minutes' => 'integer',
        ];
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /** A session with a clock-in but no clock-out yet. */
    public function isOpen(): bool
    {
        return $this->clock_out === null;
    }
}
