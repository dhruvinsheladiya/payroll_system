<?php

namespace App\Http\Requests\Api;

use App\Enums\Permission;

class StoreAttendanceRequest extends ApiFormRequest
{
    /**
     * Mirrors AttendancePolicy::mark — a self-service action requiring the
     * employee profile.
     */
    public function authorize(): bool
    {
        return ($this->user()?->can(Permission::MarkAttendance->value) ?? false)
            && $this->user()?->employee !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Which side of the clock to punch.
            'action' => ['required', 'string', 'in:in,out'],
        ];
    }

    /** The requested clock action: `in` or `out`. */
    public function action(): string
    {
        return (string) $this->input('action');
    }
}
