<?php

declare(strict_types=1);

namespace App\Foundation\Auth\Contracts;

interface Authenticatable
{
    public function getAuthIdentifier(): int|string;

    public function getAuthPassword(): string;

    public function getAuthName(): string;

    public function getAuthEmail(): string;

    /**
     * @return list<string>
     */
    public function getRoles(): array;

    /**
     * @return list<string>
     */
    public function getPermissions(): array;
}