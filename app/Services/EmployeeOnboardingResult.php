<?php

namespace App\Services;

use App\Models\Employee;

/**
 * Result of onboarding an employee: the created profile plus the one-time
 * temporary password to hand to the new hire.
 */
final class EmployeeOnboardingResult
{
    public function __construct(
        public readonly Employee $employee,
        public readonly string $temporaryPassword,
    ) {
    }
}
