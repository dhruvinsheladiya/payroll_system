<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\StoreLeaveApiRequest;
use App\Http\Resources\LeaveResource;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;

class LeaveController extends ApiController
{
    public function __construct(private readonly LeaveService $service)
    {
    }

    /**
     * Apply for leave. Authorization, field rules, and the overlap guard are
     * all inherited from the web StoreLeaveRequest (via StoreLeaveApiRequest);
     * the submission itself is delegated to the shared LeaveService.
     */
    public function store(StoreLeaveApiRequest $request): JsonResponse
    {
        $leave = $this->service->apply($request->user()->employee, $request->validated());

        return $this->resource(new LeaveResource($leave), 'Leave request submitted.', 201);
    }
}
