<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Throwable;
use Symfony\Component\HttpFoundation\Response;

class JwtVerify
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->extractToken($request);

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
            $request->attributes->set('user_role', (string) $role);
            $request->attributes->set('jwt_payload', (array) $payload);
            $request->attributes->set('jwt_token', $token);
        } catch (Throwable) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }

    private function extractToken(Request $request): ?string
    {
        $cookieToken = $request->cookie('jwt_token');
        if (is_string($cookieToken) && $cookieToken !== '') {
            return $cookieToken;
        }

        $bearerToken = $request->bearerToken();
        if (is_string($bearerToken) && $bearerToken !== '') {
            return $bearerToken;
        }

        return null;
    }
}
