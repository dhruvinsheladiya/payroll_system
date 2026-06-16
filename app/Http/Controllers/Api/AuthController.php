<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    /**
     * Issue a Sanctum personal access token for valid credentials.
     *
     * 422 — validation failure (handled by LoginRequest).
     * 401 — bad credentials.
     * 200 — token + user identity.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->string('email'))->first();

        // Single generic message for both unknown email and wrong password so
        // the endpoint does not leak which emails exist.
        if (! $user || ! Hash::check((string) $request->input('password'), $user->password)) {
            return $this->error('Invalid credentials.', 401);
        }

        $token = $user->createToken($request->deviceName())->plainTextToken;

        return $this->success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load('roles')),
        ], 'Authenticated.');
    }
}
