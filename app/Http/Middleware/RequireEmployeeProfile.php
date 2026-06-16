<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards employee self-service routes. Users without an employment profile
 * (HR / Super Admin) are redirected to their dashboard with a friendly message
 * rather than hitting a raw 403.
 */
class RequireEmployeeProfile
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasEmployeeProfile() !== true) {
            return redirect()
                ->route('dashboard')
                ->with('error', 'That section is only available to employees.');
        }

        return $next($request);
    }
}
