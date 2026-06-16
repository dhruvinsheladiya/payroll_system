<?php

namespace Tests\Feature\Api;

use App\Enums\EmploymentType;
use App\Enums\PayrollStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollApiTest extends TestCase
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

    private function hrUser(): User
    {
        $user = User::create(['name' => 'HR', 'email' => 'hr@test.local', 'password' => 'password']);
        $user->assignRole(UserRole::HrManager->value);

        return $user;
    }

    private function token(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    /** Create a completed payroll snapshot row. */
    private function makePayroll(Employee $employee, int $year, int $month, float $net = 55000): Payroll
    {
        return $employee->payrolls()->create([
            'year' => $year,
            'month' => $month,
            'status' => PayrollStatus::Completed,
            'basic_salary' => 50000,
            'house_allowance' => 5000,
            'travel_allowance' => 2000,
            'net_salary' => $net,
            'payable_days' => 22,
            'present_days' => 22,
        ]);
    }

    public function test_payroll_requires_authentication(): void
    {
        $this->getJson('/api/payroll')->assertUnauthorized();
    }

    public function test_user_without_relevant_permission_is_forbidden(): void
    {
        // A user with no role has none of view-own-data / view-reports / process-payroll.
        $nobody = User::create(['name' => 'Nobody', 'email' => 'nobody@test.local', 'password' => 'password']);

        $this->withToken($this->token($nobody))->getJson('/api/payroll')->assertForbidden();
    }

    public function test_employee_sees_only_their_own_payroll(): void
    {
        $me = $this->makeEmployee('me@test.local');
        $other = $this->makeEmployee('other@test.local');

        $this->makePayroll($me, 2026, 5, net: 55000);
        $this->makePayroll($other, 2026, 5, net: 61000);

        $response = $this->withToken($this->token($me->user))->getJson('/api/payroll');

        $response->assertOk()
            ->assertJson(['success' => true, 'message' => 'Payroll retrieved.'])
            ->assertJsonStructure([
                'data' => [[
                    'id', 'year', 'month', 'status',
                    'earnings' => ['basic_salary', 'house_allowance', 'travel_allowance', 'overtime_amount'],
                    'deductions' => ['leave_deduction', 'tax_amount', 'other_deductions'],
                    'net_salary',
                    'attendance_summary' => ['payable_days', 'present_days', 'overtime_hours', 'late_count'],
                ]],
                'links',
                'meta' => ['current_page', 'per_page', 'total'],
            ]);

        // Only the caller's own record, with the stored snapshot value verbatim.
        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame('55000.00', $response->json('data.0.net_salary'));
    }

    public function test_hr_sees_all_payroll_with_nested_employee(): void
    {
        $hr = $this->hrUser();
        $a = $this->makeEmployee('a@test.local');
        $b = $this->makeEmployee('b@test.local');
        $this->makePayroll($a, 2026, 5);
        $this->makePayroll($b, 2026, 5);

        $this->withToken($this->token($hr))->getJson('/api/payroll')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure(['data' => [['employee' => ['id', 'employee_code', 'name']]]]);
    }

    public function test_filters_by_employee_year_and_month(): void
    {
        $hr = $this->hrUser();
        $a = $this->makeEmployee('a@test.local');
        $b = $this->makeEmployee('b@test.local');

        $this->makePayroll($a, 2026, 4);
        $this->makePayroll($a, 2026, 5);
        $this->makePayroll($b, 2026, 5);

        $token = $this->token($hr);

        // employee_id filter → only A's two records.
        $this->withToken($token)->getJson('/api/payroll?employee_id='.$a->id)
            ->assertOk()->assertJsonPath('meta.total', 2);

        // month filter → three employees? No: only May rows (A-May, B-May) = 2.
        $this->withToken($token)->getJson('/api/payroll?year=2026&month=5')
            ->assertOk()->assertJsonPath('meta.total', 2);

        // Combined employee_id + period → exactly one row.
        $this->withToken($token)->getJson('/api/payroll?employee_id='.$a->id.'&year=2026&month=4')
            ->assertOk()->assertJsonPath('meta.total', 1);
    }
}
