@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">My Leave</h1>
        <a href="{{ route('leaves.create') }}" class="btn btn-primary">+ Apply for Leave</a>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th class="text-end">Days</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Decision Note</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($leaves as $leave)
                        <tr>
                            <td>{{ $leave->leave_type->label() }}</td>
                            <td>{{ $leave->start_date->format('d M Y') }}</td>
                            <td>{{ $leave->end_date->format('d M Y') }}</td>
                            <td class="text-end">{{ $leave->total_days }}</td>
                            <td class="text-truncate" style="max-width: 220px;">{{ $leave->reason }}</td>
                            <td><span class="badge bg-{{ $leave->status->color() }}">{{ $leave->status->label() }}</span></td>
                            <td class="text-muted small">{{ $leave->decision_note ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No leave requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $leaves->links() }}</div>
</div>
@endsection
