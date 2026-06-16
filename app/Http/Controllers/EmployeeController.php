<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Services\EmployeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $service)
    {
    }

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);

        $employees = Employee::query()
            ->with(['user', 'department', 'designation'])
            ->search($request->query('search'))
            ->when(
                $request->filled('department'),
                fn ($q) => $q->where('department_id', $request->integer('department'))
            )
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'departments' => Department::orderBy('name')->get(),
            'search' => $request->query('search'),
            'department' => $request->query('department'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Employee::class);

        return view('employees.create', $this->formData());
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $result = $this->service->onboard($request->validated());

        return redirect()
            ->route('employees.show', $result->employee)
            ->with('status', "Employee {$result->employee->employee_code} created.")
            ->with('temporary_password', $result->temporaryPassword);
    }

    public function show(Employee $employee): View
    {
        $this->authorize('view', $employee);

        $employee->load(['user', 'department', 'designation']);

        return view('employees.show', ['employee' => $employee]);
    }

    public function edit(Employee $employee): View
    {
        $this->authorize('update', $employee);

        return view('employees.edit', [
            'employee' => $employee->load('user'),
            ...$this->formData(),
        ]);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $this->service->update($employee, $request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', "Employee {$employee->employee_code} updated.");
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $this->authorize('delete', $employee);

        $this->service->archive($employee);

        return redirect()
            ->route('employees.index')
            ->with('status', "Employee {$employee->employee_code} archived.");
    }

    public function archived(Request $request): View
    {
        $this->authorize('viewArchived', Employee::class);

        $employees = Employee::onlyTrashed()
            ->with(['user', 'department', 'designation'])
            ->search($request->query('search'))
            ->orderByDesc('deleted_at')
            ->paginate(10)
            ->withQueryString();

        return view('employees.archived', [
            'employees' => $employees,
            'search' => $request->query('search'),
        ]);
    }

    public function restore(Employee $employee): RedirectResponse
    {
        $this->authorize('restore', $employee);

        $this->service->restore($employee);

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', "Employee {$employee->employee_code} restored.");
    }

    /**
     * Shared form lookups for create/edit.
     *
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::with('department')->orderBy('title')->get(),
        ];
    }
}
