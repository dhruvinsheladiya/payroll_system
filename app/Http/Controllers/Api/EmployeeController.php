<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends ApiController
{
    /**
     * Paginated list of active employees.
     *
     * Authorization is enforced by the `permission:manage employees` route
     * middleware (mirrors the web Policy). Eager-loads identity + org relations
     * to avoid N+1, and reuses the model's `search` scope.
     */
    public function index(Request $request): JsonResponse
    {
        $employees = Employee::query()
            ->with(['user', 'department', 'designation'])
            ->search($request->query('search'))
            ->when(
                $request->filled('department'),
                fn ($q) => $q->where('department_id', $request->integer('department')),
            )
            ->orderByDesc('id')
            ->paginate(perPage: $request->integer('per_page') ?: 15)
            ->withQueryString();

        return $this->resource(EmployeeResource::collection($employees), 'Employees retrieved.');
    }
}
