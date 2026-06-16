<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\User;
use App\Services\LeaveService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;
    private Designation $designation;
    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->department = Department::create(['name' => 'Engineering', 'code' => 'ENG']);
        $this->designation = Designation::create([
            'department_id' => $this->department->id,
            'title' => 'Software Engineer',
        ]);
        $this->hr = User::create(['name' => 'HR', 'email' => 'hr@test.local', 'password' => 'password']);
        $this->hr->assignRole(UserRole::HrManager->value);
    }

    private function makeEmployee(): Employee
    {
        $user = User::create(['name' => 'Emp', 'email' => 'emp@test.local', 'password' => 'password']);
        $user->assignRole(UserRole::Employee->value);

        return $user->employee()->create([
            'phone' => '+91 1111111111',
            'date_of_joining' => '2025-01-01',
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'employment_type' => EmploymentType::FullTime,
            'basic_salary' => 50000,
            'is_active' => true,
        ]);
    }

    public function test_employee_profile_update_is_audited_with_actor(): void
    {
        $employee = $this->makeEmployee();
        $this->actingAs($this->hr);

        $employee->update(['phone' => '+91 9999999999']);

        $log = AuditLog::where('event', 'employee_updated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame(Employee::class, $log->auditable_type);
        $this->assertSame($employee->id, $log->auditable_id);
        $this->assertSame($this->hr->id, $log->user_id);
        $this->assertSame('+91 1111111111', $log->old_values['phone']);
        $this->assertSame('+91 9999999999', $log->new_values['phone']);
    }

    public function test_salary_change_is_audited(): void
    {
        $employee = $this->makeEmployee();
        $this->actingAs($this->hr);

        $employee->update(['basic_salary' => 60000]);

        $log = AuditLog::where('event', 'salary_changed')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($this->hr->id, $log->user_id);
        $this->assertEquals('50000.00', $log->old_values['basic_salary']);
        $this->assertEquals('60000.00', $log->new_values['basic_salary']);
    }

    public function test_leave_status_change_is_audited_with_transition(): void
    {
        $employee = $this->makeEmployee();
        $leave = $employee->leaves()->create([
            'leave_type' => LeaveType::Casual,
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-16',
            'total_days' => 2,
            'reason' => 'x',
            'status' => LeaveStatus::Pending,
        ]);

        $this->actingAs($this->hr);
        app(LeaveService::class)->approve($leave, $this->hr);

        $log = AuditLog::where('event', 'leave_status_changed')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame(Leave::class, $log->auditable_type);
        $this->assertSame($this->hr->id, $log->user_id);
        $this->assertSame('pending', $log->old_values['status']);
        $this->assertSame('approved', $log->new_values['status']);
    }

    public function test_actor_is_null_in_console_or_unauthenticated_context(): void
    {
        $employee = $this->makeEmployee();

        // No authenticated user (e.g. console/queue/seeder).
        $employee->update(['phone' => '+91 2222222222']);

        $log = AuditLog::where('event', 'employee_updated')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertNull($log->user_id);
    }

    public function test_seeding_creates_no_audit_noise(): void
    {
        AuditLog::query()->delete();

        $this->seed(); // full DatabaseSeeder

        $this->assertSame(0, AuditLog::count());
    }

    public function test_audit_viewer_is_gated_to_staff(): void
    {
        $employee = $this->makeEmployee();

        $this->actingAs($this->hr)->get(route('audit-logs.index'))->assertOk();
        $this->actingAs($employee->user)->get(route('audit-logs.index'))->assertForbidden();
    }
}
