<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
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

    private function makeEmployee(string $name, string $email): Employee
    {
        $user = User::create(['name' => $name, 'email' => $email, 'password' => 'password']);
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

    private function attendance(Employee $e, string $date): void
    {
        $e->attendances()->create([
            'date' => $date,
            'status' => AttendanceStatus::Present,
            'total_work_minutes' => 480,
            'overtime_hours' => 0,
            'late_minutes' => 0,
        ]);
    }

    public function test_all_reports_render_for_hr(): void
    {
        $emp = $this->makeEmployee('Aaron Apple', 'aaron@test.local');
        $this->attendance($emp, '2026-06-01');

        foreach (['reports.attendance', 'reports.payroll', 'reports.departments', 'reports.leaves'] as $route) {
            $this->actingAs($this->hr)->get(route($route))->assertOk();
        }
    }

    public function test_employee_is_blocked_from_all_reports(): void
    {
        $emp = $this->makeEmployee('Aaron Apple', 'aaron@test.local');

        foreach (['reports.attendance', 'reports.payroll', 'reports.departments', 'reports.leaves'] as $route) {
            $this->actingAs($emp->user)->get(route($route))->assertForbidden();
        }
    }

    public function test_search_narrows_results(): void
    {
        $aaron = $this->makeEmployee('Aaron Apple', 'aaron@test.local');
        $zoe = $this->makeEmployee('Zoe Zebra', 'zoe@test.local');
        $this->attendance($aaron, '2026-06-01');
        $this->attendance($zoe, '2026-06-01');

        $this->actingAs($this->hr)
            ->get(route('reports.attendance', ['search' => 'Aaron']))
            ->assertOk()
            ->assertSee('Aaron Apple')
            ->assertDontSee('Zoe Zebra');
    }

    public function test_whitelisted_sort_orders_results(): void
    {
        $aaron = $this->makeEmployee('Aaron Apple', 'aaron@test.local');
        $zoe = $this->makeEmployee('Zoe Zebra', 'zoe@test.local');
        $this->attendance($aaron, '2026-06-01');
        $this->attendance($zoe, '2026-06-01');

        $this->actingAs($this->hr)
            ->get(route('reports.attendance', ['sort' => 'employee', 'direction' => 'asc']))
            ->assertSeeInOrder(['Aaron Apple', 'Zoe Zebra']);

        $this->actingAs($this->hr)
            ->get(route('reports.attendance', ['sort' => 'employee', 'direction' => 'desc']))
            ->assertSeeInOrder(['Zoe Zebra', 'Aaron Apple']);
    }

    public function test_non_whitelisted_sort_key_is_safely_ignored(): void
    {
        $emp = $this->makeEmployee('Aaron Apple', 'aaron@test.local');
        $this->attendance($emp, '2026-06-01');

        // A malicious / unknown sort key must not error or alter SQL — it falls
        // back to the default ordering.
        $this->actingAs($this->hr)
            ->get(route('reports.attendance', ['sort' => 'employees.id); DROP TABLE users;--', 'direction' => 'evil']))
            ->assertOk()
            ->assertSee('Aaron Apple');
    }

    public function test_pagination_preserves_filters(): void
    {
        $emp = $this->makeEmployee('Pagey Person', 'pagey@test.local');
        for ($day = 1; $day <= 20; $day++) {
            $this->attendance($emp, sprintf('2026-06-%02d', $day));
        }

        $response = $this->actingAs($this->hr)
            ->get(route('reports.attendance', ['search' => 'Pagey']))
            ->assertOk();

        // 20 records / 15 per page → a second page link that keeps the search.
        $response->assertSee('search=Pagey');
    }
}
