@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">My Dashboard</h1>

    @include('dashboard._filter')

    <div class="row g-3">
        <div class="col-md-3">
            <div class="card text-bg-light h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Working Days</div>
                    <div class="display-6">{{ $metrics['total_working_days'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-light h-100">
                <div class="card-body">
                    <div class="text-muted small">Present Days</div>
                    <div class="display-6 text-success">{{ $metrics['present_days'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-light h-100">
                <div class="card-body">
                    <div class="text-muted small">Leave Days</div>
                    <div class="display-6 text-info">{{ $metrics['leave_days'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-light h-100">
                <div class="card-body">
                    <div class="text-muted small">Overtime Hours</div>
                    <div class="display-6">{{ number_format($metrics['overtime_hours'], 2) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <h2 class="h6 mb-1">Latest Salary Slip</h2>
                @if ($metrics['latest_slip'])
                    <span class="text-muted">{{ $metrics['latest_slip']->slip_number }}</span>
                @else
                    <span class="text-muted">No salary slip yet.</span>
                @endif
            </div>
            @if ($metrics['latest_slip'])
                <a href="{{ route('salary-slips.download', $metrics['latest_slip']) }}" class="btn btn-outline-secondary">Download</a>
            @endif
        </div>
    </div>
</div>
@endsection
