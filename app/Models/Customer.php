<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Customer extends Authenticatable
{
    use HasFactory;

    protected $table = 'TB_M_CUSTOMERS';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'portal_password',
        'source',
        'legacy_user_id',
    ];

    protected $hidden = [
        'portal_password',
    ];

    protected function casts(): array
    {
        return [
            'portal_password' => 'hashed',
        ];
    }

    public function getAuthPassword(): string
    {
        return (string) $this->portal_password;
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class, 'customer_id');
    }
}
