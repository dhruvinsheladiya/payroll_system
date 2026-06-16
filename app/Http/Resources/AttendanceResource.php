<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * A single attendance record. The `employee` block is included only when the
 * relation is eager-loaded (i.e. the HR/admin "all employees" listing).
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
            'clock_in' => $this->asDate($this->clock_in),
            'clock_out' => $this->asDate($this->clock_out),
            'total_hours' => $this->total_hours,
            'late_minutes' => $this->late_minutes,
            'overtime_hours' => $this->overtime_hours,
            'status' => $this->enumValue($this->status),
            'remarks' => $this->remarks,
            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => $this->employee->id,
                'employee_code' => $this->employee->employee_code,
                'name' => $this->employee->full_name,
            ]),
        ];
    }
}
