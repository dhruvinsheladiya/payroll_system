<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Shared JSON envelope for every API endpoint.
 *
 * Success: { "success": true,  "message": ..., "data": ... }
 * Error:   { "success": false, "message": ..., "errors": {...}? }
 *
 * Paginated resource collections additionally carry top-level `links` and
 * `meta`, contributed by Laravel's paginator via ResourceCollection.
 */
trait ApiResponses
{
    /**
     * A plain (non-resource) success payload.
     */
    protected function success(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * A consistent error payload. `$errors` is the optional field-level bag
     * (used for 422 validation responses).
     *
     * @param  array<string, mixed>|null  $errors
     */
    protected function error(string $message, int $status = 400, ?array $errors = null): JsonResponse
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    /**
     * Wrap a JsonResource (single or paginated collection) in the success
     * envelope. For paginated collections the framework appends `links`/`meta`.
     */
    protected function resource(JsonResource|ResourceCollection $resource, string $message = 'OK', int $status = 200): JsonResponse
    {
        return $resource
            ->additional([
                'success' => true,
                'message' => $message,
            ])
            ->response()
            ->setStatusCode($status);
    }
}
