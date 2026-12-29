<?php

namespace App\Models;

use App\Support\Access;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    public $timestamps = false;

    protected $fillable = [
        'username',
        'password',
        'email',
        'full_name',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function getRememberTokenName()
    {
        return '';
    }

    public function normalizedRole(): string
    {
        return Access::normalize($this->role);
    }

    public function canPermission(string $permission): bool
    {
        return Access::can($permission, $this->role);
    }

    public function isActive(): bool
    {
        return ($this->status ?? 'active') !== 'inactive';
    }

    public function roleLabel(): string
    {
        return Access::roleLabel($this->role);
    }
}
