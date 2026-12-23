<?php

declare(strict_types=1);

namespace App\Domain\Auth\Services;

use App\Domain\Auth\Entities\User;
use App\Infrastructure\Persistence\Eloquent\Auth\User as EloquentUser;

final class AuthorizationService
{
    private const string GUARD = 'web';

    public function hasRole(?User $user, string $role): bool
    {
        $model = $this->eloquentUser($user);

        return $model !== null && $model->hasRole($role, self::GUARD);
    }

    public function hasPermission(?User $user, string $permission): bool
    {
        $model = $this->eloquentUser($user);

        if ($model === null) {
            return false;
        }

        // Admin é super-utilizador: nunca fica bloqueado por permissões não mapeadas.
        if ($model->hasRole('admin', self::GUARD)) {
            return true;
        }

        return $model->checkPermissionTo($permission, self::GUARD);
    }

    public function permissionForRoute(?string $routeName): ?string
    {
        if ($routeName === null || $routeName === '') {
            return null;
        }

        $map = config('authorization.permissions', []);

        return is_array($map) ? ($map[$routeName] ?? null) : null;
    }

    public function allowsRoute(?User $user, ?string $routeName): bool
    {
        $permission = $this->permissionForRoute($routeName);

        if ($permission === null) {
            return true;
        }

        return $this->hasPermission($user, $permission);
    }

    /**
     * @return array<int, string>
     */
    public function permissionsFor(?User $user): array
    {
        $model = $this->eloquentUser($user);

        if ($model === null) {
            return [];
        }

        return $model->getAllPermissions()->pluck('name')->map(fn ($name) => (string) $name)->all();
    }

    private function eloquentUser(?User $user): ?EloquentUser
    {
        if ($user === null || $user->id === null || $user->id === '') {
            return null;
        }

        return EloquentUser::query()->with(['roles', 'permissions'])->find($user->id);
    }
}
