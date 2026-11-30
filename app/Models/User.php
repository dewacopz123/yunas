<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'TB_M_USERS';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'role_id',
        'name',
        'username',
        'email',
        'password',
        'employment_type',
        'base_salary',
        'fingerprint_uid',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'base_salary' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Peran SOTK pegawai internal.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Kolom remember_token tidak tersedia pada skema TB_M_USERS.
     */
    public function getRememberTokenName(): string
    {
        return '';
    }

    /**
     * Cek apakah user memiliki salah satu peran SOTK yang diizinkan.
     *
     * @param  string|list<string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $roleName = $this->role?->role_name;
        if ($roleName === null) {
            return false;
        }

        return in_array($roleName, (array) $roles, true);
    }
}
