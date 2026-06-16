<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The employment profile (null for HR managers / super admins).
     */
    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    // --- Role convenience helpers -----------------------------------------
    // Authorization decisions go through permissions (@can / authorize());
    // these helpers exist only for UX (dashboard routing, labels) and resolve
    // through spatie using the canonical UserRole enum — no inline strings.

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin->value);
    }

    public function isHrManager(): bool
    {
        return $this->hasRole(UserRole::HrManager->value);
    }

    public function isEmployee(): bool
    {
        return $this->hasRole(UserRole::Employee->value);
    }

    /**
     * Whether this user has an employment profile (employees only). HR managers
     * and Super Admins have none — used to gate self-service features, since
     * they may hold the underlying permissions without a profile.
     */
    public function hasEmployeeProfile(): bool
    {
        return $this->employee !== null;
    }

    /**
     * HR managers and super admins are "staff" with elevated privileges.
     */
    public function isStaff(): bool
    {
        return $this->hasAnyRole([UserRole::SuperAdmin->value, UserRole::HrManager->value]);
    }
}
