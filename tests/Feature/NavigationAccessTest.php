<?php

namespace Tests\Feature;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Jobs\GenerateSalarySlip;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use App\Services\PayrollService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NavigationAccessTest extends TestCase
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

    private function staff(UserRole $role, string $email): User
    {
        $user = User::create(['name' => $role->value, 'email' => $email, 'password' => 'password']);
        $user->assignRole($role->value);

        return $user;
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

    public function test_profile_less_staff_do_not_see_self_service_nav(): void
    {
        foreach ([UserRole::SuperAdmin, UserRole::HrManager] as $i => $role) {
            $user = $this->staff($role, "staff{$i}@test.local");

            $this->actingAs($user)->get(route('dashboard'))->assertOk()
                ->assertDontSee(route('attendance.me'))
                ->assertDontSee(route('leaves.me'))
                ->assertDontSee(route('salary-slips.index'))
                ->assertSee(route('payrolls.index'));
        }
    }

    public function test_employee_sees_only_self_service_nav(): void
    {
        $employee = $this->makeEmployee('emp@test.local');

        $this->actingAs($employee->user)->get(route('dashboard'))->assertOk()
            ->assertSee(route('attendance.me'))
            ->assertSee(route('leaves.me'))
            ->assertSee(route('salary-slips.index'))
            ->assertDontSee(route('employees.index'))
            ->assertDontSee(route('payrolls.index'))
            ->assertDontSee(route('reports.attendance'));
    }

    public function test_profile_less_user_is_redirected_from_self_service_routes(): void
    {
        $admin = $this->staff(UserRole::SuperAdmin, 'admin@test.local');

        foreach (['attendance.me', 'leaves.me', 'leaves.create', 'salary-slips.index'] as $route) {
            $this->actingAs($admin)->get(route($route))
                ->assertRedirect(route('dashboard'))
                ->assertSessionHas('error');
        }
    }

    public function test_each_role_can_open_its_visible_links(): void
    {
        $admin = $this->staff(UserRole::SuperAdmin, 'admin@test.local');
        foreach (['employees.index', 'employees.archived', 'attendance.index', 'leaves.index', 'payrolls.index', 'reports.attendance', 'reports.payroll', 'reports.departments', 'reports.leaves', 'audit-logs.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }

        $employee = $this->makeEmployee('emp@test.local');
        foreach (['attendance.me', 'leaves.me', 'leaves.create', 'salary-slips.index'] as $route) {
            $this->actingAs($employee->user)->get(route($route))->assertOk();
        }
    }

    public function test_payroll_to_slip_flow_and_download_authorization(): void
    {
        Storage::fake('slips');
        Mail::fake();
        Queue::fake();

        $hr = $this->staff(UserRole::HrManager, 'hr@test.local');
        $empA = $this->makeEmployee('a@test.local');
        $empB = $this->makeEmployee('b@test.local');

        // HR generates payroll; the queued job produces the PDF.
        $payrollA = app(PayrollService::class)->generate($empA, 2026, 6, $hr);
        $payrollB = app(PayrollService::class)->generate($empB, 2026, 6, $hr);
        (new GenerateSalarySlip($payrollA))->handle();
        (new GenerateSalarySlip($payrollB))->handle();

        $slipA = $payrollA->fresh()->currentSlip;
        $slipB = $payrollB->fresh()->currentSlip;
        $this->assertNotNull($slipA);
        Storage::disk('slips')->assertExists($slipA->file_path);

        // Payroll listing shows HR a working download link.
        $this->actingAs($hr)->get(route('payrolls.index'))
            ->assertOk()
            ->assertSee(route('salary-slips.download', $slipA));

        // Employee sees their own slip and can download it.
        $this->actingAs($empA->user)->get(route('salary-slips.index'))
            ->assertOk()
            ->assertSee($slipA->slip_number);
        $this->actingAs($empA->user)->get(route('salary-slips.download', $slipA))->assertOk();

        // HR can download any slip; an employee cannot download another's.
        $this->actingAs($hr)->get(route('salary-slips.download', $slipA))->assertOk();
        $this->actingAs($empA->user)->get(route('salary-slips.download', $slipB))->assertForbidden();
    }
}
