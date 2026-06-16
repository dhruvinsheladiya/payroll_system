<?php

use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Public self-registration is disabled — employees are onboarded by HR only.
Auth::routes(['register' => false]);

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::middleware('auth')->group(function (): void {
    // Archive views/actions are declared before the resource so /archived is not
    // captured by the {employee} wildcard; restore binds the soft-deleted model.
    Route::get('employees/archived', [EmployeeController::class, 'archived'])->name('employees.archived');
    Route::put('employees/{employee}/restore', [EmployeeController::class, 'restore'])
        ->withTrashed()
        ->name('employees.restore');

    Route::resource('employees', EmployeeController::class);
});
