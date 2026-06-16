<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Api\Concerns\RendersJsonValidationErrors;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Base Form Request for API endpoints. Centralises error handling so failed
 * validation (422) and failed authorization (403) return the project's
 * consistent JSON envelope instead of the default web redirect/HTML.
 */
abstract class ApiFormRequest extends FormRequest
{
    use RendersJsonValidationErrors;
}
