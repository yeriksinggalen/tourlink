<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'role_id',
        'stakeholder_id',
        'username',
        'name',
        'email',
        'password',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function stakeholder(): BelongsTo
    {
        return $this->belongsTo(Stakeholder::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function internalNotifications(): HasMany
    {
        return $this->hasMany(InternalNotification::class);
    }

    public function hasRole(string|array $codes): bool
    {
        $roleCode = $this->role?->code;
        if (! $roleCode) {
            return false;
        }

        return in_array($roleCode, (array) $codes, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isPemda(): bool
    {
        return $this->hasRole(Role::PEMDA);
    }

    public function isDmo(): bool
    {
        return $this->hasRole(Role::DMO);
    }

    public function isOperationalPartner(): bool
    {
        return $this->hasRole(Role::OPERATIONAL_ROLES);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
