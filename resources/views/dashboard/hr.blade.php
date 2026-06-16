@extends('layouts.app')

@section('content')
<div class="container">
    <h1 class="h3 mb-3">HR Dashboard</h1>

    @include('dashboard._filter')

    <div class="row g-3">
        <div class="col-md-3">
            <div class="card text-bg-light h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Employees</div>
                    <div class="display-6">{{ $metrics['total_employees'] }}</div>
                    <div class="small text-muted">active</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-light h-100">
                <div class="card-body">
                    <div class="text-muted small">Attendance Records</div>
                    <div class="display-6">{{ $metrics['total_attendance_records'] }}</div>
                    <div class="small text-muted">{{ $range->label }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-light h-100">
                <div class="card-body">
                    <div class="text-muted small">Pending Leave Requests</div>
                    <div class="display-6 text-warning">{{ $metrics['pending_leaves'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-light h-100">
                <div class="card-body">
                    <div class="text-muted small">Processed Payrolls</div>
                    <div class="display-6 text-success">{{ $metrics['processed_payrolls'] }}</div>
                    <div class="small text-muted">{{ $range->label }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
