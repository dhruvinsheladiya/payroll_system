<?php

namespace App\Http\Requests;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;

class GeneratePayrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::ProcessPayroll->value) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['force' => $this->boolean('force')]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'force' => ['required', 'boolean'],
        ];
    }
}
