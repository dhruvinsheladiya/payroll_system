<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Http\Resources\PayrollResource;
use App\Models\Payroll;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollController extends ApiController
{
    /**
     * List payroll records, paginated, reading the stored snapshot only —
     * no recomputation.
     *
     * Staff with `process payroll` or `view reports` see every employee's
     * records (and may filter by `employee_id`); everyone else sees only their
     * own. `year`/`month` narrow the period. Mirrors PayrollPolicy::view.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canViewAll = $user->can(Permission::ProcessPayroll->value)
            || $user->can(Permission::ViewReports->value);

        $query = Payroll::query()
            ->with('currentSlip')
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->integer('year')))
            ->when($request->filled('month'), fn ($q) => $q->where('month', $request->integer('month')))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderBy('id');

        if ($canViewAll) {
            $query->with('employee.user')
                ->when(
                    $request->filled('employee_id'),
                    fn ($q) => $q->where('employee_id', $request->integer('employee_id')),
                );
        } else {
            // Self-service: only the caller's own payroll.
            if ($user->employee === null) {
                return $this->error('You do not have an employee profile.', 403);
            }

            $query->where('employee_id', $user->employee->id);
        }

        $payrolls = $query
            ->paginate(perPage: $request->integer('per_page') ?: 15)
            ->withQueryString();

        return $this->resource(PayrollResource::collection($payrolls), 'Payroll retrieved.');
    }
}
