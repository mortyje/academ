<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleCheck
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $role = $request->attributes->get('role');

        if (!is_string($role) || $role === '') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if (!in_array($role, $allowedRoles, true)) {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
