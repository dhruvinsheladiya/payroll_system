<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /** Read-only audit trail for HR / Super Admin. */
    public function index(Request $request): View
    {
        $this->authorize(Permission::ViewReports->value);

        $logs = AuditLog::query()
            ->with(['user', 'auditable'])
            ->when($request->filled('event'), fn ($q) => $q->where('event', $request->string('event')))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $events = AuditLog::query()->distinct()->orderBy('event')->pluck('event');

        return view('audit-logs.index', [
            'logs' => $logs,
            'events' => $events,
            'event' => $request->query('event'),
        ]);
    }
}
