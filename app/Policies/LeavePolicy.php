<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Leave;
use App\Models\User;

class LeavePolicy
{
    /** HR/Admin can list every employee's leave requests. */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ApproveLeave->value);
    }

    /** Staff see all; an employee sees only their own. */
    public function view(User $user, Leave $leave): bool
    {
        if ($user->can(Permission::ApproveLeave->value)) {
            return true;
        }

        return $user->can(Permission::ViewOwnData->value)
            && $leave->employee?->user_id === $user->id;
    }

    /** Applying for leave is an employee self-service action. */
    public function create(User $user): bool
    {
        return $user->can(Permission::ApplyLeave->value) && $user->employee !== null;
    }

    public function approve(User $user, Leave $leave): bool
    {
        return $user->can(Permission::ApproveLeave->value);
    }

    public function reject(User $user, Leave $leave): bool
    {
        return $user->can(Permission::RejectLeave->value);
    }
}
