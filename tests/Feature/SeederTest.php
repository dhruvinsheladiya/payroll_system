<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeds_expected_data(): void
    {
        $this->seed();

        // Departments & designations
        $this->assertSame(6, Department::count());
        $this->assertSame(14, Designation::count());

        // Super Admin: seeded manually, has NO employee profile
        $admin = User::where('email', 'admin@payroll.test')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->hasRole(UserRole::SuperAdmin->value));
        $this->assertNull($admin->employee);

        // HR managers: users without an employee profile
        $hrManagers = User::role(UserRole::HrManager->value)->get();
        $this->assertCount(2, $hrManagers);
        $hrManagers->each(fn (User $u) => $this->assertNull($u->employee));

        // Employees: each is a user (role employee) + profile
        $this->assertSame(15, Employee::count());
        $this->assertSame(15, User::role(UserRole::Employee->value)->count());
    }

    public function test_super_admin_password_login_credentials_are_hashed(): void
    {
        $this->seed();

        $admin = User::where('email', 'admin@payroll.test')->first();

        $this->assertNotSame('password', $admin->password);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $admin->password));
    }

    public function test_employee_codes_are_generated_and_unique(): void
    {
        $this->seed();

        $codes = Employee::orderBy('id')->pluck('employee_code');

        $this->assertSame('EMP-0001', $codes->first());
        $this->assertSame('EMP-0015', $codes->last());
        $this->assertSame($codes->count(), $codes->unique()->count());
    }
}
