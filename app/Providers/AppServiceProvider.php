<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\Leave;
use App\Observers\EmployeeObserver;
use App\Observers\LeaveObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Bootstrap 5 markup for paginator links.
        Paginator::useBootstrapFive();

        // Audit observers: employee profile/salary changes + leave status changes.
        Employee::observe(EmployeeObserver::class);
        Leave::observe(LeaveObserver::class);
    }
}
