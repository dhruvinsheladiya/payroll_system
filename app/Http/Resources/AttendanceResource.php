<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * A single day's attendance summary, derived from its work sessions. The
 * `employee` block is included only when eager-loaded (the HR/admin listing);
 * the `sessions` block is included only when eager-loaded.
 *
 * @mixin \App\Models\Attendance
 */
class AttendanceResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'date' => $this->date?->toDateString(),
            'first_in' => $this->asDate($this->first_in),
            'last_out' => $this->asDate($this->last_out),
            'total_work_minutes' => $this->total_work_minutes,
            'total_break_minutes' => $this->total_break_minutes,
            'work_hours' => $this->workHours(),
            'break_hours' => $this->breakHours(),
            'late_minutes' => $this->late_minutes,
            'overtime_hours' => $this->overtime_hours,
            'status' => $this->enumValue($this->status),
            // Gated on the relation to avoid an N+1 on the list endpoint; present
            // on the clock in/out response (the service loads sessions there).
            'is_open' => $this->whenLoaded('sessions', fn () => $this->isOpen()),
            'remarks' => $this->remarks,
            'sessions' => $this->whenLoaded('sessions', fn () => $this->sessions->map(fn ($session) => [
                'id' => $session->id,
                'clock_in' => $this->asDate($session->clock_in),
                'clock_out' => $this->asDate($session->clock_out),
                'duration_minutes' => $session->duration_minutes,
            ])),
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => $this->employee->id,
                'employee_code' => $this->employee->employee_code,
                'name' => $this->employee->full_name,
            ]),
        ];
    }
}
