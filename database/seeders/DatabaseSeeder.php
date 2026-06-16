<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Note: model events are intentionally NOT suppressed here — the Employee
     * `creating` event generates the auto employee code.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            DepartmentDesignationSeeder::class,
            SuperAdminSeeder::class,
            HrManagerSeeder::class,
            EmployeeSeeder::class,
        ]);
    }
}
