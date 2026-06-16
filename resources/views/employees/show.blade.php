@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 mb-0">
                    {{ $employee->user->name }}
                    <span class="badge bg-{{ $employee->is_active ? 'success' : 'secondary' }} align-middle">
                        {{ $employee->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </h1>
                <div class="d-flex gap-2">
                    @can('update', $employee)
                        <a href="{{ route('employees.edit', $employee) }}" class="btn btn-outline-primary">Edit</a>
                    @endcan
                    <a href="{{ route('employees.index') }}" class="btn btn-link">Back to list</a>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Employee Code</dt>
                        <dd class="col-sm-8"><code>{{ $employee->employee_code }}</code></dd>

                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8">{{ $employee->user->email }}</dd>

                        <dt class="col-sm-4">Phone</dt>
                        <dd class="col-sm-8">{{ $employee->phone ?: '—' }}</dd>

                        <dt class="col-sm-4">Department</dt>
                        <dd class="col-sm-8">{{ $employee->department->name }}</dd>

                        <dt class="col-sm-4">Designation</dt>
                        <dd class="col-sm-8">{{ $employee->designation->title }}</dd>

                        <dt class="col-sm-4">Employment Type</dt>
                        <dd class="col-sm-8">{{ $employee->employment_type->label() }}</dd>

                        <dt class="col-sm-4">Date of Joining</dt>
                        <dd class="col-sm-8">{{ $employee->date_of_joining->format('d M Y') }}</dd>

                        <dt class="col-sm-4">Basic Salary</dt>
                        <dd class="col-sm-8">₹{{ number_format((float) $employee->basic_salary, 2) }}</dd>
                    </dl>
                </div>
                @can('delete', $employee)
                    <div class="card-footer text-end">
                        <form action="{{ route('employees.destroy', $employee) }}" method="POST"
                              onsubmit="return confirm('Archive {{ $employee->employee_code }}? Their login is kept.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger">Archive Employee</button>
                        </form>
                    </div>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection
