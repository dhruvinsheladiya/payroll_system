<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Services\DashboardService;
use App\Support\DateRange;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $service)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $range = DateRange::fromRequest($request);

        // HR / Super Admin see the organisation dashboard.
        if ($user->can(Permission::ViewReports->value)) {
            return view('dashboard.hr', [
                'metrics' => $this->service->hrMetrics($range),
                'range' => $range,
            ]);
        }

        // Employees see only their own figures.
        if ($user->employee !== null) {
            return view('dashboard.employee', [
                'metrics' => $this->service->employeeMetrics($user->employee, $range),
                'range' => $range,
            ]);
        }

        abort(403);
    }
}
