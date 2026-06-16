<?php

namespace Tests\Feature\Api;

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

class AttendanceApiTest extends TestCase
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

    public function test_attendance_requires_authentication(): void
    {
        $this->getJson('/api/attendance')->assertUnauthorized();
        $this->postJson('/api/attendance', ['action' => 'in'])->assertUnauthorized();
    }

    public function test_employee_sees_only_their_own_attendance(): void
    {
        $me = $this->makeEmployee('me@test.local');
        $other = $this->makeEmployee('other@test.local');

        $me->attendances()->create(['date' => '2026-06-10', 'status' => AttendanceStatus::Present]);
        $other->attendances()->create(['date' => '2026-06-10', 'status' => AttendanceStatus::Present]);

        $response = $this->withToken($this->token($me->user))->getJson('/api/attendance');

        $response->assertOk()
            ->assertJson(['success' => true, 'message' => 'Attendance retrieved.'])
            ->assertJsonStructure([
                'data' => [['id', 'date', 'status', 'total_work_minutes', 'total_break_minutes', 'late_minutes', 'overtime_hours']],
                'links',
                'meta' => ['current_page', 'per_page', 'total'],
            ]);

        // Only the caller's single record is visible.
        $this->assertSame(1, $response->json('meta.total'));
    }

    public function test_hr_sees_all_attendance_with_date_filter(): void
    {
        $hr = $this->hrUser();
        $a = $this->makeEmployee('a@test.local');
        $b = $this->makeEmployee('b@test.local');

        $a->attendances()->create(['date' => '2026-06-10', 'status' => AttendanceStatus::Present]);
        $b->attendances()->create(['date' => '2026-06-12', 'status' => AttendanceStatus::Present]);

        // No filter: both records visible, with nested employee block.
        $this->withToken($this->token($hr))->getJson('/api/attendance')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonStructure(['data' => [['employee' => ['id', 'employee_code', 'name']]]]);

        // Date range narrows to a single day.
        $this->withToken($this->token($hr))->getJson('/api/attendance?from=2026-06-11&to=2026-06-13')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    public function test_clock_in_then_out_succeeds(): void
    {
        $employee = $this->makeEmployee();
        $token = $this->token($employee->user);

        // An open session reads as Present.
        $this->withToken($token)->postJson('/api/attendance', ['action' => 'in'])
            ->assertCreated()
            ->assertJson(['success' => true, 'message' => 'Clocked in.'])
            ->assertJsonPath('data.status', AttendanceStatus::Present->value)
            ->assertJsonPath('data.is_open', true);

        $this->withToken($token)->postJson('/api/attendance', ['action' => 'out'])
            ->assertCreated()
            ->assertJson(['success' => true, 'message' => 'Clocked out.'])
            ->assertJsonPath('data.is_open', false)
            ->assertJsonStructure(['data' => ['first_in', 'last_out', 'total_work_minutes', 'total_break_minutes']]);

        $this->assertNotNull($employee->attendances()->first()->last_out);
    }

    public function test_clock_out_then_in_again_opens_a_new_session(): void
    {
        $employee = $this->makeEmployee();
        $token = $this->token($employee->user);

        // Clocking out does not finalize the day — a later clock-in is allowed.
        $this->withToken($token)->postJson('/api/attendance', ['action' => 'in'])->assertCreated();
        $this->withToken($token)->postJson('/api/attendance', ['action' => 'out'])->assertCreated();
        $this->withToken($token)->postJson('/api/attendance', ['action' => 'in'])
            ->assertCreated()
            ->assertJsonPath('data.is_open', true);

        $this->assertSame(2, $employee->attendances()->first()->sessions()->count());
    }

    public function test_double_clock_in_is_rejected_with_422(): void
    {
        $employee = $this->makeEmployee();
        $token = $this->token($employee->user);

        $this->withToken($token)->postJson('/api/attendance', ['action' => 'in'])->assertCreated();

        $this->withToken($token)->postJson('/api/attendance', ['action' => 'in'])
            ->assertStatus(422)
            ->assertExactJson(['success' => false, 'message' => 'You are already clocked in.']);
    }

    public function test_clock_out_without_open_session_is_rejected_with_422(): void
    {
        $employee = $this->makeEmployee();

        $this->withToken($this->token($employee->user))->postJson('/api/attendance', ['action' => 'out'])
            ->assertStatus(422)
            ->assertExactJson(['success' => false, 'message' => 'You are not currently clocked in.']);
    }

    public function test_clock_action_is_validated(): void
    {
        $employee = $this->makeEmployee();

        $this->withToken($this->token($employee->user))->postJson('/api/attendance', ['action' => 'sideways'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['action']);
    }

    public function test_hr_without_employee_profile_cannot_clock_in(): void
    {
        // HR has no `mark attendance` permission and no employee profile.
        $this->withToken($this->token($this->hrUser()))->postJson('/api/attendance', ['action' => 'in'])
            ->assertForbidden();
    }
}
