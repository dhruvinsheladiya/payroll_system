@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">My Attendance</h1>

    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-7">
                    <h5 class="mb-1">Today — {{ now()->format('d M Y') }}</h5>
                    @if ($today)
                        <p class="mb-1">
                            Status:
                            <span class="badge bg-{{ $today->status->color() }}">{{ $today->status->label() }}</span>
                        </p>
                        <p class="mb-1 text-muted small">
                            Clock in: {{ $today->clock_in?->format('h:i A') ?? '—' }}
                            @if ($today->late_minutes > 0)
                                <span class="text-danger">({{ $today->late_minutes }} min late)</span>
                            @endif
                            &middot; Clock out: {{ $today->clock_out?->format('h:i A') ?? '—' }}
                        </p>
                        <p class="mb-0 text-muted small">
                            Hours: {{ $today->total_hours }} &middot; Overtime: {{ $today->overtime_hours }}
                        </p>
                    @else
                        <p class="text-muted mb-0">You have not clocked in yet today.</p>
                    @endif
                </div>
                <div class="col-md-5 text-md-end mt-3 mt-md-0">
                    @if (! $today || ! $today->clock_in)
                        <form action="{{ route('attendance.clock-in') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-success btn-lg">Clock In</button>
                        </form>
                    @elseif (! $today->clock_out)
                        <form action="{{ route('attendance.clock-out') }}" method="POST" class="d-inline">
                            @csrf
                            <button type="submit" class="btn btn-danger btn-lg">Clock Out</button>
                        </form>
                    @else
                        <span class="text-muted">Day complete ✓</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <h2 class="h5 mb-2">History</h2>
    <form method="GET" action="{{ route('attendance.me') }}" class="row g-2 mb-3">
        <div class="col-auto">
            <input type="date" name="from" value="{{ $from }}" class="form-control" aria-label="From">
        </div>
        <div class="col-auto">
            <input type="date" name="to" value="{{ $to }}" class="form-control" aria-label="To">
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            <a href="{{ route('attendance.me') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Clock In</th>
                        <th>Clock Out</th>
                        <th class="text-end">Hours</th>
                        <th class="text-end">Late (min)</th>
                        <th class="text-end">Overtime</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($history as $row)
                        <tr>
                            <td>{{ $row->date->format('d M Y') }}</td>
                            <td>{{ $row->clock_in?->format('h:i A') ?? '—' }}</td>
                            <td>{{ $row->clock_out?->format('h:i A') ?? '—' }}</td>
                            <td class="text-end">{{ $row->total_hours }}</td>
                            <td class="text-end">{{ $row->late_minutes }}</td>
                            <td class="text-end">{{ $row->overtime_hours }}</td>
                            <td><span class="badge bg-{{ $row->status->color() }}">{{ $row->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No attendance records.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $history->links() }}</div>
</div>
@endsection
