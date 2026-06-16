<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Api\Concerns\ApiResponses;

/**
 * Base controller for the REST API. Carries the shared JSON-envelope helpers
 * (success/error/resource) so individual controllers stay thin.
 */
abstract class ApiController extends Controller
{
    use ApiResponses;
}
