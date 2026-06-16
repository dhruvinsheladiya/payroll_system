@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">Audit Log</h1>

    <form method="GET" action="{{ route('audit-logs.index') }}" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="event" class="form-select" onchange="this.form.submit()">
                <option value="">All events</option>
                @foreach ($events as $e)
                    <option value="{{ $e }}" @selected($event === $e)>{{ $e }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <a href="{{ route('audit-logs.index') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>When</th>
                        <th>Record</th>
                        <th>Event</th>
                        <th>Change (old → new)</th>
                        <th>Actor</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $keys = array_unique(array_merge(
                                array_keys($log->old_values ?? []),
                                array_keys($log->new_values ?? []),
                            ));
                        @endphp
                        <tr>
                            <td class="text-muted small text-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td>{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                            <td><span class="badge bg-secondary">{{ $log->event }}</span></td>
                            <td class="small">
                                @foreach ($keys as $key)
                                    <div>
                                        <strong>{{ $key }}:</strong>
                                        <span class="text-muted">{{ \Illuminate\Support\Arr::get($log->old_values, $key) ?? '—' }}</span>
                                        &rarr;
                                        <span>{{ \Illuminate\Support\Arr::get($log->new_values, $key) ?? '—' }}</span>
                                    </div>
                                @endforeach
                            </td>
                            <td>{{ $log->user?->name ?? 'System' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No audit entries yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection
