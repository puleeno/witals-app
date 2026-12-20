<?php

declare(strict_types=1);

namespace App\Foundation\Auth\Models;

use App\Foundation\Auth\Contracts\Authenticatable;

class GenericUser implements Authenticatable
{
    public function __construct(protected array $payload = [])
    {
    }

    public function getAuthIdentifier(): int|string
    {
        return $this->payload['user_id'] ?? ($this->payload['id'] ?? 0);
    }

    public function getAuthPassword(): string
    {
        return (string) ($this->payload['password'] ?? '');
    }

    public function getAuthName(): string
    {
        return (string) ($this->payload['name'] ?? ($this->payload['email'] ?? ''));
    }

    public function getAuthEmail(): string
    {
        return (string) ($this->payload['email'] ?? '');
    }

    public function getRoles(): array
    {
        $roles = $this->payload['roles'] ?? ($this->payload['role'] ?? []);
        if (is_string($roles)) {
            $roles = [$roles];
        }
        return is_array($roles) ? array_values($roles) : [];
    }

    public function getPermissions(): array
    {
        $perms = $this->payload['permissions'] ?? [];
        if (is_string($perms)) {
            $perms = [$perms];
        }
        return is_array($perms) ? array_values($perms) : [];
    }
}