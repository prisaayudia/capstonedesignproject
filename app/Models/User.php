<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'avatar',
    ];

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

    public function isAdmin(): bool
    {
        $role = strtolower(trim((string) $this->role));
        return in_array($role, ['admin', 'admin keuangan'], true);
    }

    public function isOwner(): bool
    {
        return strtolower(trim((string) $this->role)) === 'owner';
    }

    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Admin Keuangan' : 'Owner';
    }
}
