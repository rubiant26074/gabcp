<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'role_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>|null
     */
    private ?array $cachedPermissionSlugs = null;

    private ?Role $cachedRoleModel = null;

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

    public function setRoleAttribute(UserRole|string|null $value): void
    {
        $slug = $value instanceof UserRole ? $value->value : $value;
        $this->attributes['role'] = $slug;

        if ($slug !== null && $slug !== '') {
            $roleId = Role::query()->where('slug', $slug)->value('id');
            if ($roleId !== null) {
                $this->attributes['role_id'] = $roleId;
            }
        } else {
            $this->attributes['role_id'] = null;
        }

        $this->clearPermissionCache();
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function rbacRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function createdTasks(): HasMany
    {
        return $this->hasMany(Task::class, 'created_by');
    }

    /**
     * @return HasOne<Manpower, $this>
     */
    public function manpower(): HasOne
    {
        return $this->hasOne(Manpower::class, 'user_id');
    }

    public function hasPermission(string $permissionSlug): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        if ($this->cachedPermissionSlugs === null) {
            $role = $this->resolveRbacRole();

            if ($role === null) {
                $this->cachedPermissionSlugs = [];
            } elseif ($role->relationLoaded('permissions')) {
                $this->cachedPermissionSlugs = $role->permissions
                    ->pluck('slug')
                    ->map(static fn (mixed $slug): string => (string) $slug)
                    ->all();
            } else {
                $this->cachedPermissionSlugs = $role->permissions()
                    ->pluck('slug')
                    ->map(static fn (mixed $slug): string => (string) $slug)
                    ->all();
            }
        }

        return in_array($permissionSlug, $this->cachedPermissionSlugs, true);
    }

    public function clearPermissionCache(): void
    {
        $this->cachedPermissionSlugs = null;
        $this->cachedRoleModel = null;
    }

    public function roleLabel(): string
    {
        $role = $this->resolveRbacRole();
        if ($role !== null) {
            return $role->name;
        }

        return UserRole::tryFrom((string) $this->role)?->label() ?? ucfirst((string) $this->role);
    }

    public function roleBadgeColor(): string
    {
        $role = $this->resolveRbacRole();
        if ($role !== null) {
            return $role->badge_color;
        }

        return UserRole::tryFrom((string) $this->role)?->badgeColor() ?? 'slate';
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin->value;
    }

    public function isSupervisor(): bool
    {
        return $this->role === UserRole::Supervisor->value;
    }

    public function isManpower(): bool
    {
        return $this->role === UserRole::Manpower->value;
    }

    public function canManageOperations(): bool
    {
        return $this->hasPermission('dashboard.view')
            || $this->hasPermission('tasks.create')
            || $this->hasPermission('schedules.manage');
    }

    private function resolveRbacRole(): ?Role
    {
        if ($this->cachedRoleModel !== null) {
            return $this->cachedRoleModel;
        }

        if ($this->relationLoaded('rbacRole')) {
            $loaded = $this->getRelation('rbacRole');
            if ($loaded instanceof Role) {
                $this->cachedRoleModel = $loaded;

                return $this->cachedRoleModel;
            }
        }

        if ($this->role_id !== null) {
            $role = Role::query()->with('permissions')->find($this->role_id);
            if ($role !== null) {
                $this->cachedRoleModel = $role;

                return $this->cachedRoleModel;
            }
        }

        if (is_string($this->role) && $this->role !== '') {
            $this->cachedRoleModel = Role::query()
                ->with('permissions')
                ->where('slug', $this->role)
                ->first();
        }

        return $this->cachedRoleModel;
    }
}
