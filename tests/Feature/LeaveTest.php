<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentType;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaveTest extends TestCase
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

    private function makeEmployee(string $email = 'a@test.local'): Employee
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

    private function hrUser(): User
    {
        $user = User::create(['name' => 'HR', 'email' => 'hr@test.local', 'password' => 'password']);
        $user->assignRole(UserRole::HrManager->value);

        return $user;
    }

    private function makeLeave(Employee $employee, string $start, string $end, LeaveStatus $status = LeaveStatus::Pending): Leave
    {
        return $employee->leaves()->create([
            'leave_type' => LeaveType::Casual,
            'start_date' => $start,
            'end_date' => $end,
            'total_days' => 1,
            'reason' => 'Test',
            'status' => $status,
        ]);
    }

    public function test_apply_succeeds_and_computes_total_days(): void
    {
        $employee = $this->makeEmployee();

        $this->actingAs($employee->user)->post(route('leaves.store'), [
            'leave_type' => LeaveType::Casual->value,
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-17',
            'reason' => 'Family function',
        ])->assertRedirect(route('leaves.me'));

        $leave = $employee->leaves()->firstOrFail();
        $this->assertSame(LeaveStatus::Pending, $leave->status);
        $this->assertSame(3, $leave->total_days);
    }

    public function test_overlapping_request_is_rejected(): void
    {
        $employee = $this->makeEmployee();
        $this->makeLeave($employee, '2026-06-15', '2026-06-17', LeaveStatus::Approved);

        $this->actingAs($employee->user)->post(route('leaves.store'), [
            'leave_type' => LeaveType::Sick->value,
            'start_date' => '2026-06-16',
            'end_date' => '2026-06-18',
            'reason' => 'Overlaps existing',
        ])->assertSessionHasErrors(['start_date']);

        $this->assertSame(1, $employee->leaves()->count());
    }

    public function test_end_date_before_start_date_is_rejected(): void
    {
        $employee = $this->makeEmployee();

        $this->actingAs($employee->user)->post(route('leaves.store'), [
            'leave_type' => LeaveType::Casual->value,
            'start_date' => '2026-06-17',
            'end_date' => '2026-06-15',
            'reason' => 'Backwards',
        ])->assertSessionHasErrors(['end_date']);

        $this->assertSame(0, $employee->leaves()->count());
    }

    public function test_hr_approval_flips_status_and_writes_leave_attendance(): void
    {
        $employee = $this->makeEmployee();
        $hr = $this->hrUser();
        $leave = $this->makeLeave($employee, '2026-06-15', '2026-06-17');

        $this->actingAs($hr)->post(route('leaves.approve', $leave))->assertRedirect();

        $leave->refresh();
        $this->assertSame(LeaveStatus::Approved, $leave->status);
        $this->assertSame($hr->id, $leave->approved_by);
        $this->assertNotNull($leave->approved_at);

        // One Leave-status attendance row per covered day (15, 16, 17).
        $attendance = $employee->attendances()->get();
        $this->assertCount(3, $attendance);
        $attendance->each(fn ($a) => $this->assertSame(AttendanceStatus::Leave, $a->status));
    }

    public function test_rejection_writes_no_attendance(): void
    {
        $employee = $this->makeEmployee();
        $hr = $this->hrUser();
        $leave = $this->makeLeave($employee, '2026-06-15', '2026-06-17');

        $this->actingAs($hr)->post(route('leaves.reject', $leave), ['decision_note' => 'Not enough cover'])
            ->assertRedirect();

        $leave->refresh();
        $this->assertSame(LeaveStatus::Rejected, $leave->status);
        $this->assertSame('Not enough cover', $leave->decision_note);
        $this->assertSame(0, $employee->attendances()->count());
    }

    public function test_employee_cannot_approve_or_view_all(): void
    {
        $employee = $this->makeEmployee();
        $other = $this->makeEmployee('b@test.local');
        $leave = $this->makeLeave($other, '2026-06-15', '2026-06-17');

        $this->actingAs($employee->user)->post(route('leaves.approve', $leave))->assertForbidden();
        $this->actingAs($employee->user)->get(route('leaves.index'))->assertForbidden();
    }
}
