<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * A leave request. `approver` is included only when eager-loaded.
 *
 * @mixin \App\Models\Leave
 */
class LeaveResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'leave_type' => $this->enumValue($this->leave_type),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'total_days' => $this->total_days,
            'reason' => $this->reason,
            'status' => $this->enumValue($this->status),
            'approved_at' => $this->asDate($this->approved_at),
            'decision_note' => $this->decision_note,
            'approver' => $this->whenLoaded('approver', fn () => $this->approver ? [
                'id' => $this->approver->id,
                'name' => $this->approver->name,
            ] : null),
        ];
    }
}
