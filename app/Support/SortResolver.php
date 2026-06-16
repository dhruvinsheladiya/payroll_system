<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Resolves a request's `sort`/`direction` against a whitelist. The raw sort
 * param is NEVER interpolated into SQL — an unknown key falls back to the
 * default, and the direction is constrained to asc/desc.
 */
class SortResolver
{
    /**
     * @param  array<string, string>  $whitelist  public sort key => real DB column
     * @return array{key: string, column: string, direction: string}
     */
    public static function resolve(
        Request $request,
        array $whitelist,
        string $defaultKey,
        string $defaultDirection = 'asc',
    ): array {
        $key = (string) $request->query('sort', $defaultKey);
        if (! array_key_exists($key, $whitelist)) {
            $key = $defaultKey;
        }

        $direction = strtolower((string) $request->query('direction', $defaultDirection));
        if (! in_array($direction, ['asc', 'desc'], true)) {
            $direction = $defaultDirection;
        }

        return [
            'key' => $key,
            'column' => $whitelist[$key],
            'direction' => $direction,
        ];
    }
}
