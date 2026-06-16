@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Leave Requests</h1>

    <form method="GET" action="{{ route('leaves.index') }}" class="row g-2 mb-3">
        <div class="col-md-4">
            <input type="text" name="search" value="{{ $search }}" class="form-control"
                   placeholder="Search employee by name / code / email">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach ($statuses as $s)
                    <option value="{{ $s->value }}" @selected($status === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Filter</button>
            <a href="{{ route('leaves.index') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th class="text-end">Days</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leaves as $leave)
                        <tr>
                            <td>
                                <code>{{ $leave->employee->employee_code }}</code>
                                {{ $leave->employee->user->name }}
                            </td>
                            <td>{{ $leave->leave_type->label() }}</td>
                            <td>{{ $leave->start_date->format('d M Y') }}</td>
                            <td>{{ $leave->end_date->format('d M Y') }}</td>
                            <td class="text-end">{{ $leave->total_days }}</td>
                            <td><span class="badge bg-{{ $leave->status->color() }}">{{ $leave->status->label() }}</span></td>
                            <td class="text-end text-nowrap">
                                @if ($leave->status === App\Enums\LeaveStatus::Pending)
                                    @can('approve', $leave)
                                        <form action="{{ route('leaves.approve', $leave) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Approve this leave?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success">Approve</button>
                                        </form>
                                    @endcan
                                    @can('reject', $leave)
                                        <form action="{{ route('leaves.reject', $leave) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Reject this leave?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                        </form>
                                    @endcan
                                @else
                                    <span class="text-muted small">
                                        by {{ $leave->approver?->name ?? '—' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No leave requests found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $leaves->links() }}</div>
</div>
@endsection
