<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    private function users(): array
    {
        $this->seed();

        return [
            'admin' => User::where('email', 'admin@payroll.test')->first(),
            'hr' => User::where('email', 'hr.riya@payroll.test')->first(),
            'employee' => User::where('email', 'rahul.mehta@payroll.test')->first(),
        ];
    }

    public function test_seeded_users_have_the_expected_roles(): void
    {
        ['admin' => $admin, 'hr' => $hr, 'employee' => $employee] = $this->users();

        $this->assertTrue($admin->hasRole(UserRole::SuperAdmin->value));
        $this->assertTrue($hr->hasRole(UserRole::HrManager->value));
        $this->assertTrue($employee->hasRole(UserRole::Employee->value));
    }

    public function test_permission_matrix_per_role(): void
    {
        ['admin' => $admin, 'hr' => $hr, 'employee' => $employee] = $this->users();

        // Super Admin gets everything.
        $this->assertTrue($admin->can(Permission::ArchiveEmployees->value));
        $this->assertTrue($admin->can(Permission::ManageHrManagers->value));
        $this->assertTrue($admin->can(Permission::ProcessPayroll->value));

        // HR: management set (incl. archive), but NOT manage HR managers.
        $this->assertTrue($hr->can(Permission::ManageEmployees->value));
        $this->assertTrue($hr->can(Permission::ArchiveEmployees->value));
        $this->assertTrue($hr->can(Permission::ProcessPayroll->value));
        $this->assertTrue($hr->can(Permission::ViewReports->value));
        $this->assertFalse($hr->can(Permission::ManageHrManagers->value));

        // Employee: self-service only.
        $this->assertTrue($employee->can(Permission::ApplyLeave->value));
        $this->assertTrue($employee->can(Permission::MarkAttendance->value));
        $this->assertTrue($employee->can(Permission::ViewOwnData->value));
        $this->assertFalse($employee->can(Permission::ManageEmployees->value));
        $this->assertFalse($employee->can(Permission::ProcessPayroll->value));
    }

    public function test_permission_middleware_guards_routes(): void
    {
        ['admin' => $admin, 'hr' => $hr, 'employee' => $employee] = $this->users();

        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('/_rbac/manage', fn () => 'ok')
                ->middleware('permission:'.Permission::ManageEmployees->value);
            Route::get('/_rbac/archive', fn () => 'ok')
                ->middleware('permission:'.Permission::ArchiveEmployees->value);
        });

        // manage employees: HR + admin allowed, employee forbidden
        $this->actingAs($hr)->get('/_rbac/manage')->assertOk();
        $this->actingAs($admin)->get('/_rbac/manage')->assertOk();
        $this->actingAs($employee)->get('/_rbac/manage')->assertForbidden();

        // archive employees: HR + admin allowed, employee forbidden
        $this->actingAs($admin)->get('/_rbac/archive')->assertOk();
        $this->actingAs($hr)->get('/_rbac/archive')->assertOk();
        $this->actingAs($employee)->get('/_rbac/archive')->assertForbidden();
    }

    public function test_role_middleware_guards_routes(): void
    {
        ['admin' => $admin, 'hr' => $hr] = $this->users();

        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('/_rbac/admin-only', fn () => 'ok')
                ->middleware('role:'.UserRole::SuperAdmin->value);
        });

        $this->actingAs($admin)->get('/_rbac/admin-only')->assertOk();
        $this->actingAs($hr)->get('/_rbac/admin-only')->assertForbidden();
    }
}
