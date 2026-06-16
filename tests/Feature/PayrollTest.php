<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentType;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\PayrollStatus;
use App\Enums\UserRole;
use App\Jobs\GenerateSalarySlip;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use App\Mail\SalarySlipMail;
use App\Services\PayrollService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayrollTest extends TestCase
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

    private function makeEmployee(string $email = 'a@test.local', int $basic = 26000): Employee
    {
        $user = User::create(['name' => 'Emp '.$email, 'email' => $email, 'password' => 'password']);
        $user->assignRole(UserRole::Employee->value);

        return $user->employee()->create([
            'date_of_joining' => '2025-01-01',
            'department_id' => $this->department->id,
            'designation_id' => $this->designation->id,
            'employment_type' => EmploymentType::FullTime,
            'basic_salary' => $basic,
            'is_active' => true,
        ]);
    }

    private function hrUser(): User
    {
        $user = User::create(['name' => 'HR', 'email' => 'hr@test.local', 'password' => 'password']);
        $user->assignRole(UserRole::HrManager->value);

        return $user;
    }

    /** Build June-2026 attendance with 10 overtime hours + 2 unpaid leave days. */
    private function seedMonthData(Employee $employee): void
    {
        foreach (['2026-06-05', '2026-06-06'] as $date) {
            $employee->attendances()->create([
                'date' => $date,
                'status' => AttendanceStatus::Present,
                'total_work_minutes' => 540,
                'overtime_hours' => 5,
                'late_minutes' => 0,
            ]);
        }

        $employee->leaves()->create([
            'leave_type' => LeaveType::Unpaid,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-11',
            'total_days' => 2,
            'reason' => 'Unpaid',
            'status' => LeaveStatus::Approved,
        ]);
    }

    private function service(): PayrollService
    {
        return app(PayrollService::class);
    }

    public function test_net_salary_is_computed_from_attendance_and_leave(): void
    {
        Queue::fake();
        $employee = $this->makeEmployee();
        $this->seedMonthData($employee);

        $payroll = $this->service()->generate($employee, 2026, 6, $this->hrUser());

        // basic 26000; house 20% = 5200; travel 1600; hourly = 26000/(26*8)=125;
        // overtime = 10 * 125 * 1.5 = 1875; per-day = 1000; unpaid 2 -> 2000;
        // taxable = 34675; tax 10% = 3467.50; net = 29207.50
        $this->assertSame('5200.00', $payroll->house_allowance);
        $this->assertSame('1600.00', $payroll->travel_allowance);
        $this->assertSame('1875.00', $payroll->overtime_amount);
        $this->assertSame('2000.00', $payroll->leave_deduction);
        $this->assertSame('3467.50', $payroll->tax_amount);
        $this->assertSame('29207.50', $payroll->net_salary);
        $this->assertSame(2, $payroll->unpaid_leave_days);
        $this->assertSame('10.00', $payroll->overtime_hours);

        Queue::assertPushed(GenerateSalarySlip::class, 1);
    }

    public function test_regenerating_same_month_does_not_duplicate(): void
    {
        Queue::fake();
        $employee = $this->makeEmployee();
        $hr = $this->hrUser();

        $first = $this->service()->generate($employee, 2026, 6, $hr);
        $second = $this->service()->generate($employee, 2026, 6, $hr);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, Payroll::count());
    }

    public function test_completed_payroll_is_not_reprocessed(): void
    {
        Queue::fake();
        $employee = $this->makeEmployee();
        $hr = $this->hrUser();

        $payroll = $this->service()->generate($employee, 2026, 6, $hr);
        $payroll->update(['status' => PayrollStatus::Completed]);

        // Re-running a completed month is a no-op (no second dispatch).
        $this->service()->generate($employee, 2026, 6, $hr);

        Queue::assertPushed(GenerateSalarySlip::class, 1);
        $this->assertSame(1, Payroll::count());
    }

    public function test_job_generates_pdf_stores_it_and_logs_activity(): void
    {
        Storage::fake('slips');
        Mail::fake();
        Queue::fake();

        $employee = $this->makeEmployee();
        $this->seedMonthData($employee);
        $payroll = $this->service()->generate($employee, 2026, 6, $this->hrUser());

        // Run the queued job.
        (new GenerateSalarySlip($payroll))->handle();

        $payroll->refresh();
        $this->assertSame(PayrollStatus::Completed, $payroll->status);

        $slip = $payroll->currentSlip;
        $this->assertNotNull($slip);
        Storage::disk('slips')->assertExists($slip->file_path);

        Mail::assertSent(SalarySlipMail::class);
        $this->assertSame(1, AuditLog::where('event', 'payroll_generated')->count());
    }

    public function test_snapshot_is_immutable_after_later_data_changes(): void
    {
        Queue::fake();
        $employee = $this->makeEmployee();
        $this->seedMonthData($employee);
        $payroll = $this->service()->generate($employee, 2026, 6, $this->hrUser());

        $originalNet = $payroll->net_salary;

        // Later changes to source data must NOT alter the generated payroll.
        $employee->update(['basic_salary' => 99999]);
        $employee->attendances()->update(['overtime_hours' => 99]);

        $payroll->refresh();
        $this->assertSame($originalNet, $payroll->net_salary);
        $this->assertSame('26000.00', $payroll->snapshot['earnings']['basic']);
    }

    public function test_employee_can_download_own_slip_but_not_others(): void
    {
        Storage::fake('slips');
        Mail::fake();
        Queue::fake();

        $empA = $this->makeEmployee('a@test.local');
        $empB = $this->makeEmployee('b@test.local');
        $hr = $this->hrUser();

        $payrollA = $this->service()->generate($empA, 2026, 6, $hr);
        $payrollB = $this->service()->generate($empB, 2026, 6, $hr);
        (new GenerateSalarySlip($payrollA))->handle();
        (new GenerateSalarySlip($payrollB))->handle();

        $slipA = $payrollA->currentSlip;
        $slipB = $payrollB->currentSlip;

        $this->actingAs($empA->user)->get(route('salary-slips.download', $slipA))->assertOk();
        $this->actingAs($empA->user)->get(route('salary-slips.download', $slipB))->assertForbidden();
    }
}
