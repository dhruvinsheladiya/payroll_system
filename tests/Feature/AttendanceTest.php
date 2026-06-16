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

    /** Punch the clock at a fixed instant via the web self-service routes. */
    private function clockIn(Employee $employee, string $at): void
    {
        Carbon::setTestNow(Carbon::parse($at, config('app.timezone')));
        $this->actingAs($employee->user)->post(route('attendance.clock-in'))->assertRedirect();
    }

    private function clockOut(Employee $employee, string $at): void
    {
        Carbon::setTestNow(Carbon::parse($at, config('app.timezone')));
        $this->actingAs($employee->user)->post(route('attendance.clock-out'))->assertRedirect();
    }

    public function test_single_session_computes_work_late_and_overtime(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        // Start 09:30, grace 15 → clocking in at 10:00 is 30 minutes late.
        // Out at 19:00 → 9 worked hours, 1 hour overtime (threshold 8).
        $this->clockIn($employee, '2026-06-15 10:00:00');
        $this->clockOut($employee, '2026-06-15 19:00:00');

        $attendance = $employee->attendances()->firstOrFail();

        $this->assertSame(30, $attendance->late_minutes);
        $this->assertSame(540, $attendance->total_work_minutes);
        $this->assertSame(0, $attendance->total_break_minutes);
        $this->assertSame('1.00', $attendance->overtime_hours);
        $this->assertSame(AttendanceStatus::Present, $attendance->status);
        $this->assertSame(1, $attendance->sessions()->count());
    }

    public function test_multiple_sessions_sum_to_total_work_minutes(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        // 09:00–12:00 (180m) + 13:00–18:00 (300m) = 480 worked minutes.
        $this->clockIn($employee, '2026-06-15 09:00:00');
        $this->clockOut($employee, '2026-06-15 12:00:00');
        $this->clockIn($employee, '2026-06-15 13:00:00');
        $this->clockOut($employee, '2026-06-15 18:00:00');

        $attendance = $employee->attendances()->firstOrFail();

        $this->assertSame(2, $attendance->sessions()->count());
        $this->assertSame(480, $attendance->total_work_minutes);
        $this->assertSame('09:00', $attendance->first_in->format('H:i'));
        $this->assertSame('18:00', $attendance->last_out->format('H:i'));
        $this->assertSame(AttendanceStatus::Present, $attendance->status);

        // Per-session durations are stored too.
        $durations = $attendance->sessions()->pluck('duration_minutes')->all();
        $this->assertSame([180, 300], $durations);
    }

    public function test_break_time_is_the_gap_between_sessions(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        // One hour gap (12:00–13:00) between two sessions.
        $this->clockIn($employee, '2026-06-15 09:00:00');
        $this->clockOut($employee, '2026-06-15 12:00:00');
        $this->clockIn($employee, '2026-06-15 13:00:00');
        $this->clockOut($employee, '2026-06-15 18:00:00');

        $attendance = $employee->attendances()->firstOrFail();

        // Span 09:00→18:00 = 540m, worked 480m, so the gap (break) is 60m.
        $this->assertSame(60, $attendance->total_break_minutes);
    }

    public function test_clock_out_does_not_finalize_the_day(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        $this->clockIn($employee, '2026-06-15 09:00:00');
        $this->clockOut($employee, '2026-06-15 12:00:00');

        // Day is not over — the employee can clock in again.
        $this->clockIn($employee, '2026-06-15 13:00:00');

        $attendance = $employee->attendances()->firstOrFail();
        $this->assertSame(2, $attendance->sessions()->count());
        $this->assertTrue($attendance->isOpen(), 'A new open session should exist.');
    }

    public function test_cannot_clock_in_while_a_session_is_open(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        $this->clockIn($employee, '2026-06-15 09:30:00');

        Carbon::setTestNow(Carbon::parse('2026-06-15 09:45:00', config('app.timezone')));
        $this->actingAs($employee->user)->post(route('attendance.clock-in'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, $employee->attendances()->firstOrFail()->sessions()->count());
    }

    public function test_cannot_clock_out_with_no_open_session(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        // Nothing open at all.
        Carbon::setTestNow(Carbon::parse('2026-06-15 18:00:00', config('app.timezone')));
        $this->actingAs($employee->user)->post(route('attendance.clock-out'))
            ->assertRedirect()
            ->assertSessionHas('error');

        // After clocking in then out, a second clock-out is also rejected.
        $this->clockIn($employee, '2026-06-15 09:00:00');
        $this->clockOut($employee, '2026-06-15 12:00:00');

        Carbon::setTestNow(Carbon::parse('2026-06-15 12:05:00', config('app.timezone')));
        $this->actingAs($employee->user)->post(route('attendance.clock-out'))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, $employee->attendances()->firstOrFail()->sessions()->count());
    }

    public function test_clock_screen_shows_live_timer_while_working(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        $this->clockIn($employee, '2026-06-15 09:30:00');

        $open = $employee->attendances()->firstOrFail()->openSession();

        // While working: "Working" state + the live timer seeded with the open
        // session's clock-in instant.
        $response = $this->actingAs($employee->user)->get(route('attendance.me'));
        $response->assertOk();
        $response->assertSee('Working');
        $response->assertSee('data-start="'.$open->clock_in->toIso8601String().'"', false);
    }

    public function test_clock_screen_shows_clocked_out_state_with_no_live_timer(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        $this->clockIn($employee, '2026-06-15 09:30:00');
        $this->clockOut($employee, '2026-06-15 12:00:00');

        // No open session → no live-timer start, state reads "Clocked Out".
        Carbon::setTestNow(Carbon::parse('2026-06-15 12:30:00', config('app.timezone')));
        $response = $this->actingAs($employee->user)->get(route('attendance.me'));
        $response->assertOk();
        $response->assertSee('Clocked Out');
        $response->assertSee('data-start=""', false);
    }

    public function test_nightly_close_closes_dangling_session_and_marks_absent(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 23:55:00', config('app.timezone')));

        $noShow = $this->makeEmployee('noshow@test.local');

        // Open, never-closed session starting at 21:00 → ~2h55m worked once closed.
        $openDay = $this->makeEmployee('open@test.local');
        $this->clockIn($openDay, '2026-06-15 21:00:00');
        Carbon::setTestNow(Carbon::parse('2026-06-15 23:55:00', config('app.timezone')));

        $this->artisan('attendance:close')->assertSuccessful();

        // No-show gets an Absent summary row.
        $this->assertSame(
            AttendanceStatus::Absent,
            $noShow->attendances()->whereDate('date', Carbon::today())->firstOrFail()->status,
        );

        // Dangling session is closed at the run time and the day finalized.
        $finalized = $openDay->attendances()->whereDate('date', Carbon::today())->firstOrFail();
        $this->assertFalse($finalized->isOpen(), 'The dangling session should be closed.');
        $this->assertNotNull($finalized->last_out);
        $this->assertSame(AttendanceStatus::HalfDay, $finalized->status); // ~2h55m < half-day threshold
        $this->assertSame('Auto-closed: no clock-out', $finalized->remarks);
    }

    public function test_employee_cannot_view_all_attendance(): void
    {
        $employee = $this->makeEmployee('a@test.local');

        $this->actingAs($employee->user)->get(route('attendance.index'))->assertForbidden();

        // HR can view the listing; HR has no employee profile, so the
        // self-service screen redirects to the dashboard (RequireEmployeeProfile).
        $hr = $this->hrUser();
        $this->actingAs($hr)->get(route('attendance.index'))->assertOk();
        $this->actingAs($hr)->get(route('attendance.me'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');
    }
}
