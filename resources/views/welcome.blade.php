@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow-sm">
                <div class="card-body text-center py-5">
                    <h1 class="h3 mb-3">{{ config('app.name', 'Laravel') }}</h1>
                    <p class="text-muted mb-4">Employee Payroll &amp; Attendance Management System</p>

                    @guest
                        <a href="{{ route('login') }}" class="btn btn-primary me-2">Login</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn btn-outline-secondary">Register</a>
                        @endif
                    @else
                        <a href="{{ url('/home') }}" class="btn btn-primary">Go to Dashboard</a>
                    @endguest
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
