<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtVerify
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('jwt_token');

        if (!$token) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $payload = JWT::decode($token, new Key(config('jwt.secret'), 'HS256'));

            $userId = $payload->user_id ?? $payload->id ?? null;
            $role = $payload->role ?? null;
            if (!$userId || !$role) {
                return response()->json(['error' => 'Unauthorized'], 401);
            }

            $request->attributes->set('user_id', (string) $userId);
            $request->attributes->set('role', (string) $role);
            $request->attributes->set('jwt_payload', (array) $payload);
        } catch (Exception) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
