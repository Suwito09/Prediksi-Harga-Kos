<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'pemilik', 'pencari'];

    protected $fillable = ['name', 'email', 'password', 'role', 'is_active'];

    protected $attributes = ['role' => 'pencari', 'is_active' => true];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool { return $this->role === 'admin' && $this->is_active; }
    public function isPemilik(): bool { return in_array($this->role, ['pemilik', 'admin'], true) && $this->is_active; }
    public function isPencari(): bool { return $this->role === 'pencari' && $this->is_active; }

    public function kos(): HasMany { return $this->hasMany(Kos::class); }
    public function favorites(): HasMany { return $this->hasMany(Favorite::class); }
    public function predictions(): HasMany { return $this->hasMany(Prediction::class); }
}
