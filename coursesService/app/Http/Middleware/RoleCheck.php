<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleCheck
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $userRole = $request->attributes->get('user_role');

        if (!$userRole) {
            return response()->json([
                'error' => 'User role not found in token',
                'code' => 'UNAUTHORIZED'
            ], 401);
        }

        if (!in_array($userRole, $allowedRoles)) {
            return response()->json([
                'error' => 'Access denied. Required roles: ' . implode(', ', $allowedRoles),
                'code' => 'FORBIDDEN'
            ], 403);
        }

        return $next($request);
    }
}
