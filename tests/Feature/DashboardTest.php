<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentType;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\PayrollStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use App\Services\DashboardService;
use App\Support\DateRange;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00', config('app.timezone')));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeEmployee(string $email): Employee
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

    private function present(Employee $e, string $date, float $overtime = 0): void
    {
        $e->attendances()->create([
            'date' => $date,
            'status' => AttendanceStatus::Present,
            'total_work_minutes' => 480,
            'overtime_hours' => $overtime,
            'late_minutes' => 0,
        ]);
    }

    private function leaveDay(Employee $e, string $date): void
    {
        $e->attendances()->create([
            'date' => $date,
            'status' => AttendanceStatus::Leave,
            'total_work_minutes' => 0,
            'overtime_hours' => 0,
            'late_minutes' => 0,
        ]);
    }

    private function service(): DashboardService
    {
        return app(DashboardService::class);
    }

    public function test_employee_metrics_compute_for_known_dataset(): void
    {
        $emp = $this->makeEmployee('a@test.local');
        $this->present($emp, '2026-06-01', 2);
        $this->present($emp, '2026-06-02', 2);
        $this->present($emp, '2026-06-03', 2);
        $this->leaveDay($emp, '2026-06-10');

        $metrics = $this->service()->employeeMetrics($emp, DateRange::make('month'));

        $this->assertSame(4, $metrics['total_working_days']);
        $this->assertSame(3, $metrics['present_days']);
        $this->assertSame(1, $metrics['leave_days']);
        $this->assertEquals(6.0, $metrics['overtime_hours']);
    }

    public function test_date_filter_changes_numbers_month_vs_year(): void
    {
        $emp = $this->makeEmployee('a@test.local');
        // June (this month)
        $this->present($emp, '2026-06-01');
        $this->present($emp, '2026-06-02');
        $this->present($emp, '2026-06-03');
        // March (same year, different month)
        $this->present($emp, '2026-03-05');
        $this->present($emp, '2026-03-06');

        $month = $this->service()->employeeMetrics($emp, DateRange::make('month'));
        $year = $this->service()->employeeMetrics($emp, DateRange::make('year'));

        $this->assertSame(3, $month['present_days']);
        $this->assertSame(5, $year['present_days']);
    }

    public function test_employee_sees_only_their_own_stats(): void
    {
        $emp = $this->makeEmployee('a@test.local');
        $other = $this->makeEmployee('b@test.local');

        $this->present($emp, '2026-06-01');
        $this->present($emp, '2026-06-02');
        $this->present($other, '2026-06-01');
        $this->present($other, '2026-06-02');
        $this->present($other, '2026-06-03');

        $metrics = $this->service()->employeeMetrics($emp, DateRange::make('month'));

        $this->assertSame(2, $metrics['present_days']);
    }

    public function test_hr_metrics_are_org_wide_and_range_aware(): void
    {
        $empA = $this->makeEmployee('a@test.local');
        $empB = $this->makeEmployee('b@test.local');

        // June: A=4 records, B=1
        $this->present($empA, '2026-06-01');
        $this->present($empA, '2026-06-02');
        $this->present($empA, '2026-06-03');
        $this->leaveDay($empA, '2026-06-10');
        $this->present($empB, '2026-06-01');
        // March (same year): A=2
        $this->present($empA, '2026-03-05');
        $this->present($empA, '2026-03-06');

        // 1 pending leave, 1 completed payroll processed in June
        $empB->leaves()->create([
            'leave_type' => LeaveType::Casual,
            'start_date' => '2026-06-20',
            'end_date' => '2026-06-21',
            'total_days' => 2,
            'reason' => 'x',
            'status' => LeaveStatus::Pending,
        ]);
        Payroll::create([
            'employee_id' => $empA->id,
            'year' => 2026,
            'month' => 6,
            'status' => PayrollStatus::Completed,
            'processed_at' => '2026-06-01 10:00:00',
            'net_salary' => 50000,
        ]);

        $month = $this->service()->hrMetrics(DateRange::make('month'));
        $year = $this->service()->hrMetrics(DateRange::make('year'));

        $this->assertSame(2, $month['total_employees']);
        $this->assertSame(5, $month['total_attendance_records']);
        $this->assertSame(7, $year['total_attendance_records']);
        $this->assertSame(1, $month['pending_leaves']);
        $this->assertSame(1, $month['processed_payrolls']);
    }

    public function test_each_role_gets_its_own_dashboard(): void
    {
        $emp = $this->makeEmployee('a@test.local');

        $hr = User::create(['name' => 'HR', 'email' => 'hr@test.local', 'password' => 'password']);
        $hr->assignRole(UserRole::HrManager->value);

        $this->actingAs($emp->user)->get(route('dashboard'))->assertOk()->assertViewIs('dashboard.employee');
        $this->actingAs($hr)->get(route('dashboard'))->assertOk()->assertViewIs('dashboard.hr');
    }
}
