<?php

namespace Tests\Feature\Api;

use App\Enums\EmploymentType;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveApiTest extends TestCase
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

    private function makeEmployee(string $email = 'emp@test.local'): Employee
    {
        $user = User::create(['name' => 'Emp '.$email, 'email' => $email, 'password' => 'password']);
        $user->assignRole(UserRole::Employee->value);

        return $user->employee()->create([
            'date_of_joining' => '2025-01-01',
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'employment_type' => EmploymentType::FullTime,
            'basic_salary' => 50000,
            'is_active' => true,
        ]);
    }

    private function token(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'leave_type' => LeaveType::Casual->value,
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-17',
            'reason' => 'Family function',
        ], $overrides);
    }

    public function test_leave_request_requires_authentication(): void
    {
        $this->postJson('/api/leave-request', $this->payload())->assertUnauthorized();
    }

    public function test_hr_without_apply_leave_permission_is_forbidden(): void
    {
        $hr = User::create(['name' => 'HR', 'email' => 'hr@test.local', 'password' => 'password']);
        $hr->assignRole(UserRole::HrManager->value);

        $this->withToken($this->token($hr))->postJson('/api/leave-request', $this->payload())
            ->assertForbidden();
    }

    public function test_employee_can_apply_and_total_days_computed(): void
    {
        $employee = $this->makeEmployee();

        $response = $this->withToken($this->token($employee->user))
            ->postJson('/api/leave-request', $this->payload());

        $response->assertCreated()
            ->assertJson(['success' => true, 'message' => 'Leave request submitted.'])
            ->assertJsonPath('data.status', LeaveStatus::Pending->value)
            ->assertJsonPath('data.total_days', 3)
            ->assertJsonStructure(['data' => ['id', 'leave_type', 'start_date', 'end_date', 'reason']]);

        $this->assertSame(1, $employee->leaves()->count());
    }

    public function test_overlapping_request_is_rejected_with_422(): void
    {
        $employee = $this->makeEmployee();
        $employee->leaves()->create([
            'leave_type' => LeaveType::Casual,
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-17',
            'total_days' => 3,
            'reason' => 'Existing',
            'status' => LeaveStatus::Approved,
        ]);

        $this->withToken($this->token($employee->user))
            ->postJson('/api/leave-request', $this->payload([
                'start_date' => '2026-06-16',
                'end_date' => '2026-06-18',
            ]))
            ->assertStatus(422)
            ->assertJson(['success' => false])
            ->assertJsonValidationErrors(['start_date']);

        $this->assertSame(1, $employee->leaves()->count());
    }

    public function test_validation_rejects_bad_dates(): void
    {
        $employee = $this->makeEmployee();

        $this->withToken($this->token($employee->user))
            ->postJson('/api/leave-request', $this->payload([
                'start_date' => '2026-06-17',
                'end_date' => '2026-06-15',
                'reason' => '',
            ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['end_date', 'reason']);

        $this->assertSame(0, $employee->leaves()->count());
    }
}
