<?php

namespace Tests\Feature\Api;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeApiTest extends TestCase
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

    private function userWithRole(UserRole $role): User
    {
        $user = User::create([
            'name' => 'User '.$role->value,
            'email' => $role->value.'@test.local',
            'password' => 'password',
        ]);
        $user->assignRole($role->value);

        return $user;
    }

    private function token(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    private function makeEmployees(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $user = User::create([
                'name' => "Employee {$i}",
                'email' => "employee{$i}@test.local",
                'password' => 'password',
            ]);
            $user->assignRole(UserRole::Employee->value);
            $user->employee()->create([
                'phone' => '+91 90000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
                'date_of_joining' => '2025-01-01',
                'department_id' => $this->department->id,
                'designation_id' => $this->designation->id,
                'employment_type' => EmploymentType::FullTime,
                'basic_salary' => 40000,
                'is_active' => true,
            ]);
        }
    }

    public function test_employees_requires_authentication(): void
    {
        $this->getJson('/api/employees')->assertUnauthorized();
    }

    public function test_employee_role_is_forbidden_from_listing(): void
    {
        $token = $this->token($this->userWithRole(UserRole::Employee));

        $this->withToken($token)->getJson('/api/employees')->assertForbidden();
    }

    public function test_hr_can_list_employees_wrapped_and_paginated(): void
    {
        $this->makeEmployees(20);
        $token = $this->token($this->userWithRole(UserRole::HrManager));

        $response = $this->withToken($token)->getJson('/api/employees');

        $response->assertOk()
            ->assertJson(['success' => true, 'message' => 'Employees retrieved.'])
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'employee_code',
                        'name',
                        'email',
                        'employment_type',
                        'basic_salary',
                        'is_active',
                        'department' => ['id', 'name', 'code'],
                        'designation' => ['id', 'title'],
                    ],
                ],
                'links',
                'meta' => ['current_page', 'per_page', 'total'],
            ]);

        // Default page size is 15, total reflects all 20 created.
        $this->assertCount(15, $response->json('data'));
        $this->assertSame(20, $response->json('meta.total'));
        $this->assertSame(15, $response->json('meta.per_page'));
    }

    public function test_super_admin_can_list_employees(): void
    {
        $this->makeEmployees(2);
        $token = $this->token($this->userWithRole(UserRole::SuperAdmin));

        $this->withToken($token)->getJson('/api/employees')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
