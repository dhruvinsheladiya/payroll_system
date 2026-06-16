<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Api\Concerns\RendersJsonValidationErrors;
use App\Http\Requests\StoreLeaveRequest;

/**
 * API leave application. Inherits the web request's rules(), authorize(), and
 * the overlap-guard in withValidator() verbatim — only the failure rendering is
 * swapped to JSON. Keeps the overlap business rule in a single place.
 */
class StoreLeaveApiRequest extends StoreLeaveRequest
{
    use RendersJsonValidationErrors;
}
