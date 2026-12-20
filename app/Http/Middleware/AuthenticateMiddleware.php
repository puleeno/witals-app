<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;
use App\Foundation\Auth\AuthManager;

/**
 * Ensure the current user is authenticated.
 */
class AuthenticateMiddleware
{
    public function __construct(protected AuthManager $auth)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        if (!$this->auth->check()) {
            return Response::html('', 302, [
                'Location' => '/login?redirect=' . urlencode($request->uri()),
            ]);
        }

        return $next($request);
    }
}