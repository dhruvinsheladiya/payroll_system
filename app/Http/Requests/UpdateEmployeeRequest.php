<?php

namespace App\Http\Requests;

use App\Enums\EmploymentType;
use App\Enums\Permission;
use App\Models\Designation;
use App\Models\Employee;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::ManageEmployees->value) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Employee $employee */
        $employee = $this->route('employee');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_joining' => ['required', 'date'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'designation_id' => ['required', 'integer', 'exists:designations,id'],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'basic_salary' => ['required', 'numeric', 'gt:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->filled('department_id') && $this->filled('designation_id')) {
                $belongs = Designation::where('id', $this->integer('designation_id'))
                    ->where('department_id', $this->integer('department_id'))
                    ->exists();

                if (! $belongs) {
                    $validator->errors()->add(
                        'designation_id',
                        'The selected designation does not belong to the chosen department.'
                    );
                }
            }
        });
    }
}
