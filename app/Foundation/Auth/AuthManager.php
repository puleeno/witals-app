<?php

declare(strict_types=1);

namespace App\Foundation\Auth;

use App\Foundation\Auth\Guards\TokenGuard;
use App\Foundation\Auth\Contracts\RoleRepositoryInterface;
use Witals\Framework\Contracts\Auth\TokenStorageInterface;

/**
 * Manager for auth guards (Factory pattern).
 */
class AuthManager
{
    protected array $guards = [];

    public function __construct(
        protected TokenStorageInterface $tokens,
        protected RoleRepositoryInterface $roles,
    ) {
    }

    public function guard(string $name = 'token'): TokenGuard
    {
        if (!isset($this->guards[$name])) {
            $this->guards[$name] = new TokenGuard($this->tokens, null, $this->roles);
        }

        return $this->guards[$name];
    }

    public function check(): bool
    {
        return $this->guard()->check();
    }

    public function user()
    {
        return $this->guard()->user();
    }

    public function id()
    {
        return $this->guard()->id();
    }

    public function guest(): bool
    {
        return $this->guard()->guest();
    }
}