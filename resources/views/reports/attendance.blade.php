@extends('layouts.app')

@php
    $hm = fn (int $minutes) => intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
@endphp

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Attendance Report</h1>

    <form method="GET" action="{{ route('reports.attendance') }}" class="row g-2 mb-3">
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
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto"><input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control"></div>
        <div class="col-auto"><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control"></div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            <a href="{{ route('reports.attendance') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th><x-sort-header column="date" label="Date" :sort="$sort" /></th>
                        <th><x-sort-header column="code" label="Code" :sort="$sort" /></th>
                        <th><x-sort-header column="employee" label="Employee" :sort="$sort" /></th>
                        <th>Department</th>
                        <th class="text-end"><x-sort-header column="hours" label="Work" :sort="$sort" /></th>
                        <th class="text-end">Break</th>
                        <th class="text-end"><x-sort-header column="overtime" label="OT" :sort="$sort" /></th>
                        <th><x-sort-header column="status" label="Status" :sort="$sort" /></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $row)
                        <tr>
                            <td>{{ $row->date->format('d M Y') }}</td>
                            <td><code>{{ $row->employee->employee_code }}</code></td>
                            <td>{{ $row->employee->user->name }}</td>
                            <td>{{ $row->employee->department->name }}</td>
                            <td class="text-end">{{ $hm($row->total_work_minutes) }}</td>
                            <td class="text-end">{{ $hm($row->total_break_minutes) }}</td>
                            <td class="text-end">{{ $row->overtime_hours }}</td>
                            <td><span class="badge bg-{{ $row->status->color() }}">{{ $row->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No attendance records match your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $records->links() }}</div>
</div>
@endsection
