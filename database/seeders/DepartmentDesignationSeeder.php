<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Designation;
use Illuminate\Database\Seeder;

class DepartmentDesignationSeeder extends Seeder
{
    /**
     * Departments and their designations. Keyed by department code.
     *
     * @var array<string, array{name: string, designations: array<int, string>}>
     */
    private array $structure = [
        'ENG' => [
            'name' => 'Engineering',
            'designations' => ['Software Engineer', 'Senior Software Engineer', 'Engineering Manager', 'QA Engineer'],
        ],
        'HR' => [
            'name' => 'Human Resources',
            'designations' => ['HR Executive', 'HR Manager'],
        ],
        'SAL' => [
            'name' => 'Sales',
            'designations' => ['Sales Executive', 'Sales Manager'],
        ],
        'MKT' => [
            'name' => 'Marketing',
            'designations' => ['Marketing Executive', 'Marketing Manager'],
        ],
        'FIN' => [
            'name' => 'Finance',
            'designations' => ['Accountant', 'Finance Manager'],
        ],
        'OPS' => [
            'name' => 'Operations',
            'designations' => ['Operations Executive', 'Operations Manager'],
        ],
    ];

    public function run(): void
    {
        foreach ($this->structure as $code => $data) {
            $department = Department::firstOrCreate(
                ['code' => $code],
                ['name' => $data['name'], 'is_active' => true],
            );

            foreach ($data['designations'] as $title) {
                Designation::firstOrCreate([
                    'department_id' => $department->id,
                    'title' => $title,
                ], ['is_active' => true]);
            }
        }
    }
}
