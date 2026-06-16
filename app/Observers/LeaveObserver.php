<?php

namespace App\Observers;

use App\Models\Leave;
use App\Support\Audit;

class LeaveObserver
{
    /** Audit leave status transitions (approve / reject). */
    public function updated(Leave $leave): void
    {
        if (! array_key_exists('status', $leave->getChanges())) {
            return;
        }

        Audit::log(
            $leave,
            'leave_status_changed',
            ['status' => $leave->getOriginal('status')],
            ['status' => $leave->getAttribute('status'), 'approved_by' => $leave->approved_by],
        );
    }
}
