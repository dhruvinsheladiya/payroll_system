<?php

namespace App\Enums;

enum LeaveType: string
{
    case Casual = 'casual';
    case Sick = 'sick';
    case Paid = 'paid';
    case Unpaid = 'unpaid';

    public function label(): string
    {
        return match ($this) {
            self::Casual => 'Casual Leave',
            self::Sick => 'Sick Leave',
            self::Paid => 'Paid Leave',
            self::Unpaid => 'Unpaid Leave',
        };
    }

    /** Whether this leave type is deducted from salary (unpaid). */
    public function isPaid(): bool
    {
        return $this !== self::Unpaid;
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
