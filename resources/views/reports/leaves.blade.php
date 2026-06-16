@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Leave Report</h1>

    <form method="GET" action="{{ route('reports.leaves') }}" class="row g-2 mb-3">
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
        <div class="col-md-2">
            <select name="type" class="form-select">
                <option value="">All types</option>
                @foreach ($types as $t)
                    <option value="{{ $t->value }}" @selected(($filters['type'] ?? '') === $t->value)>{{ $t->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            <a href="{{ route('reports.leaves') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><x-sort-header column="code" label="Code" :sort="$sort" /></th>
                        <th><x-sort-header column="employee" label="Employee" :sort="$sort" /></th>
                        <th>Department</th>
                        <th><x-sort-header column="type" label="Type" :sort="$sort" /></th>
                        <th><x-sort-header column="start" label="From" :sort="$sort" /></th>
                        <th>To</th>
                        <th class="text-end"><x-sort-header column="days" label="Days" :sort="$sort" /></th>
                        <th><x-sort-header column="status" label="Status" :sort="$sort" /></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $row)
                        <tr>
                            <td><code>{{ $row->employee->employee_code }}</code></td>
                            <td>{{ $row->employee->user->name }}</td>
                            <td>{{ $row->employee->department->name }}</td>
                            <td>{{ $row->leave_type->label() }}</td>
                            <td>{{ $row->start_date->format('d M Y') }}</td>
                            <td>{{ $row->end_date->format('d M Y') }}</td>
                            <td class="text-end">{{ $row->total_days }}</td>
                            <td><span class="badge bg-{{ $row->status->color() }}">{{ $row->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No leave records match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $records->links() }}</div>
</div>
@endsection
