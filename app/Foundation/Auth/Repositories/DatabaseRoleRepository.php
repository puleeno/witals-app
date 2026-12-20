<?php

declare(strict_types=1);

namespace App\Foundation\Auth\Repositories;

use App\Foundation\Auth\Contracts\RoleRepositoryInterface;
use Cycle\Database\DatabaseProviderInterface;

class DatabaseRoleRepository implements RoleRepositoryInterface
{
    public function __construct(protected DatabaseProviderInterface $dbal)
    {
    }

    protected function db(): \Cycle\Database\DatabaseInterface
    {
        return $this->dbal->database();
    }

    public function rolesForUser(int|string $userId): array
    {
        try {
            $pivotRows = $this->db()->table('role_user')
                ->where('user_id', $userId)
                ->run()
                ->fetchAll();

            $roleIds = array_column($pivotRows, 'role_id');
            if ($roleIds !== []) {
                $roles = $this->db()->table('roles')
                    ->where('id', 'IN', $roleIds)
                    ->run()
                    ->fetchAll();
                $slugs = array_column($roles, 'slug');
                if ($slugs !== []) {
                    return array_values(array_unique($slugs));
                }
            }
        } catch (\Throwable) {
        }

        // Fallback to legacy users.role column.
        try {
            $user = $this->db()->table('users')
                ->select('role')
                ->where('id', $userId)
                ->run()
                ->fetch();
            if (is_array($user) && !empty($user['role'])) {
                return [(string) $user['role']];
            }
        } catch (\Throwable) {
        }

        return [];
    }

    public function userHasRole(int|string $userId, string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];
        $roles = array_map('strtolower', $roles);
        $userRoles = array_map('strtolower', $this->rolesForUser($userId));

        return !empty(array_intersect($userRoles, $roles));
    }

    public function permissionsForUser(int|string $userId): array
    {
        try {
            $pivotRows = $this->db()->table('role_user')
                ->where('user_id', $userId)
                ->run()
                ->fetchAll();
            $roleIds = array_column($pivotRows, 'role_id');
            if ($roleIds === []) {
                return [];
            }

            $permPivot = $this->db()->table('permission_role')
                ->where('role_id', 'IN', $roleIds)
                ->run()
                ->fetchAll();
            $permIds = array_column($permPivot, 'permission_id');
            if ($permIds === []) {
                return [];
            }

            $perms = $this->db()->table('permissions')
                ->where('id', 'IN', $permIds)
                ->run()
                ->fetchAll();
            $slugs = array_column($perms, 'slug');
            if ($slugs !== []) {
                return array_values(array_unique($slugs));
            }
        } catch (\Throwable) {
        }

        return [];
    }

    public function userCan(int|string $userId, string|array $permissions): bool
    {
        $permissions = is_array($permissions) ? $permissions : [$permissions];
        $permissions = array_map('strtolower', $permissions);
        $userPerms = array_map('strtolower', $this->permissionsForUser($userId));

        // Super admin bypass.
        if ($this->userHasRole($userId, ['super_admin', 'administrator'])) {
            return true;
        }

        return !empty(array_intersect($userPerms, $permissions));
    }
}