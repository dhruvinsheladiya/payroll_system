<?php

namespace App\Support;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

/**
 * Resolves a dashboard/report date filter into a concrete [start, end] range.
 * Supported keys: today, week, month (default), year, custom.
 */
class DateRange
{
    public function __construct(
        public readonly string $key,
        public readonly CarbonInterface $start,
        public readonly CarbonInterface $end,
        public readonly string $label,
    ) {
    }

    public static function fromRequest(Request $request): self
    {
        return self::make(
            $request->query('range', 'month'),
            $request->query('from'),
            $request->query('to'),
        );
    }

    public static function make(string $key, ?string $from = null, ?string $to = null): self
    {
        $now = Carbon::now();

        return match ($key) {
            'today' => new self('today', $now->copy()->startOfDay(), $now->copy()->endOfDay(), 'Today'),
            'week' => new self('week', $now->copy()->startOfWeek(), $now->copy()->endOfWeek(), 'This Week'),
            'year' => new self('year', $now->copy()->startOfYear(), $now->copy()->endOfYear(), 'This Year'),
            'custom' => self::custom($from, $to),
            default => new self('month', $now->copy()->startOfMonth(), $now->copy()->endOfMonth(), 'This Month'),
        };
    }

    private static function custom(?string $from, ?string $to): self
    {
        $now = Carbon::now();
        $start = $from ? Carbon::parse($from)->startOfDay() : $now->copy()->startOfMonth();
        $end = $to ? Carbon::parse($to)->endOfDay() : $now->copy()->endOfMonth();

        return new self('custom', $start, $end, 'Custom Range');
    }

    /** Boundaries for a DATE column (Y-m-d strings). */
    public function startDate(): string
    {
        return $this->start->toDateString();
    }

    public function endDate(): string
    {
        return $this->end->toDateString();
    }
}
