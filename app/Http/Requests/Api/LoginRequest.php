<?php

namespace App\Http\Requests\Api;

class LoginRequest extends ApiFormRequest
{
    /** Login is public. */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
            // Optional human-readable label for the issued token.
            'device_name' => ['sometimes', 'string', 'max:255'],
        ];
    }

    /**
     * Name to attach to the issued Sanctum token.
     */
    public function deviceName(): string
    {
        $name = trim((string) $this->input('device_name'));

        return $name !== '' ? $name : 'api';
    }
}
