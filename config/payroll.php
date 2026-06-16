<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payroll business rules
    |--------------------------------------------------------------------------
    |
    | All allowance / tax / overtime rules live here — never hardcode them in
    | the PayrollService. Money is computed with bcmath (no float arithmetic).
    |
    */

    'currency' => env('PAYROLL_CURRENCY', '₹'),

    // Allowances derived from the basic salary.
    'allowances' => [
        'house_percent' => (float) env('PAYROLL_HOUSE_PERCENT', 20), // % of basic
        'travel_fixed' => (float) env('PAYROLL_TRAVEL_FIXED', 1600),  // flat amount
    ],

    // Overtime is paid at (hourly rate × multiplier), hourly rate derived from
    // basic / (payable_working_days × standard_daily_hours).
    'overtime' => [
        'multiplier' => (float) env('PAYROLL_OVERTIME_MULTIPLIER', 1.5),
    ],

    // Tax as a percentage of taxable earnings (basic + allowances + overtime).
    'tax_percent' => (float) env('PAYROLL_TAX_PERCENT', 10),

    // Standard payable working days in a month — the divisor for per-day salary.
    'payable_working_days' => (int) env('PAYROLL_PAYABLE_DAYS', 26),

    // Standard paid hours in a working day (for the hourly-rate calculation).
    'standard_daily_hours' => (float) env('PAYROLL_DAILY_HOURS', 8),

    // Where generated salary-slip PDFs are stored (private disk).
    'slip' => [
        'disk' => env('PAYROLL_SLIP_DISK', 'slips'),
        'directory' => env('PAYROLL_SLIP_DIR', 'salary-slips'),
    ],

];
