<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\PayrollController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API (Sanctum)
|--------------------------------------------------------------------------
| All responses use the shared JSON envelope (see Api\Concerns\ApiResponses).
| Authorization mirrors the web layer: spatie permission/role middleware +
| the same Policies. Public endpoints are limited to login.
*/

// Public — issues a Sanctum token.
Route::post('login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function (): void {
    // Current authenticated identity (token sanity check).
    Route::get('user', fn (Request $request) => $request->user())->name('api.user');

    // Employees — gated by the same permission as the web module.
    Route::get('employees', [EmployeeController::class, 'index'])
        ->middleware('permission:'.Permission::ManageEmployees->value)
        ->name('api.employees.index');

    // Attendance — list own (or all, for staff) + clock in/out via the shared
    // AttendanceService. `view own data|view reports` lets employees see their
    // own records and staff see everyone's; the controller branches on capability.
    Route::get('attendance', [AttendanceController::class, 'index'])
        ->middleware('permission:'.Permission::ViewOwnData->value.'|'.Permission::ViewReports->value)
        ->name('api.attendance.index');
    Route::post('attendance', [AttendanceController::class, 'store'])
        ->middleware('permission:'.Permission::MarkAttendance->value)
        ->name('api.attendance.store');

    // Leave — apply (overlap-guarded) via the shared LeaveService.
    Route::post('leave-request', [LeaveController::class, 'store'])
        ->middleware('permission:'.Permission::ApplyLeave->value)
        ->name('api.leave-request.store');

    // Payroll — list own (or all, for staff) from the stored snapshot. Staff
    // (process payroll / view reports) see everyone and may filter by
    // employee_id; employees see only their own. year/month narrow the period.
    Route::get('payroll', [PayrollController::class, 'index'])
        ->middleware('permission:'.Permission::ViewOwnData->value.'|'.Permission::ViewReports->value.'|'.Permission::ProcessPayroll->value)
        ->name('api.payroll.index');
});
