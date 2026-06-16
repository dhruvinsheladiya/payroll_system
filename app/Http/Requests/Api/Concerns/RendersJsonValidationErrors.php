<?php

namespace App\Http\Requests\Api\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Makes a Form Request fail with the project's JSON envelope instead of the
 * default web redirect/HTML. Shared by the base API request and by API requests
 * that subclass an existing web request to reuse its rules/guards.
 */
trait RendersJsonValidationErrors
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => $validator->errors(),
        ], 422));
    }

    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'This action is unauthorized.',
        ], 403));
    }
}
