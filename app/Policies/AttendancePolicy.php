<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Attendance;
use App\Models\User;

class AttendancePolicy
{
    /** HR/Admin can list every employee's attendance. */
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ViewReports->value);
    }

    /** Staff see all records; an employee sees only their own. */
    public function view(User $user, Attendance $attendance): bool
    {
        if ($user->can(Permission::ViewReports->value)) {
            return true;
        }

        return $user->can(Permission::ViewOwnData->value)
            && $attendance->employee?->user_id === $user->id;
    }

    /** Marking attendance is an employee self-service action. */
    public function mark(User $user): bool
    {
        return $user->can(Permission::MarkAttendance->value) && $user->employee !== null;
    }
}
