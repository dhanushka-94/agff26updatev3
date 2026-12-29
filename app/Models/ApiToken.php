<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiToken extends Model
{
    protected $table = 'api_tokens';

    protected $fillable = [
        'name',
        'token_hash',
        'token_hint',
        'ability',
        'is_active',
        'expires_at',
        'last_used_at',
    ];

    protected $hidden = [
        'token_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return $this->is_active && !$this->isExpired() && $this->ability === 'read';
    }

    public function statusLabel(): string
    {
        if (!$this->is_active) {
            return 'disabled';
        }
        if ($this->isExpired()) {
            return 'expired';
        }
        return 'active';
    }
}
