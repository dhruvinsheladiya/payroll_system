@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Payroll</h1>
        @can('create', App\Models\Payroll::class)
            <a href="{{ route('payrolls.create') }}" class="btn btn-primary">Generate Payroll</a>
        @endcan
    </div>

    <form method="GET" action="{{ route('payrolls.index') }}" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control"
                   placeholder="Search employee by name / code / email">
        </div>
        <div class="col-auto">
            <input type="number" name="year" value="{{ $year }}" class="form-control" placeholder="Year" style="width:110px">
        </div>
        <div class="col-auto">
            <input type="number" name="month" value="{{ $month }}" min="1" max="12" class="form-control" placeholder="Month" style="width:110px">
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            <a href="{{ route('payrolls.index') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Period</th>
                        <th>Employee</th>
                        <th class="text-end">Net Salary</th>
                        <th>Status</th>
                        <th class="text-end">Slip</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payrolls as $payroll)
                        <tr>
                            <td>{{ \Carbon\Carbon::create($payroll->year, $payroll->month, 1)->format('M Y') }}</td>
                            <td>
                                <code>{{ $payroll->employee->employee_code }}</code>
                                {{ $payroll->employee->user->name }}
                            </td>
                            <td class="text-end">₹{{ number_format((float) $payroll->net_salary, 2) }}</td>
                            <td><span class="badge bg-{{ $payroll->status->color() }}">{{ $payroll->status->label() }}</span></td>
                            <td class="text-end">
                                @if ($payroll->currentSlip)
                                    <a href="{{ route('salary-slips.download', $payroll->currentSlip) }}" class="btn btn-sm btn-outline-secondary">Download</a>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No payroll records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $payrolls->links() }}</div>
</div>
@endsection
