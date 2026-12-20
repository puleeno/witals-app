<?php

declare(strict_types=1);

namespace App\Foundation\Auth\Guards;

use App\Foundation\Auth\Contracts\Authenticatable;
use App\Foundation\Auth\Contracts\RoleRepositoryInterface;
use Witals\Framework\Contracts\Auth\TokenStorageInterface;
use Witals\Framework\Contracts\Auth\TokenInterface;

class TokenGuard
{
    protected ?Authenticatable $user = null;
    protected bool $resolved = false;

    public function __construct(
        protected TokenStorageInterface $tokens,
        protected ?\Closure $userResolver = null,
        protected ?RoleRepositoryInterface $roles = null,
    ) {
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function user(): ?Authenticatable
    {
        if ($this->resolved) {
            return $this->user;
        }

        $this->resolved = true;

        // Token from framework transport is not available here; resolve via cookie.
        $tokenId = $_COOKIE['token'] ?? null;
        if (!is_string($tokenId) || $tokenId === '') {
            return null;
        }

        $token = $this->tokens->load($tokenId);
        if ($token === null) {
            return null;
        }

        $payload = $token->getPayload();
        $userId = $payload['user_id'] ?? null;

        if ($this->userResolver !== null) {
            $user = ($this->userResolver)($userId, $payload);
            if ($user instanceof Authenticatable) {
                $this->user = $user;
                return $this->user;
            }
        }

        // Build a lightweight authenticatable from payload.
        $this->user = new \App\Foundation\Auth\Models\GenericUser($payload);

        return $this->user;
    }

    public function id(): int|string|null
    {
        return $this->user()?->getAuthIdentifier();
    }

    public function login(Authenticatable $user, ?\DateTimeInterface $expiresAt = null): TokenInterface
    {
        $token = $this->tokens->create([
            'user_id' => $user->getAuthIdentifier(),
            'email' => $user->getAuthEmail(),
            'name' => $user->getAuthName(),
            'role' => $user->getRoles()[0] ?? 'user',
            'roles' => $user->getRoles(),
            'permissions' => $user->getPermissions(),
        ], $expiresAt);

        // Cookie is set by caller/transport; return token.
        return $token;
    }

    public function logout(): void
    {
        $this->user = null;
        $this->resolved = false;
    }

    public function getToken(): ?TokenInterface
    {
        $tokenId = $_COOKIE['token'] ?? null;
        if (!is_string($tokenId) || $tokenId === '') {
            return null;
        }
        return $this->tokens->load($tokenId);
    }
}