<?php

namespace App\Enums;

/**
 * Canonical list of granular permissions. These names are seeded into
 * spatie/laravel-permission and used by @can(...) / authorize(...) checks.
 */
enum Permission: string
{
    // Employee management
    case ManageEmployees = 'manage employees';
    case ArchiveEmployees = 'archive employees';
    case ManageHrManagers = 'manage hr managers';

    // Leave
    case ApproveLeave = 'approve leave';
    case RejectLeave = 'reject leave';

    // Payroll
    case ProcessPayroll = 'process payroll';
    case GenerateSlips = 'generate slips';

    // Reports
    case ViewReports = 'view reports';

    // Employee self-service
    case MarkAttendance = 'mark attendance';
    case ApplyLeave = 'apply leave';
    case ViewOwnData = 'view own data';

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
