<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * A processed payroll record. Every field is read straight from the stored
 * snapshot — the API never recomputes salary or attendance. The `employee`
 * block and `slip` are included only when their relations are eager-loaded.
 *
 * @mixin \App\Models\Payroll
 */
class PayrollResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'year' => $this->year,
            'month' => $this->month,
            'status' => $this->enumValue($this->status),

            // Salary breakdown (snapshot at generation; see CLAUDE.md §5).
            'earnings' => [
                'basic_salary' => $this->basic_salary,
                'house_allowance' => $this->house_allowance,
                'travel_allowance' => $this->travel_allowance,
                'overtime_amount' => $this->overtime_amount,
            ],
            'deductions' => [
                'leave_deduction' => $this->leave_deduction,
                'tax_amount' => $this->tax_amount,
                'other_deductions' => $this->other_deductions,
            ],
            'net_salary' => $this->net_salary,

            // Attendance summary frozen at generation time.
            'attendance_summary' => [
                'payable_days' => $this->payable_days,
                'present_days' => $this->present_days,
                'absent_days' => $this->absent_days,
                'half_days' => $this->half_days,
                'leave_days' => $this->leave_days,
                'unpaid_leave_days' => $this->unpaid_leave_days,
                'overtime_hours' => $this->overtime_hours,
                'late_count' => $this->late_count,
            ],

            'processed_at' => $this->asDate($this->processed_at),
            'notes' => $this->notes,

            'employee' => $this->whenLoaded('employee', fn () => [
                'id' => $this->employee->id,
                'employee_code' => $this->employee->employee_code,
                'name' => $this->employee->full_name,
            ]),

            // Current slip metadata only — the file path/disk stay server-side.
            'slip' => $this->whenLoaded('currentSlip', fn () => $this->currentSlip ? [
                'slip_number' => $this->currentSlip->slip_number,
                'generated_at' => $this->asDate($this->currentSlip->generated_at),
            ] : null),
        ];
    }
}
