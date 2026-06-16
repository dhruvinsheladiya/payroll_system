<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\SalarySlip;
use App\Models\User;

class SalarySlipPolicy
{
    /** Download a salary slip — staff can access all, employees only their own. */
    public function download(User $user, SalarySlip $slip): bool
    {
        if ($user->can(Permission::GenerateSlips->value) || $user->can(Permission::ProcessPayroll->value)) {
            return true;
        }

        return $user->can(Permission::ViewOwnData->value)
            && $slip->employee?->user_id === $user->id;
    }
}
