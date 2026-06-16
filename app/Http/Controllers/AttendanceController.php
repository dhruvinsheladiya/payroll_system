<?php

namespace App\Http\Controllers;

use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $service)
    {
    }

    /** Employee self-service screen: today's status + own history. */
    public function me(Request $request): View
    {
        $this->authorize('mark', Attendance::class);

        $employee = $request->user()->employee;

        $today = $employee->attendances()->with('sessions')->whereDate('date', Carbon::today())->first();

        $history = $employee->attendances()
            ->when($request->filled('from'), fn ($q) => $q->whereDate('date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('date', '<=', $request->date('to')))
            ->orderByDesc('date')
            ->paginate(10)
            ->withQueryString();

        return view('attendance.me', [
            'today' => $today,
            'history' => $history,
            'from' => $request->query('from'),
            'to' => $request->query('to'),
        ]);
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $this->authorize('mark', Attendance::class);

        try {
            $this->service->clockIn($request->user()->employee);
        } catch (AttendanceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Clocked in successfully.');
    }

    public function clockOut(Request $request): RedirectResponse
    {
        $this->authorize('mark', Attendance::class);

        try {
            $this->service->clockOut($request->user()->employee);
        } catch (AttendanceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Clocked out successfully.');
    }

    /** HR/Admin: all employees' attendance with search + date-range filter. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Attendance::class);

        $records = Attendance::query()
            ->with(['employee.user', 'employee.department'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = $request->string('search');
                $q->whereHas('employee', fn ($e) => $e->search($term));
            })
            ->when($request->filled('from'), fn ($q) => $q->whereDate('date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('date', '<=', $request->date('to')))
            ->orderByDesc('date')
            ->orderBy('employee_id')
            ->paginate(15)
            ->withQueryString();

        return view('attendance.index', [
            'records' => $records,
            'search' => $request->query('search'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
        ]);
    }
}
