<?php

namespace App\Observers;

use App\Models\Employee;
use App\Support\Audit;
use Illuminate\Support\Arr;

class EmployeeObserver
{
    /**
     * Audit profile changes and salary changes (only the changed attributes).
     * Creation is not audited (avoids seeder/onboarding noise).
     */
    public function updated(Employee $employee): void
    {
        $changedKeys = array_keys(Arr::except($employee->getChanges(), ['updated_at']));

        if ($changedKeys === []) {
            return;
        }

        // Salary change gets its own dedicated event.
        if (in_array('basic_salary', $changedKeys, true)) {
            Audit::log(
                $employee,
                'salary_changed',
                ['basic_salary' => $employee->getOriginal('basic_salary')],
                ['basic_salary' => $employee->getAttribute('basic_salary')],
            );
        }

        // Remaining profile changes.
        $profileKeys = array_values(array_diff($changedKeys, ['basic_salary']));

        if ($profileKeys !== []) {
            $old = [];
            $new = [];
            foreach ($profileKeys as $key) {
                $old[$key] = $employee->getOriginal($key);
                $new[$key] = $employee->getAttribute($key);
            }

            Audit::log($employee, 'employee_updated', $old, $new);
        }
    }
}
