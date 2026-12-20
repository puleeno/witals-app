<?php

declare(strict_types=1);

namespace App\Foundation\Auth;

use App\Foundation\Auth\Contracts\Authenticatable;
use App\Foundation\Auth\Contracts\RoleRepositoryInterface;
use Closure;

/**
 * Laravel-like Gate for authorization checks.
 */
class Gate
{
    protected ?Authenticatable $user = null;

    /** @var array<string, callable> */
    protected array $abilities = [];

    /** @var array<string, string> ability => policy class */
    protected array $policies = [];

    /** @var list<callable> */
    protected array $beforeCallbacks = [];

    /** @var list<callable> */
    protected array $afterCallbacks = [];

    public function __construct(
        protected RoleRepositoryInterface $roles,
    ) {
    }

    public function forUser(?Authenticatable $user): self
    {
        $clone = clone $this;
        $clone->user = $user;
        return $clone;
    }

    public function setUser(?Authenticatable $user): void
    {
        $this->user = $user;
    }

    public function define(string $ability, callable $callback): void
    {
        $this->abilities[$ability] = $callback;
    }

    public function policy(string $class, string $policyClass): void
    {
        $this->policies[$class] = $policyClass;
    }

    public function before(callable $callback): void
    {
        $this->beforeCallbacks[] = $callback;
    }

    public function after(callable $callback): void
    {
        $this->afterCallbacks[] = $callback;
    }

    public function allows(string $ability, mixed ...$arguments): bool
    {
        return $this->check($ability, $arguments);
    }

    public function denies(string $ability, mixed ...$arguments): bool
    {
        return !$this->allows($ability, ...$arguments);
    }

    public function authorize(string $ability, mixed ...$arguments): void
    {
        if (!$this->allows($ability, ...$arguments)) {
            throw new \RuntimeException("Authorization failed: {$ability}");
        }
    }

    public function has(string $ability): bool
    {
        return isset($this->abilities[$ability]) || $this->resolvePolicyAbility($ability) !== null;
    }

    protected function check(string $ability, array $arguments): bool
    {
        foreach ($this->beforeCallbacks as $callback) {
            $result = $callback($this->user, $ability, $arguments);
            if ($result !== null) {
                return (bool) $result;
            }
        }

        $result = null;

        if (isset($this->abilities[$ability])) {
            $result = ($this->abilities[$ability])($this->user, ...$arguments);
        } else {
            $policyAbility = $this->resolvePolicyAbility($ability);
            if ($policyAbility !== null) {
                [$policy, $method] = $policyAbility;
                $result = $policy->{$method}($this->user, ...$arguments);
            } else {
                // Default: role/permission based.
                $result = $this->defaultCheck($ability);
            }
        }

        foreach ($this->afterCallbacks as $callback) {
            $callback($this->user, $ability, $result, $arguments);
        }

        return (bool) $result;
    }

    protected function defaultCheck(string $ability): bool
    {
        if ($this->user === null) {
            return false;
        }

        $id = $this->user->getAuthIdentifier();
        if ($this->roles->userCan($id, $ability)) {
            return true;
        }

        // Allow role checks via ability name like "role:admin".
        if (str_starts_with($ability, 'role:')) {
            $role = substr($ability, 5);
            return $this->roles->userHasRole($id, $role);
        }

        return false;
    }

    /**
     * @return array{0: object, 1: string}|null
     */
    protected function resolvePolicyAbility(string $ability): ?array
    {
        if (empty($arguments = [])) {
        }
        foreach ($this->policies as $class => $policyClass) {
            if (isset($this->abilities[$ability])) {
                continue;
            }
        }
        return null;
    }
}