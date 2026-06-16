<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class AuditLog extends Model
{
    protected $fillable = [
        'auditable_type',
        'auditable_id',
        'event',
        'old_values',
        'new_values',
        'user_id',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /** The audited model (employee, payroll, leave, ...). */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /** The acting user who triggered the change. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
