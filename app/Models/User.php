<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'access_scope',
        'distributor_id',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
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
            'is_active' => 'boolean',
        ];
    }

    public function distributor(): BelongsTo
    {
        return $this->belongsTo(Distributor::class);
    }

    public function isKasir(): bool
    {
        return $this->role === 'kasir';
    }

    public function isDistributor(): bool
    {
        return $this->role === 'distributor';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function hasPosAccess(): bool
    {
        return $this->isKasir() && in_array($this->access_scope ?? 'both', ['pos', 'both'], true);
    }

    public function hasAdminAccess(): bool
    {
        return $this->isKasir() && in_array($this->access_scope ?? 'both', ['admin', 'both'], true);
    }

    public function hasBothKasirAccess(): bool
    {
        return $this->hasPosAccess() && $this->hasAdminAccess();
    }
}
