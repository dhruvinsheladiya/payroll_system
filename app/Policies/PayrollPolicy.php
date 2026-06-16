<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Payroll;
use App\Models\User;

class PayrollPolicy
{
    /** HR/Admin can list and generate payroll. */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ProcessPayroll->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ProcessPayroll->value);
    }

    public function view(User $user, Payroll $payroll): bool
    {
        if ($user->can(Permission::ProcessPayroll->value) || $user->can(Permission::ViewReports->value)) {
            return true;
        }

        return $user->can(Permission::ViewOwnData->value)
            && $payroll->employee?->user_id === $user->id;
    }
}
