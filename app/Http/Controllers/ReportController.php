<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\Permission;
use App\Models\Attendance;
use App\Models\Department;
use App\Models\Leave;
use App\Models\Payroll;
use App\Support\SortResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** Join the employee + user tables (non-archived) for search/sort. */
    private function joinEmployee(Builder $query, string $foreignTable): Builder
    {
        return $query
            ->join('employees', 'employees.id', '=', "{$foreignTable}.employee_id")
            ->join('users', 'users.id', '=', 'employees.user_id')
            ->whereNull('employees.deleted_at')
            ->select("{$foreignTable}.*");
    }

    private function applyEmployeeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term): void {
            $q->where('users.name', 'like', "%{$term}%")
                ->orWhere('users.email', 'like', "%{$term}%")
                ->orWhere('employees.employee_code', 'like', "%{$term}%");
        });
    }

    public function attendance(Request $request): View
    {
        $this->authorize(Permission::ViewReports->value);

        $sort = SortResolver::resolve($request, [
            'date' => 'attendances.date',
            'employee' => 'users.name',
            'code' => 'employees.employee_code',
            'status' => 'attendances.status',
            'hours' => 'attendances.total_work_minutes',
            'overtime' => 'attendances.overtime_hours',
        ], 'date', 'desc');

        $query = Attendance::query()->with(['employee.user', 'employee.department']);
        $this->joinEmployee($query, 'attendances');
        $this->applyEmployeeSearch($query, $request->query('search'));

        $records = $query
            ->when($request->filled('department'), fn ($q) => $q->where('employees.department_id', $request->integer('department')))
            ->when($request->filled('status'), fn ($q) => $q->where('attendances.status', $request->string('status')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('attendances.date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('attendances.date', '<=', $request->date('to')))
            ->orderBy($sort['column'], $sort['direction'])
            ->paginate(15)
            ->withQueryString();

        return view('reports.attendance', [
            'records' => $records,
            'sort' => $sort,
            'departments' => Department::orderBy('name')->get(),
            'statuses' => AttendanceStatus::cases(),
            'filters' => $request->only(['search', 'department', 'status', 'from', 'to']),
        ]);
    }

    public function payroll(Request $request): View
    {
        $this->authorize(Permission::ViewReports->value);

        $sort = SortResolver::resolve($request, [
            'period' => 'payrolls.year',
            'employee' => 'users.name',
            'code' => 'employees.employee_code',
            'net' => 'payrolls.net_salary',
            'status' => 'payrolls.status',
        ], 'period', 'desc');

        $query = Payroll::query()->with(['employee.user', 'employee.department']);
        $this->joinEmployee($query, 'payrolls');
        $this->applyEmployeeSearch($query, $request->query('search'));

        $records = $query
            ->when($request->filled('department'), fn ($q) => $q->where('employees.department_id', $request->integer('department')))
            ->when($request->filled('year'), fn ($q) => $q->where('payrolls.year', $request->integer('year')))
            ->when($request->filled('month'), fn ($q) => $q->where('payrolls.month', $request->integer('month')))
            ->orderBy($sort['column'], $sort['direction'])
            ->orderBy('payrolls.month', $sort['direction'])
            ->paginate(15)
            ->withQueryString();

        return view('reports.payroll', [
            'records' => $records,
            'sort' => $sort,
            'departments' => Department::orderBy('name')->get(),
            'filters' => $request->only(['search', 'department', 'year', 'month']),
        ]);
    }

    public function departments(Request $request): View
    {
        $this->authorize(Permission::ViewReports->value);

        $sort = SortResolver::resolve($request, [
            'name' => 'name',
            'code' => 'code',
            'employees' => 'employees_count',
            'avg_salary' => 'employees_avg_basic_salary',
        ], 'name', 'asc');

        $records = Department::query()
            ->withCount('employees')
            ->withAvg('employees', 'basic_salary')
            ->when($request->filled('search'), function (Builder $q) use ($request): void {
                $term = trim((string) $request->query('search'));
                $q->where(fn (Builder $w) => $w->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"));
            })
            ->orderBy($sort['column'], $sort['direction'])
            ->paginate(15)
            ->withQueryString();

        return view('reports.departments', [
            'records' => $records,
            'sort' => $sort,
            'filters' => $request->only(['search']),
        ]);
    }

    public function leaves(Request $request): View
    {
        $this->authorize(Permission::ViewReports->value);

        $sort = SortResolver::resolve($request, [
            'start' => 'leaves.start_date',
            'employee' => 'users.name',
            'code' => 'employees.employee_code',
            'type' => 'leaves.leave_type',
            'days' => 'leaves.total_days',
            'status' => 'leaves.status',
        ], 'start', 'desc');

        $query = Leave::query()->with(['employee.user', 'employee.department', 'approver']);
        $this->joinEmployee($query, 'leaves');
        $this->applyEmployeeSearch($query, $request->query('search'));

        $records = $query
            ->when($request->filled('department'), fn ($q) => $q->where('employees.department_id', $request->integer('department')))
            ->when($request->filled('type'), fn ($q) => $q->where('leaves.leave_type', $request->string('type')))
            ->when($request->filled('status'), fn ($q) => $q->where('leaves.status', $request->string('status')))
            ->orderBy($sort['column'], $sort['direction'])
            ->paginate(15)
            ->withQueryString();

        return view('reports.leaves', [
            'records' => $records,
            'sort' => $sort,
            'departments' => Department::orderBy('name')->get(),
            'types' => LeaveType::cases(),
            'statuses' => LeaveStatus::cases(),
            'filters' => $request->only(['search', 'department', 'type', 'status']),
        ]);
    }
}
