<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'role_id',
        'division',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'is_active' => 'boolean',
        'password' => 'hashed',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function serviceRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function assignedRequests(): HasMany
    {
        return $this->hasMany(ServiceRequest::class, 'assigned_to');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(RequestActivity::class);
    }

    public function hasRole(string $roleName): bool
    {
        // Load role relationship if not loaded
        if (!$this->relationLoaded('role')) {
            $this->load('role');
        }
        return $this->role->name === $roleName;
    }

    public function isAdmin(): bool
    {
        return $this->role_id === 1; // Direct check without loading relationship
    }

    public function isITPersonnel(): bool
    {
        return $this->role_id === 2; // Direct check without loading relationship
    }

    public function isUser(): bool
    {
        return $this->role_id === 3; // Direct check without loading relationship
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
