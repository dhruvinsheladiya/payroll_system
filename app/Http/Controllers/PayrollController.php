<?php

namespace App\Http\Controllers;

use App\Http\Requests\GeneratePayrollRequest;
use App\Models\Employee;
use App\Models\Payroll;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(private readonly PayrollService $service)
    {
    }

    /** HR/Admin: payroll listing with period filter + employee search. */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Payroll::class);

        $payrolls = Payroll::query()
            ->with(['employee.user', 'currentSlip'])
            ->when($request->filled('year'), fn ($q) => $q->where('year', $request->integer('year')))
            ->when($request->filled('month'), fn ($q) => $q->where('month', $request->integer('month')))
            ->when(
                $request->filled('search'),
                fn ($q) => $q->whereHas('employee', fn ($e) => $e->search($request->string('search')))
            )
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderBy('employee_id')
            ->paginate(15)
            ->withQueryString();

        return view('payrolls.index', [
            'payrolls' => $payrolls,
            'search' => $request->query('search'),
            'year' => $request->query('year'),
            'month' => $request->query('month'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Payroll::class);

        return view('payrolls.create', [
            'currentYear' => (int) Carbon::now()->year,
            'currentMonth' => (int) Carbon::now()->month,
        ]);
    }

    /** Generate payroll for every active employee for the chosen month. */
    public function store(GeneratePayrollRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $actor = $request->user();

        $count = 0;
        Employee::active()->with(['user', 'department', 'designation'])->chunkById(100, function ($employees) use ($data, $actor, &$count): void {
            foreach ($employees as $employee) {
                $this->service->generate($employee, $data['year'], $data['month'], $actor, 0.0, $data['force']);
                $count++;
            }
        });

        $period = Carbon::create($data['year'], $data['month'], 1)->format('F Y');

        return redirect()
            ->route('payrolls.index', ['year' => $data['year'], 'month' => $data['month']])
            ->with('status', "Payroll generation queued for {$count} employees ({$period}).");
    }
}
