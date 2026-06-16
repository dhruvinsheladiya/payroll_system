<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(Permission::ManageEmployees->value);
    }

    public function view(User $user, Employee $employee): bool
    {
        return $user->can(Permission::ManageEmployees->value);
    }

    public function create(User $user): bool
    {
        return $user->can(Permission::ManageEmployees->value);
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->can(Permission::ManageEmployees->value);
    }

    /** Archive (soft delete) requires the dedicated permission. */
    public function delete(User $user, Employee $employee): bool
    {
        return $user->can(Permission::ArchiveEmployees->value);
    }

    /** Listing archived employees. */
    public function viewArchived(User $user): bool
    {
        return $user->can(Permission::ArchiveEmployees->value);
    }

    public function restore(User $user, Employee $employee): bool
    {
        return $user->can(Permission::ArchiveEmployees->value);
    }
}
