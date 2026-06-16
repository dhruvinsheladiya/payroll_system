<?php

use App\Enums\Permission;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EmployeeController;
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

    /*
    |----------------------------------------------------------------------
    | Stubbed endpoints — pending core modules (Steps 6–8).
    |----------------------------------------------------------------------
    | Routed and Sanctum-protected so the surface is discoverable, but they
    | return 501 until the owning modules land. Permission middleware will be
    | attached when each module is implemented.
    */
    $notImplemented = static fn (): JsonResponse => response()->json([
        'success' => false,
        'message' => 'This endpoint is not implemented yet.',
    ], 501);

    // TODO (pending core modules): Attendance module (Step 6) — list own/all attendance.
    Route::get('attendance', $notImplemented)->name('api.attendance.index');
    // TODO (pending core modules): Attendance module (Step 6) — clock in/out.
    Route::post('attendance', $notImplemented)->name('api.attendance.store');
    // TODO (pending core modules): Leave module (Step 7) — apply for leave (overlap-guarded).
    Route::post('leave-request', $notImplemented)->name('api.leave-request.store');
    // TODO (pending core modules): Payroll module (Step 8) — list payroll / salary slips.
    Route::get('payroll', $notImplemented)->name('api.payroll.index');
});
