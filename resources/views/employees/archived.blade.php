@extends('layouts.app')

@section('content')
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="h3 mb-0">Archived Employees</h1>
        <a href="{{ route('employees.index') }}" class="btn btn-link">← Active employees</a>
    </div>

    <form method="GET" action="{{ route('employees.archived') }}" class="row g-2 mb-3">
        <div class="col-md-6">
            <input type="text" name="search" value="{{ $search }}" class="form-control"
                   placeholder="Search by name, code or email">
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-outline-secondary">Search</button>
            <a href="{{ route('employees.archived') }}" class="btn btn-link">Reset</a>
        </div>
    </form>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Archived At</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td><code>{{ $employee->employee_code }}</code></td>
                            <td>
                                {{ $employee->user->name }}
                                <div class="text-muted small">{{ $employee->user->email }}</div>
                            </td>
                            <td>{{ $employee->department->name }}</td>
                            <td>{{ $employee->designation->title }}</td>
                            <td>{{ $employee->deleted_at?->format('d M Y H:i') }}</td>
                            <td class="text-end">
                                @can('restore', $employee)
                                    <form action="{{ route('employees.restore', $employee) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Restore {{ $employee->employee_code }}?');">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn btn-sm btn-outline-success">Restore</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No archived employees.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $employees->links() }}
    </div>
</div>
@endsection
