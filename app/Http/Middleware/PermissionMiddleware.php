<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use App\Foundation\Auth\Contracts\RoleRepositoryInterface;

/**
 * Restrict access to users having the required permission(s).
 */
class PermissionMiddleware
{
    /** @var list<string> */
    protected array $permissions = [];

    public function __construct(protected RoleRepositoryInterface $rolesRepo)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $token = app(\Witals\Framework\Contracts\Auth\AuthContextInterface::class)->getToken();
        $payload = $token ? $token->getPayload() : [];
        $userId = $payload['user_id'] ?? null;

        $required = $this->permissions !== [] ? $this->permissions : ['access-dashboard'];

        if ($userId === null || !$this->rolesRepo->userCan($userId, $required)) {
            return Response::html('', 403);
        }

        return $next($request);
    }
}