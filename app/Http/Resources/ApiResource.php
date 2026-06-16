<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Base API Resource. Every resource in the project extends this so shared
 * serialization conventions (date formatting, enum unwrapping) live in one place.
 */
abstract class ApiResource extends JsonResource
{
    /**
     * Render a date/datetime attribute as an ISO-8601 string, or null.
     */
    protected function asDate(mixed $value): ?string
    {
        return $value?->toAtomString();
    }

    /**
     * Unwrap a backed enum to its scalar value, or null.
     */
    protected function enumValue(mixed $enum): mixed
    {
        return $enum?->value ?? $enum;
    }
}
