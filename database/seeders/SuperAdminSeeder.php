<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperAdminSeeder extends Seeder
{
    /**
     * The Super Admin is created manually here — it is never registerable
     * and has no employee profile (login identity only).
     */
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@payroll.test'],
            [
                'name' => 'Super Admin',
                'password' => 'password',
            ],
        );

        $admin->syncRoles(UserRole::SuperAdmin->value);
    }
}
