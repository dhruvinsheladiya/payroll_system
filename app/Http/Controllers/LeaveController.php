<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Http\Requests\RejectLeaveRequest;
use App\Http\Requests\StoreLeaveRequest;
use App\Models\Leave;
use App\Services\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    public function __construct(private readonly LeaveService $service)
    {
    }

    /** Employee: own leave history. */
    public function me(Request $request): View
    {
        $this->authorize('create', Leave::class);

        $leaves = $request->user()->employee
            ->leaves()
            ->orderByDesc('id')
            ->paginate(10);

        return view('leaves.me', ['leaves' => $leaves]);
    }

    public function create(): View
    {
        $this->authorize('create', Leave::class);

        return view('leaves.create', ['leaveTypes' => LeaveType::cases()]);
    }

    public function store(StoreLeaveRequest $request): RedirectResponse
    {
        $this->service->apply($request->user()->employee, $request->validated());

        return redirect()->route('leaves.me')->with('status', 'Leave request submitted.');
    }

    /** HR/Admin: all leave requests with status filter + employee search. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Leave::class);

        $leaves = Leave::query()
            ->with(['employee.user', 'approver'])
            ->when(
                $request->filled('status'),
                fn ($q) => $q->where('status', $request->string('status'))
            )
            ->when(
                $request->filled('search'),
                fn ($q) => $q->whereHas('employee', fn ($e) => $e->search($request->string('search')))
            )
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('leaves.index', [
            'leaves' => $leaves,
            'statuses' => LeaveStatus::cases(),
            'status' => $request->query('status'),
            'search' => $request->query('search'),
        ]);
    }

    public function approve(Request $request, Leave $leave): RedirectResponse
    {
        $this->authorize('approve', $leave);

        if ($leave->status !== LeaveStatus::Pending) {
            return back()->with('error', 'Only pending leave requests can be approved.');
        }

        $this->service->approve($leave, $request->user());

        return back()->with('status', "Leave #{$leave->id} approved.");
    }

    public function reject(RejectLeaveRequest $request, Leave $leave): RedirectResponse
    {
        $this->authorize('reject', $leave);

        if ($leave->status !== LeaveStatus::Pending) {
            return back()->with('error', 'Only pending leave requests can be rejected.');
        }

        $this->service->reject($leave, $request->user(), $request->validated()['decision_note'] ?? null);

        return back()->with('status', "Leave #{$leave->id} rejected.");
    }
}
