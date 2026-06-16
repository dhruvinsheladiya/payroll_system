@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Department-wise Employee Report</h1>

    <form method="GET" action="{{ route('reports.departments') }}" class="row g-2 mb-3">
        <input type="hidden" name="sort" value="{{ $sort['key'] }}">
        <input type="hidden" name="direction" value="{{ $sort['direction'] }}">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" placeholder="Department name / code">
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Search</button>
            <a href="{{ route('reports.departments') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><x-sort-header column="name" label="Department" :sort="$sort" /></th>
                        <th><x-sort-header column="code" label="Code" :sort="$sort" /></th>
                        <th class="text-end"><x-sort-header column="employees" label="Employees" :sort="$sort" /></th>
                        <th class="text-end"><x-sort-header column="avg_salary" label="Avg Basic Salary" :sort="$sort" /></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $row)
                        <tr>
                            <td>{{ $row->name }}</td>
                            <td><code>{{ $row->code }}</code></td>
                            <td class="text-end">{{ $row->employees_count }}</td>
                            <td class="text-end">
                                @if ($row->employees_avg_basic_salary !== null)
                                    ₹{{ number_format((float) $row->employees_avg_basic_salary, 2) }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">No departments match your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $records->links() }}</div>
</div>
@endsection
