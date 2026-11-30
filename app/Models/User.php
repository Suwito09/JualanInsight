<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'owner'];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active', 'store_id', 'terms_accepted_at'];

    protected $attributes = ['role' => 'owner', 'is_active' => true];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === 'admin' && $this->is_active; }
    public function isOwner(): bool { return $this->role === 'owner' && $this->is_active; }

    /** Toko milik pengguna ini. Admin platform tidak punya toko (null). */
    public function store(): BelongsTo { return $this->belongsTo(Store::class); }

    public function sales(): HasMany { return $this->hasMany(Sale::class); }
}
