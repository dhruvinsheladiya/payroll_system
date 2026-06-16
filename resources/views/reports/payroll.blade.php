@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Payroll Report</h1>

    <form method="GET" action="{{ route('reports.payroll') }}" class="row g-2 mb-3">
        <input type="hidden" name="sort" value="{{ $sort['key'] }}">
        <input type="hidden" name="direction" value="{{ $sort['direction'] }}">
        <div class="col-md-3">
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Employee name / code / email">
        </div>
        <div class="col-md-2">
            <select name="department" class="form-select">
                <option value="">All departments</option>
                @foreach ($departments as $d)
                    <option value="{{ $d->id }}" @selected((string) ($filters['department'] ?? '') === (string) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><input type="number" name="year" value="{{ $filters['year'] ?? '' }}" class="form-control" placeholder="Year" style="width:110px"></div>
        <div class="col-auto"><input type="number" name="month" value="{{ $filters['month'] ?? '' }}" min="1" max="12" class="form-control" placeholder="Month" style="width:110px"></div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            <a href="{{ route('reports.payroll') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><x-sort-header column="period" label="Period" :sort="$sort" /></th>
                        <th><x-sort-header column="code" label="Code" :sort="$sort" /></th>
                        <th><x-sort-header column="employee" label="Employee" :sort="$sort" /></th>
                        <th>Department</th>
                        <th class="text-end"><x-sort-header column="net" label="Net Salary" :sort="$sort" /></th>
                        <th><x-sort-header column="status" label="Status" :sort="$sort" /></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $row)
                        <tr>
                            <td>{{ \Carbon\Carbon::create($row->year, $row->month, 1)->format('M Y') }}</td>
                            <td><code>{{ $row->employee->employee_code }}</code></td>
                            <td>{{ $row->employee->user->name }}</td>
                            <td>{{ $row->employee->department->name }}</td>
                            <td class="text-end">₹{{ number_format((float) $row->net_salary, 2) }}</td>
                            <td><span class="badge bg-{{ $row->status->color() }}">{{ $row->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No payroll records match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $records->links() }}</div>
</div>
@endsection
