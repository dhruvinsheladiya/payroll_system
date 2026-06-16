@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1 class="h3 mb-0">Add Employee</h1>
                <a href="{{ route('employees.index') }}" class="btn btn-link">Back to list</a>
            </div>

            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('employees.store') }}">
                        @csrf
                        @include('employees._form')

                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Create Employee</button>
                            <a href="{{ route('employees.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
            <p class="text-muted small mt-2">
                A temporary password will be generated and shown once after creation.
                The employee code is assigned automatically.
            </p>
        </div>
    </div>
</div>
@endsection
