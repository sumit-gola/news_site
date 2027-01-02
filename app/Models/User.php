<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'password', 'status'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    protected $attributes = ['status' => 'active'];

    protected static function booted(): void
    {
        static::updating(function (User $user) {
            if ($user->isDirty('status') && ! $user->isActive()) {
                $user->setRememberToken(null);
                if (config('session.driver') === 'database') {
                    \Illuminate\Support\Facades\DB::connection(config('session.connection'))
                        ->table(config('session.table'))->where('user_id', $user->id)->delete();
                }
            }
        });

        static::deleting(function (User $user) {
            $user->transferContent();
            $user->roles()->detach();
            $user->permissions()->detach();
        });
    }

    public function delete()
    {
        return $this->getConnection()->transaction(fn () => parent::delete());
    }

    private function transferContent(): void
    {
        $owner = static::query()->whereKeyNot($this->getKey())
            ->where('status', 'active')
            ->whereHas('roles', fn ($roles) => $roles->whereIn('name', ['super_admin', 'superadmin']))
            ->orderBy('id')->lockForUpdate()->first();

        // Include trashed content without changing publication or deletion timestamps.
        foreach (['articles' => 'user_id', 'pages' => 'user_id', 'media' => 'user_id', 'advertisements' => 'created_by'] as $table => $column) {
            $records = $this->getConnection()->table($table)->where($column, $this->getKey());
            if ($owner) {
                $records->update([$column => $owner->getKey()]);
            } elseif ($records->exists()) {
                throw ValidationException::withMessages([
                    'user' => 'Assign another active superadmin to receive this content before deleting the account.',
                ]);
            }
        }
    }

    public function canManageAccount(User $target): bool
    {
        return ! $this->is($target)
            && (! $target->isAdmin() || $this->isAdmin())
            && ! array_diff($target->permissionNames(), $this->permissionNames());
    }

    public function canDelegate(Role $role): bool
    {
        return ! in_array($role->name, Role::RETIRED_NAMES, true)
            && (! in_array($role->name, Role::ADMIN_NAMES, true) || $this->isAdmin())
            && ! array_diff($role->permissions->pluck('name')->all(), $this->permissionNames());
    }

    public function permissionNames(): array
    {
        $this->loadMissing(['permissions', 'roles.permissions']);

        return $this->roles->whereNotIn('name', Role::RETIRED_NAMES)
            ->flatMap(fn (Role $role) => $role->permissions->pluck('name'))
            ->merge($this->permissions->pluck('name'))->unique()->values()->all();
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at'      => 'datetime',
            'password'               => 'hashed',
            'two_factor_confirmed_at'=> 'datetime',
        ];
    }

    // ─── RBAC Relationships ────────────────────────────────────────────────────

    /**
     * Roles assigned to this user.
     */
    public function roles(): BelongsToMany
    {
        return $this->morphToMany(Role::class, 'model', 'model_has_roles');
    }

    /**
     * Direct permissions assigned to this user.
     */
    public function permissions(): BelongsToMany
    {
        return $this->morphToMany(Permission::class, 'model', 'model_has_permissions');
    }

    /**
     * Articles authored by this user.
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'user_id');
    }

    // ─── RBAC Helpers ─────────────────────────────────────────────────────────

    /**
     * Assign one or more roles by name.
     */
    public function assignRole(string|array $roles): void
    {
        $roleIds = Role::whereIn('name', (array) $roles)
            ->whereNotIn('name', Role::RETIRED_NAMES)
            ->pluck('id');
        $this->roles()->syncWithoutDetaching($roleIds);
        $this->unsetRelation('roles');
    }

    /**
     * Remove a role by name.
     */
    public function removeRole(string $role): void
    {
        $roleModel = Role::where('name', $role)->first();
        if ($roleModel) {
            $this->roles()->detach($roleModel->id);
            $this->unsetRelation('roles');
        }
    }

    /**
     * Sync roles (replaces all existing roles).
     */
    public function syncRoles(array $roleNames): void
    {
        $roleIds = Role::whereIn('name', $roleNames)
            ->whereNotIn('name', Role::RETIRED_NAMES)
            ->pluck('id');
        $this->roles()->sync($roleIds);
        $this->unsetRelation('roles');
    }

    /**
     * Check if the user has a specific role.
     */
    public function hasRole(string|array $roles): bool
    {
        $this->loadMissing('roles');
        return $this->roles->whereNotIn('name', Role::RETIRED_NAMES)
            ->whereIn('name', (array) $roles)->isNotEmpty();
    }

    /**
     * Check if user has any of the given permissions (direct or via roles).
     */
    public function hasPermission(string $permission): bool
    {
        return $this->isActive() && in_array($permission, $this->permissionNames(), true);
    }

    /**
     * Get the user's primary role (first assigned).
     */
    public function getPrimaryRoleAttribute(): ?Role
    {
        $this->loadMissing('roles');
        return $this->roles->first();
    }

    /**
     * Check if user is an admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN_NAMES);
    }

    public function canViewAllArticles(): bool
    {
        return $this->isAdmin() && $this->hasPermission('articles.view');
    }

    /**
     * Scope a query to users with the given role.
     */
    public function scopeRole(Builder $query, string $roleName)
    {
        return $query->whereHas('roles', fn ($q) => $q->where('name', $roleName));
    }

    /**
     * Check if user account is active.
     */
    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
