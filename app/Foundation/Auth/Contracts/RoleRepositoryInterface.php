<?php

declare(strict_types=1);

namespace App\Foundation\Auth\Contracts;

interface RoleRepositoryInterface
{
    /** @return list<string> */
    public function rolesForUser(int|string $userId): array;

    public function userHasRole(int|string $userId, string|array $roles): bool;

    /** @return list<string> */
    public function permissionsForUser(int|string $userId): array;

    public function userCan(int|string $userId, string|array $permissions): bool;
}