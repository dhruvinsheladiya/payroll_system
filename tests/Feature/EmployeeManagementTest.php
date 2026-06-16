<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;
    private Designation $designation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->department = Department::create(['name' => 'Engineering', 'code' => 'ENG']);
        $this->designation = Designation::create([
            'department_id' => $this->department->id,
            'title' => 'Software Engineer',
        ]);
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::create([
            'name' => 'User '.$role->value,
            'email' => $role->value.'@test.local',
            'password' => 'password',
        ]);
        $user->assignRole($role->value);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Doe',
            'email' => 'jane.doe@test.local',
            'phone' => '+91 9000000099',
            'date_of_joining' => '2026-01-15',
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'employment_type' => EmploymentType::FullTime->value,
            'basic_salary' => 50000,
            'is_active' => '1',
        ], $overrides);
    }

    private function makeEmployee(string $email = 'emp@test.local', string $password = 'secret123'): Employee
    {
        $user = User::create(['name' => 'Existing Emp', 'email' => $email, 'password' => $password]);
        $user->assignRole(UserRole::Employee->value);

        return $user->employee()->create([
            'phone' => '+91 9000000001',
            'date_of_joining' => '2025-01-01',
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'employment_type' => EmploymentType::FullTime,
            'basic_salary' => 40000,
            'is_active' => true,
        ]);
    }

    public function test_hr_can_create_employee_with_user_role_and_auto_code(): void
    {
        $hr = $this->userWithRole(UserRole::HrManager);

        $response = $this->actingAs($hr)->post(route('employees.store'), $this->validPayload());

        $employee = Employee::where('employee_code', 'EMP-0001')->first();
        $this->assertNotNull($employee);
        $response->assertRedirect(route('employees.show', $employee));
        $response->assertSessionHas('temporary_password');

        $this->assertSame('jane.doe@test.local', $employee->user->email);
        $this->assertTrue($employee->user->hasRole(UserRole::Employee->value));
        $this->assertTrue($employee->is_active);
    }

    public function test_employee_role_cannot_access_management(): void
    {
        $employeeUser = $this->userWithRole(UserRole::Employee);

        $this->actingAs($employeeUser)->get(route('employees.index'))->assertForbidden();
        $this->actingAs($employeeUser)->get(route('employees.create'))->assertForbidden();
        $this->actingAs($employeeUser)->post(route('employees.store'), $this->validPayload())->assertForbidden();
    }

    public function test_validation_rejects_bad_input(): void
    {
        $hr = $this->userWithRole(UserRole::HrManager);
        User::create(['name' => 'Taken', 'email' => 'taken@test.local', 'password' => 'password']);

        // Duplicate email + non-positive salary + invalid enum + missing FK
        $this->actingAs($hr)->post(route('employees.store'), $this->validPayload([
            'email' => 'taken@test.local',
            'basic_salary' => 0,
            'employment_type' => 'wizard',
            'department_id' => '',
        ]))->assertSessionHasErrors(['email', 'basic_salary', 'employment_type', 'department_id']);

        // Designation that does not belong to the chosen department
        $otherDept = Department::create(['name' => 'Sales', 'code' => 'SAL']);
        $this->actingAs($hr)->post(route('employees.store'), $this->validPayload([
            'email' => 'fresh@test.local',
            'department_id' => $otherDept->id,
        ]))->assertSessionHasErrors(['designation_id']);
    }

    public function test_hr_can_update_employee(): void
    {
        $hr = $this->userWithRole(UserRole::HrManager);
        $employee = $this->makeEmployee();

        $this->actingAs($hr)->put(route('employees.update', $employee), $this->validPayload([
            'name' => 'Renamed Person',
            'email' => 'renamed@test.local',
            'basic_salary' => 75000,
        ]))->assertRedirect(route('employees.show', $employee));

        $employee->refresh();
        $this->assertSame('Renamed Person', $employee->user->name);
        $this->assertSame('renamed@test.local', $employee->user->email);
        $this->assertSame('75000.00', $employee->basic_salary);
    }

    public function test_hr_can_archive_and_restore_profile(): void
    {
        $hr = $this->userWithRole(UserRole::HrManager);
        $employee = $this->makeEmployee();

        // Archive
        $this->actingAs($hr)->delete(route('employees.destroy', $employee))
            ->assertRedirect(route('employees.index'));
        $this->assertSoftDeleted($employee);

        // Active index excludes it; archived list includes it.
        // (Assert on the employee's name — the archive flash message contains the code.)
        $this->actingAs($hr)->get(route('employees.index'))->assertDontSee($employee->user->name);
        $this->actingAs($hr)->get(route('employees.archived'))->assertSee($employee->employee_code);

        // Restore
        $this->actingAs($hr)->put(route('employees.restore', $employee))
            ->assertRedirect(route('employees.show', $employee));
        $this->assertNotSoftDeleted($employee);
    }

    public function test_employee_cannot_archive(): void
    {
        $employeeUser = $this->userWithRole(UserRole::Employee);
        $employee = $this->makeEmployee();

        $this->actingAs($employeeUser)->delete(route('employees.destroy', $employee))->assertForbidden();
    }

    public function test_super_admin_can_archive(): void
    {
        $admin = $this->userWithRole(UserRole::SuperAdmin);
        $employee = $this->makeEmployee();

        $this->actingAs($admin)->delete(route('employees.destroy', $employee))
            ->assertRedirect(route('employees.index'));
        $this->assertSoftDeleted($employee);
    }

    public function test_archived_employee_login_still_works_but_profile_hidden(): void
    {
        $employee = $this->makeEmployee('archived@test.local', 'secret123');
        $employee->delete(); // archive the profile only

        // Login (the user) still works
        $this->post('/login', ['email' => 'archived@test.local', 'password' => 'secret123'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($employee->user->fresh());

        // The profile is hidden from the active listing
        $hr = $this->userWithRole(UserRole::HrManager);
        $this->actingAs($hr)->get(route('employees.index'))->assertDontSee($employee->employee_code);
    }
}
