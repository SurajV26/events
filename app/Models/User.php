<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\Role;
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

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'username',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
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
            'role' => Role::class,
            'permissions' => 'array',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id')
            ->where('company_id', $this->company_id)
            ->where('role', Role::Staff->value);
    }

    public function canAccessCompany(Company $company): bool
    {
        if ($this->company_id !== $company->getKey()) {
            return false;
        }

        return match ($this->role) {
            Role::SubAdmin => true,
            Role::Staff => $this->hasCompanyManager(),
            default => false,
        };
    }

    public function effectivePermissions(): array
    {
        return match ($this->role) {
            Role::SuperAdmin => Permission::values(),
            Role::SubAdmin => array_values(array_intersect(Permission::values(), $this->permissions ?? [])),
            Role::Staff => $this->hasCompanyManager()
                ? array_values(array_intersect($this->manager->effectivePermissions(), $this->permissions ?? []))
                : [],
            default => [],
        };
    }

    public function hasPermission(Permission $permission): bool
    {
        return in_array($permission->value, $this->effectivePermissions(), true);
    }

    private function hasCompanyManager(): bool
    {
        return $this->company_id !== null
            && $this->manager?->role === Role::SubAdmin
            && $this->manager->company_id === $this->company_id;
    }
}
