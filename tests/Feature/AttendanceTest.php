<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceTest extends TestCase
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

    private function hrUser(): User
    {
        $user = User::create(['name' => 'HR', 'email' => 'hr@test.local', 'password' => 'password']);
        $user->assignRole(UserRole::HrManager->value);

        return $user;
    }

    public function test_clock_in_then_out_computes_hours_late_and_overtime(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        // Start 09:30, grace 15 → clocking in at 10:00 is 30 minutes late.
        Carbon::setTestNow(Carbon::parse('2026-06-15 10:00:00', config('app.timezone')));
        $this->actingAs($employee->user)->post(route('attendance.clock-in'))->assertRedirect();

        // Clock out at 19:00 → 9 worked hours, 1 hour overtime (threshold 8).
        Carbon::setTestNow(Carbon::parse('2026-06-15 19:00:00', config('app.timezone')));
        $this->actingAs($employee->user)->post(route('attendance.clock-out'))->assertRedirect();

        $attendance = $employee->attendances()->firstOrFail();
        $this->assertSame(30, $attendance->late_minutes);
        $this->assertSame('9.00', $attendance->total_hours);
        $this->assertSame('1.00', $attendance->overtime_hours);
        $this->assertSame(AttendanceStatus::Present, $attendance->status);
    }

    public function test_double_clock_in_is_rejected(): void
    {
        $employee = $this->makeEmployee('a@test.local');
        Carbon::setTestNow(Carbon::parse('2026-06-15 09:30:00', config('app.timezone')));

        $this->actingAs($employee->user)->post(route('attendance.clock-in'))->assertRedirect();
        $this->actingAs($employee->user)->post(route('attendance.clock-in'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, $employee->attendances()->count());
    }

    public function test_clock_out_without_clock_in_is_rejected(): void
    {
        $employee = $this->makeEmployee('a@test.local');
        Carbon::setTestNow(Carbon::parse('2026-06-15 18:00:00', config('app.timezone')));

        $this->actingAs($employee->user)->post(route('attendance.clock-out'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(0, $employee->attendances()->count());
    }

    public function test_nightly_close_marks_absent_and_half_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 23:55:00', config('app.timezone')));

        $noShow = $this->makeEmployee('noshow@test.local');

        $openDay = $this->makeEmployee('open@test.local');
        $openDay->attendances()->create([
            'date' => Carbon::today()->toDateString(),
            'clock_in' => Carbon::parse('2026-06-15 09:30:00', config('app.timezone')),
            'status' => AttendanceStatus::Present,
            'total_hours' => 0,
            'overtime_hours' => 0,
            'late_minutes' => 0,
        ]);

        $this->artisan('attendance:close')->assertSuccessful();

        $this->assertSame(
            AttendanceStatus::Absent,
            $noShow->attendances()->whereDate('date', Carbon::today())->firstOrFail()->status,
        );
        $this->assertSame(
            AttendanceStatus::HalfDay,
            $openDay->attendances()->whereDate('date', Carbon::today())->firstOrFail()->status,
        );
    }

    public function test_employee_cannot_view_all_attendance(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        $this->actingAs($employee->user)->get(route('attendance.index'))->assertForbidden();

        // HR can view the listing; HR has no profile, so the self-service screen
        // gracefully redirects to the dashboard instead of a raw 403.
        $hr = $this->hrUser();
        $this->actingAs($hr)->get(route('attendance.index'))->assertOk();
        $this->actingAs($hr)->get(route('attendance.me'))->assertRedirect(route('dashboard'));
    }
}
