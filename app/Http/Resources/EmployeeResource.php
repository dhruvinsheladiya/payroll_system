<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Employment profile. Name/email are read from the linked user (identity), so
 * the `user` relation is expected to be eager-loaded by the controller.
 * Department/designation are nested only when loaded.
 *
 * @mixin \App\Models\Employee
 */
class EmployeeResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_code' => $this->employee_code,
            'name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'date_of_joining' => $this->date_of_joining?->toDateString(),
            'employment_type' => $this->enumValue($this->employment_type),
            'basic_salary' => $this->basic_salary,
            'is_active' => $this->is_active,
            'department' => $this->whenLoaded('department', fn () => [
                'id' => $this->department->id,
                'name' => $this->department->name,
                'code' => $this->department->code,
            ]),
            'designation' => $this->whenLoaded('designation', fn () => [
                'id' => $this->designation->id,
                'title' => $this->designation->title,
            ]),
        ];
    }
}
