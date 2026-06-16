<?php

namespace App\Models;

use App\Enums\EmploymentType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'employee_code',
        'phone',
        'date_of_joining',
        'department_id',
        'designation_id',
        'employment_type',
        'basic_salary',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'date_of_joining' => 'date',
            'employment_type' => EmploymentType::class,
            'basic_salary' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // Auto-generate EMP-0001 from the next id, counting archived rows so
        // codes are never reused.
        static::creating(function (Employee $employee): void {
            if (empty($employee->employee_code)) {
                $employee->employee_code = static::generateEmployeeCode();
            }
        });
    }

    public static function generateEmployeeCode(): string
    {
        $nextId = (static::withTrashed()->max('id') ?? 0) + 1;

        return 'EMP-'.str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }

    // --- Relationships -----------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    public function salarySlips(): HasMany
    {
        return $this->hasMany(SalarySlip::class);
    }

    // --- Accessors ---------------------------------------------------------

    /** Convenience: the employee's name comes from the linked user. */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->user?->name);
    }

    protected function email(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->user?->email);
    }

    // --- Scopes ------------------------------------------------------------

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
