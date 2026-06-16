<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * Login identity. Roles/permissions are sourced from spatie and only included
 * when already loaded, to avoid N+1 on collections.
 *
 * @mixin \App\Models\User
 */
class UserResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'roles' => $this->whenLoaded(
                'roles',
                fn () => $this->getRoleNames()->values(),
            ),
        ];
    }
}
