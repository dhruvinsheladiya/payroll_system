<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveStatus;
use App\Enums\LeaveType;
use App\Enums\PayrollStatus;
use App\Jobs\GenerateSalarySlip;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    private const SCALE = 2;

    /**
     * Generate (or regenerate) a monthly payroll for an employee.
     *
     * Idempotent: a completed period is a no-op unless $force is set. The
     * computation is wrapped in a transaction; the queued slip job is dispatched
     * only after the payroll row is committed.
     */
    public function generate(
        Employee $employee,
        int $year,
        int $month,
        User $actor,
        float $otherDeductions = 0.0,
        bool $force = false,
    ): Payroll {
        $shouldDispatch = false;

        $payroll = DB::transaction(function () use ($employee, $year, $month, $actor, $otherDeductions, $force, &$shouldDispatch): Payroll {
            $existing = Payroll::where('employee_id', $employee->id)
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            // Idempotency guard: never recompute / double-pay a completed month.
            if ($existing && $existing->status === PayrollStatus::Completed && ! $force) {
                return $existing;
            }

            $figures = $this->compute($employee, $year, $month, $otherDeductions);
            $snapshot = $this->buildSnapshot($employee, $year, $month, $figures);

            $payroll = Payroll::updateOrCreate(
                ['employee_id' => $employee->id, 'year' => $year, 'month' => $month],
                array_merge($figures['money'], $figures['summary'], [
                    'status' => PayrollStatus::Pending,
                    'processed_by' => $actor->id,
                    'processed_at' => Carbon::now(),
                    'snapshot' => $snapshot,
                ]),
            );

            // A forced re-run supersedes the prior slip.
            if ($force) {
                $payroll->salarySlips()->where('is_current', true)->update(['is_current' => false]);
            }

            $shouldDispatch = true;

            return $payroll;
        });

        // Dispatch after the transaction has committed so the queued job always
        // sees a persisted payroll. Skipped on the completed-month no-op path.
        if ($shouldDispatch) {
            GenerateSalarySlip::dispatch($payroll, $actor->id);
        }

        return $payroll;
    }

    /**
     * Compute money fields (bcmath strings) and the attendance summary.
     *
     * @return array{money: array<string, string>, summary: array<string, mixed>}
     */
    private function compute(Employee $employee, int $year, int $month, float $otherDeductions): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $payableDays = (int) config('payroll.payable_working_days');
        $dailyHours = (string) config('payroll.standard_daily_hours');

        // --- Attendance figures for the month ---
        $attendance = $employee->attendances()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $presentDays = $attendance->where('status', AttendanceStatus::Present)->count();
        $absentDays = $attendance->where('status', AttendanceStatus::Absent)->count();
        $halfDays = $attendance->where('status', AttendanceStatus::HalfDay)->count();
        $lateCount = $attendance->where('late_minutes', '>', 0)->count();
        $overtimeHours = $this->normalize((string) $attendance->sum('overtime_hours'));

        // --- Leave figures: approved leaves are the source of truth ---
        [$leaveDays, $unpaidLeaveDays] = $this->leaveDays($employee, $start, $end);

        // --- Money (bcmath; never float) ---
        $basic = $this->normalize((string) $employee->basic_salary);

        $housePercent = (string) config('payroll.allowances.house_percent');
        $house = bcmul($basic, bcdiv($housePercent, '100', 6), self::SCALE);
        $travel = $this->normalize((string) config('payroll.allowances.travel_fixed'));

        $hourlyRate = bcdiv($basic, bcmul((string) $payableDays, $dailyHours, 6), 6);
        $overtimeMultiplier = (string) config('payroll.overtime.multiplier');
        $overtimeAmount = bcmul(bcmul($overtimeHours, $hourlyRate, 6), $overtimeMultiplier, self::SCALE);

        $perDay = bcdiv($basic, (string) $payableDays, 6);
        $leaveDeduction = bcmul((string) $unpaidLeaveDays, $perDay, self::SCALE);

        $taxable = bcadd(bcadd(bcadd($basic, $house, self::SCALE), $travel, self::SCALE), $overtimeAmount, self::SCALE);
        $taxPercent = (string) config('payroll.tax_percent');
        $tax = bcmul($taxable, bcdiv($taxPercent, '100', 6), self::SCALE);

        $other = $this->normalize(number_format($otherDeductions, 2, '.', ''));

        // Net = basic + allowances + overtime − leave deduction − tax − other
        $net = bcadd($basic, $house, self::SCALE);
        $net = bcadd($net, $travel, self::SCALE);
        $net = bcadd($net, $overtimeAmount, self::SCALE);
        $net = bcsub($net, $leaveDeduction, self::SCALE);
        $net = bcsub($net, $tax, self::SCALE);
        $net = bcsub($net, $other, self::SCALE);

        return [
            'money' => [
                'basic_salary' => $basic,
                'house_allowance' => $house,
                'travel_allowance' => $travel,
                'overtime_amount' => $overtimeAmount,
                'leave_deduction' => $leaveDeduction,
                'tax_amount' => $tax,
                'other_deductions' => $other,
                'net_salary' => $net,
            ],
            'summary' => [
                'payable_days' => $payableDays,
                'present_days' => $presentDays,
                'absent_days' => $absentDays,
                'half_days' => $halfDays,
                'leave_days' => $leaveDays,
                'unpaid_leave_days' => $unpaidLeaveDays,
                'overtime_hours' => $overtimeHours,
                'late_count' => $lateCount,
            ],
        ];
    }

    /**
     * Count approved-leave days within the month (total and unpaid), clipping
     * each leave span to the month boundaries.
     *
     * @return array{0: int, 1: int}
     */
    private function leaveDays(Employee $employee, Carbon $start, Carbon $end): array
    {
        $leaves = $employee->leaves()
            ->where('status', LeaveStatus::Approved)
            ->where('start_date', '<=', $end->toDateString())
            ->where('end_date', '>=', $start->toDateString())
            ->get();

        $total = 0;
        $unpaid = 0;

        foreach ($leaves as $leave) {
            $from = $leave->start_date->greaterThan($start) ? $leave->start_date : $start;
            $to = $leave->end_date->lessThan($end) ? $leave->end_date : $end;
            $days = (int) $from->diffInDays($to) + 1;

            $total += $days;
            if ($leave->leave_type === LeaveType::Unpaid) {
                $unpaid += $days;
            }
        }

        return [$total, $unpaid];
    }

    /**
     * Immutable snapshot rendered onto the slip and never recomputed later.
     *
     * @param  array{money: array<string, string>, summary: array<string, mixed>}  $figures
     * @return array<string, mixed>
     */
    private function buildSnapshot(Employee $employee, int $year, int $month, array $figures): array
    {
        $period = Carbon::create($year, $month, 1);

        return [
            'employee' => [
                'code' => $employee->employee_code,
                'name' => $employee->user->name,
                'email' => $employee->user->email,
                'department' => $employee->department->name,
                'designation' => $employee->designation->title,
                'date_of_joining' => $employee->date_of_joining->toDateString(),
            ],
            'period' => [
                'year' => $year,
                'month' => $month,
                'label' => $period->format('F Y'),
            ],
            'attendance' => $figures['summary'],
            'earnings' => [
                'basic' => $figures['money']['basic_salary'],
                'house_allowance' => $figures['money']['house_allowance'],
                'travel_allowance' => $figures['money']['travel_allowance'],
                'overtime_amount' => $figures['money']['overtime_amount'],
            ],
            'deductions' => [
                'leave_deduction' => $figures['money']['leave_deduction'],
                'tax_amount' => $figures['money']['tax_amount'],
                'other_deductions' => $figures['money']['other_deductions'],
            ],
            'net_salary' => $figures['money']['net_salary'],
            'currency' => config('payroll.currency'),
        ];
    }

    /** Normalize a numeric string to the money scale. */
    private function normalize(string $value): string
    {
        return bcadd($value === '' ? '0' : $value, '0', self::SCALE);
    }
}
