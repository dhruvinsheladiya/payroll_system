<?php

namespace App\Models;

use App\Enums\PayrollStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payroll extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'year',
        'month',
        'status',
        'basic_salary',
        'house_allowance',
        'travel_allowance',
        'overtime_amount',
        'leave_deduction',
        'tax_amount',
        'other_deductions',
        'net_salary',
        'payable_days',
        'present_days',
        'absent_days',
        'half_days',
        'leave_days',
        'unpaid_leave_days',
        'overtime_hours',
        'late_count',
        'snapshot',
        'processed_by',
        'processed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'month' => 'integer',
            'status' => PayrollStatus::class,
            'basic_salary' => 'decimal:2',
            'house_allowance' => 'decimal:2',
            'travel_allowance' => 'decimal:2',
            'overtime_amount' => 'decimal:2',
            'leave_deduction' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'other_deductions' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'overtime_hours' => 'decimal:2',
            'snapshot' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** The HR/admin user who generated this payroll. */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function salarySlips(): HasMany
    {
        return $this->hasMany(SalarySlip::class);
    }

    /** The currently-valid slip (forced re-runs supersede the prior one). */
    public function currentSlip(): HasOne
    {
        return $this->hasOne(SalarySlip::class)->where('is_current', true);
    }
}
