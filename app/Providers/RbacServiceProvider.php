<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\ServiceProvider;
use App\Foundation\Auth\AuthManager;
use App\Foundation\Auth\Gate;
use App\Foundation\Auth\Repositories\DatabaseRoleRepository;
use App\Foundation\Auth\Contracts\RoleRepositoryInterface;
use Witals\Framework\Contracts\Auth\TokenStorageInterface;
use Cycle\Database\DatabaseProviderInterface;

class RbacServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(RoleRepositoryInterface::class, function ($app) {
            return new DatabaseRoleRepository(
                $app->make(\Cycle\Database\DatabaseProviderInterface::class)
            );
        });

        $this->app->singleton(AuthManager::class, function ($app) {
            return new AuthManager(
                $app->make(TokenStorageInterface::class),
                $app->make(RoleRepositoryInterface::class),
            );
        });

        $this->app->singleton(Gate::class, function ($app) {
            return new Gate($app->make(RoleRepositoryInterface::class));
        });
    }

    public function boot(): void
    {
        try {
            $dbal = $this->app->make(DatabaseProviderInterface::class);
            $db = $dbal->database();

            // Seed default roles.
            $defaultRoles = [
                ['name' => 'Super Admin', 'slug' => 'super_admin', 'description' => 'Full access'],
                ['name' => 'Admin', 'slug' => 'admin', 'description' => 'Administrative access'],
                ['name' => 'Editor', 'slug' => 'editor', 'description' => 'Content editing'],
                ['name' => 'User', 'slug' => 'user', 'description' => 'Standard user'],
            ];
            foreach ($defaultRoles as $role) {
                $exists = $db->table('roles')->where('slug', $role['slug'])->run()->fetch();
                if (!$exists) {
                    $db->table('roles')->insertOne($role);
                }
            }

            // Seed default permissions.
            $defaultPerms = [
                ['name' => 'Access Dashboard', 'slug' => 'access-dashboard', 'description' => 'Access admin dashboard'],
                ['name' => 'Manage Users', 'slug' => 'manage-users', 'description' => 'Manage users'],
                ['name' => 'Manage Content', 'slug' => 'manage-content', 'description' => 'Manage content'],
            ];
            foreach ($defaultPerms as $perm) {
                $exists = $db->table('permissions')->where('slug', $perm['slug'])->run()->fetch();
                if (!$exists) {
                    $db->table('permissions')->insertOne($perm);
                }
            }

            // Link permissions to admin roles.
            $adminRoleIds = $db->table('roles')
                ->select('id')
                ->where('slug', 'IN', ['admin', 'super_admin', 'editor'])
                ->run()
                ->fetchAll();
            $permIds = $db->table('permissions')->select('id')->run()->fetchAll();
            foreach ($adminRoleIds as $roleRow) {
                foreach ($permIds as $permRow) {
                    $exists = $db->table('permission_role')
                        ->where('role_id', $roleRow['id'])
                        ->where('permission_id', $permRow['id'])
                        ->run()
                        ->fetch();
                    if (!$exists) {
                        $db->table('permission_role')->insertOne([
                            'role_id' => $roleRow['id'],
                            'permission_id' => $permRow['id'],
                        ]);
                    }
                }
            }

            // Assign roles to users based on legacy role column / is_super.
            $users = $db->table('users')->select('id', 'is_super')->run()->fetchAll();
            foreach ($users as $u) {
                $roleSlug = 'user';
                if (!empty($u['is_super'])) {
                    $roleSlug = 'super_admin';
                }
                $roleRow = $db->table('roles')->where('slug', $roleSlug)->run()->fetch();
                if (!$roleRow) {
                    $roleRow = $db->table('roles')->where('slug', 'user')->run()->fetch();
                }
                if ($roleRow) {
                    $exists = $db->table('role_user')
                        ->where('user_id', $u['id'])
                        ->where('role_id', $roleRow['id'])
                        ->run()
                        ->fetch();
                    if (!$exists) {
                        $db->table('role_user')->insertOne([
                            'user_id' => $u['id'],
                            'role_id' => $roleRow['id'],
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            $this->app->make(\Psr\Log\LoggerInterface::class)->error('Rbac boot error: {message}', [
                'message' => $e->getMessage(),
            ]);
        }
    }
}