<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionEnum;
use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * Permissions granted to each role (super_admin gets everything).
     *
     * @return array<string, array<int, string>>
     */
    private function rolePermissions(): array
    {
        return [
            UserRole::SuperAdmin->value => PermissionEnum::values(),
            UserRole::HrManager->value => [
                PermissionEnum::ManageEmployees->value,
                PermissionEnum::ArchiveEmployees->value,
                PermissionEnum::ApproveLeave->value,
                PermissionEnum::RejectLeave->value,
                PermissionEnum::ProcessPayroll->value,
                PermissionEnum::GenerateSlips->value,
                PermissionEnum::ViewReports->value,
            ],
            UserRole::Employee->value => [
                PermissionEnum::MarkAttendance->value,
                PermissionEnum::ApplyLeave->value,
                PermissionEnum::ViewOwnData->value,
            ],
        ];
    }

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // Create the canonical permission set (guard: web — also covers Sanctum API).
        foreach (PermissionEnum::values() as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        foreach ($this->rolePermissions() as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
