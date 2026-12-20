<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use App\Foundation\Auth\Contracts\RoleRepositoryInterface;

/**
 * Restrict access to users having at least one of the given roles.
 *
 * Configure by subclassing or by setting the $roles property.
 */
class RoleMiddleware
{
    /** @var list<string> */
    protected array $roles = [];

    public function __construct(protected RoleRepositoryInterface $rolesRepo)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $user = app(\Witals\Framework\Contracts\Auth\AuthContextInterface::class)->getToken();
        $payload = $user ? $user->getPayload() : [];
        $userId = $payload['user_id'] ?? null;

        $allowed = $this->roles !== [] ? $this->roles : ['admin', 'super_admin', 'administrator', 'editor'];

        if ($userId === null || !$this->rolesRepo->userHasRole($userId, $allowed)) {
            return Response::html('', 403);
        }

        return $next($request);
    }
}