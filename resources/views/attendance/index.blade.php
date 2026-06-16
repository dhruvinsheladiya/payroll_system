@extends('layouts.app')

@php
    $hm = fn (int $minutes) => intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
@endphp

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Attendance Records</h1>

    <form method="GET" action="{{ route('attendance.index') }}" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control"
                   placeholder="Search employee by name / code / email">
        </div>
        <div class="col-auto">
            <input type="date" name="from" value="{{ $from }}" class="form-control" aria-label="From">
        </div>
        <div class="col-auto">
            <input type="date" name="to" value="{{ $to }}" class="form-control" aria-label="To">
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            <a href="{{ route('attendance.index') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Employee</th>
                        <th>Department</th>
                        <th>First In</th>
                        <th>Last Out</th>
                        <th class="text-end">Work</th>
                        <th class="text-end">Break</th>
                        <th class="text-end">Late</th>
                        <th class="text-end">OT</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $row)
                        <tr>
                            <td>{{ $row->date->format('d M Y') }}</td>
                            <td>
                                <code>{{ $row->employee->employee_code }}</code>
                                {{ $row->employee->user->name }}
                            </td>
                            <td>{{ $row->employee->department->name }}</td>
                            <td>{{ $row->first_in?->format('h:i A') ?? '—' }}</td>
                            <td>{{ $row->last_out?->format('h:i A') ?? '—' }}</td>
                            <td class="text-end">{{ $hm($row->total_work_minutes) }}</td>
                            <td class="text-end">{{ $hm($row->total_break_minutes) }}</td>
                            <td class="text-end">{{ $row->late_minutes }}</td>
                            <td class="text-end">{{ $row->overtime_hours }}</td>
                            <td><span class="badge bg-{{ $row->status->color() }}">{{ $row->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">No attendance records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $records->links() }}</div>
</div>
@endsection
