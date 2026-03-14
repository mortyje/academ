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
        $role = (string) ($request->attributes->get('role') ?? $request->attributes->get('user_role'));
        if ($role === '') {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        if (!in_array($role, $allowedRoles, true)) {
            return response()->json([
                'error' => 'Access denied. Required roles: ' . implode(', ', $allowedRoles),
                'code' => 'FORBIDDEN'
            ], 403);
        }

        return $next($request);
    }
}
