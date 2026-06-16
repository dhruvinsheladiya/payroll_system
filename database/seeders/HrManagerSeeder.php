<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class HrManagerSeeder extends Seeder
{
    /**
     * HR Managers are users WITHOUT an employee profile (elevated staff).
     *
     * @var array<int, array{name: string, email: string}>
     */
    private array $hrManagers = [
        ['name' => 'Riya Shah', 'email' => 'hr.riya@payroll.test'],
        ['name' => 'Amit Patel', 'email' => 'hr.amit@payroll.test'],
    ];

    public function run(): void
    {
        foreach ($this->hrManagers as $hr) {
            $user = User::firstOrCreate(
                ['email' => $hr['email']],
                [
                    'name' => $hr['name'],
                    'password' => 'password',
                ],
            );

            $user->syncRoles(UserRole::HrManager->value);
        }
    }
}
