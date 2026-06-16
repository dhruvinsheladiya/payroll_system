<?php

namespace App\Http\Controllers\Api;

use App\Enums\Permission;
use App\Exceptions\AttendanceException;
use App\Http\Requests\Api\StoreAttendanceRequest;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends ApiController
{
    public function __construct(private readonly AttendanceService $service)
    {
    }

    /**
     * List attendance, paginated, with optional `from`/`to` date filters.
     *
     * Staff with `view reports` see every employee's records (and may narrow to
     * one via `employee_id`); everyone else sees only their own. The route's
     * `permission:view own data|view reports` middleware is the coarse gate.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $canViewAll = $user->can(Permission::ViewReports->value);

        $query = Attendance::query()
            ->when($request->filled('from'), fn ($q) => $q->whereDate('date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('date', '<=', $request->date('to')))
            ->orderByDesc('date')
            ->orderBy('id');

        if ($canViewAll) {
            $query->with(['employee.user'])
                ->when(
                    $request->filled('employee_id'),
                    fn ($q) => $q->where('employee_id', $request->integer('employee_id')),
                );
        } else {
            // Self-service: only the caller's own records.
            if ($user->employee === null) {
                return $this->error('You do not have an employee profile.', 403);
            }

            $query->where('employee_id', $user->employee->id);
        }

        $records = $query
            ->paginate(perPage: $request->integer('per_page') ?: 15)
            ->withQueryString();

        return $this->resource(AttendanceResource::collection($records), 'Attendance retrieved.');
    }

    /**
     * Clock in or out for the authenticated employee.
     *
     * Business rules (double clock-in, clock-out without clock-in) live in the
     * shared AttendanceService; the AttendanceException it raises is surfaced as
     * a 422 with the same message the web layer shows.
     */
    public function store(StoreAttendanceRequest $request): JsonResponse
    {
        $employee = $request->user()->employee;

        try {
            $attendance = $request->action() === 'in'
                ? $this->service->clockIn($employee)
                : $this->service->clockOut($employee);
        } catch (AttendanceException $e) {
            return $this->error($e->getMessage(), 422);
        }

        $message = $request->action() === 'in' ? 'Clocked in.' : 'Clocked out.';

        return $this->resource(new AttendanceResource($attendance), $message, 201);
    }
}
