<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SalarySlipController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Public self-registration is disabled — employees are onboarded by HR only.
Auth::routes(['register' => false]);

Route::middleware('auth')->group(function (): void {
    // Role-aware dashboard (login lands here).
    Route::get('/home', [DashboardController::class, 'index'])->name('home');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Archive views/actions are declared before the resource so /archived is not
    // captured by the {employee} wildcard; restore binds the soft-deleted model.
    Route::get('employees/archived', [EmployeeController::class, 'archived'])->name('employees.archived');
    Route::put('employees/{employee}/restore', [EmployeeController::class, 'restore'])
        ->withTrashed()
        ->name('employees.restore');

    Route::resource('employees', EmployeeController::class);

    // Attendance — HR listing (all employees).
    Route::get('attendance', [AttendanceController::class, 'index'])->name('attendance.index');

    // Leave — HR review/approval.
    Route::get('leaves', [LeaveController::class, 'index'])->name('leaves.index');
    Route::post('leaves/{leave}/approve', [LeaveController::class, 'approve'])->name('leaves.approve');
    Route::post('leaves/{leave}/reject', [LeaveController::class, 'reject'])->name('leaves.reject');

    // Payroll — HR generation + listing.
    Route::get('payrolls', [PayrollController::class, 'index'])->name('payrolls.index');
    Route::get('payrolls/create', [PayrollController::class, 'create'])->name('payrolls.create');
    Route::post('payrolls', [PayrollController::class, 'store'])->name('payrolls.store');

    // Salary-slip download (HR all, employee own — authorized per slip, private disk).
    Route::get('salary-slips/{slip}/download', [SalarySlipController::class, 'download'])->name('salary-slips.download');

    // Employee self-service — requires an employee profile (graceful redirect otherwise).
    Route::middleware('employee.profile')->group(function (): void {
        Route::get('attendance/me', [AttendanceController::class, 'me'])->name('attendance.me');
        Route::post('attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
        Route::post('attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');

        Route::get('leaves/me', [LeaveController::class, 'me'])->name('leaves.me');
        Route::get('leaves/create', [LeaveController::class, 'create'])->name('leaves.create');
        Route::post('leaves', [LeaveController::class, 'store'])->name('leaves.store');

        Route::get('salary-slips', [SalarySlipController::class, 'index'])->name('salary-slips.index');
    });

    // Reports (HR/Admin) — search, whitelisted sort, pagination.
    Route::get('reports/attendance', [ReportController::class, 'attendance'])->name('reports.attendance');
    Route::get('reports/payroll', [ReportController::class, 'payroll'])->name('reports.payroll');
    Route::get('reports/departments', [ReportController::class, 'departments'])->name('reports.departments');
    Route::get('reports/leaves', [ReportController::class, 'leaves'])->name('reports.leaves');

    // Audit log — read-only trail (HR/Admin).
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
});
