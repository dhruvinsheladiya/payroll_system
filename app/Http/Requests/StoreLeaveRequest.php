<?php

namespace App\Http\Requests;

use App\Enums\LeaveType;
use App\Enums\Permission;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->can(Permission::ApplyLeave->value) ?? false)
            && $this->user()?->employee !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'leave_type' => ['required', Rule::enum(LeaveType::class)],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            // Skip the overlap check if the dates themselves are invalid.
            if ($validator->errors()->hasAny(['start_date', 'end_date'])) {
                return;
            }

            $employee = $this->user()?->employee;

            if ($employee === null) {
                return;
            }

            // Query guard: reject overlap with any pending/approved leave.
            $overlaps = $employee->leaves()
                ->blocking()
                ->overlapping($this->date('start_date')->toDateString(), $this->date('end_date')->toDateString())
                ->exists();

            if ($overlaps) {
                $validator->errors()->add(
                    'start_date',
                    'You already have a pending or approved leave overlapping these dates.'
                );
            }
        });
    }
}
