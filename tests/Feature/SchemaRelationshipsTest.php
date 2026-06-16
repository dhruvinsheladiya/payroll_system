<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaRelationshipsTest extends TestCase
{
    use RefreshDatabase;

    private function makeEmployee(string $email): Employee
    {
        $department = Department::firstOrCreate(
            ['code' => 'ENG'],
            ['name' => 'Engineering']
        );
        $designation = Designation::firstOrCreate(
            ['department_id' => $department->id, 'title' => 'Developer']
        );
        $user = User::create([
            'name' => 'Test '.$email,
            'email' => $email,
            'password' => 'password',
            'role' => UserRole::Employee,
        ]);

        return Employee::create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'designation_id' => $designation->id,
            'employment_type' => EmploymentType::FullTime,
            'basic_salary' => 50000,
            'date_of_joining' => '2026-01-01',
        ]);
    }

    public function test_employee_code_is_auto_generated_sequentially(): void
    {
        $first = $this->makeEmployee('a@example.com');
        $second = $this->makeEmployee('b@example.com');

        $this->assertSame('EMP-0001', $first->employee_code);
        $this->assertSame('EMP-0002', $second->employee_code);
    }

    public function test_archived_employee_codes_are_never_reused(): void
    {
        $first = $this->makeEmployee('a@example.com');
        $first->delete(); // soft delete / archive

        $second = $this->makeEmployee('b@example.com');

        $this->assertSoftDeleted($first);
        $this->assertSame('EMP-0002', $second->employee_code);
    }

    public function test_relationships_and_enum_casts(): void
    {
        $employee = $this->makeEmployee('a@example.com');

        // Enum cast
        $this->assertInstanceOf(EmploymentType::class, $employee->employment_type);
        $this->assertSame(EmploymentType::FullTime, $employee->employment_type);

        // Money decimal cast (string with 2 decimals)
        $this->assertSame('50000.00', $employee->basic_salary);

        // Bidirectional relationships
        $this->assertSame($employee->user->id, $employee->user_id);
        $this->assertInstanceOf(UserRole::class, $employee->user->role);
        $this->assertTrue($employee->department->employees->contains($employee));
        $this->assertTrue($employee->designation->employees->contains($employee));
        $this->assertSame($employee->id, $employee->user->employee->id);

        // Accessor pulling name/email from the linked user
        $this->assertSame($employee->user->name, $employee->full_name);
        $this->assertSame('a@example.com', $employee->email);
    }
}
