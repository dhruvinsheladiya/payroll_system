<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Resolves the acting user for audit entries. In web requests this is the
 * authenticated user; in console/queue/seeder contexts auth()->id() is null,
 * so callers may set an explicit actor. Falls back to null (never crashes).
 */
class AuditActor
{
    private static ?int $id = null;

    public static function set(?int $id): void
    {
        self::$id = $id;
    }

    public static function clear(): void
    {
        self::$id = null;
    }

    /** Explicitly-set actor, else the authenticated user, else null. */
    public static function resolve(): ?int
    {
        return self::$id ?? Auth::id();
    }
}
