<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\LeaveController;
use Illuminate\Http\JsonResponse;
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

    /*
    |----------------------------------------------------------------------
    | Stubbed endpoint — pending core module (Step 8).
    |----------------------------------------------------------------------
    | Routed and Sanctum-protected so the surface is discoverable, but returns
    | 501 until the Payroll module lands. Permission middleware will be attached
    | when the module is implemented.
    */
    // TODO (pending core modules): Payroll module (Step 8) — list payroll / salary slips.
    Route::get('payroll', static fn (): JsonResponse => response()->json([
        'success' => false,
        'message' => 'This endpoint is not implemented yet.',
    ], 501))->name('api.payroll.index');
});
