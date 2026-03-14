<?php

namespace App\Http\Middleware;

use Closure;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\HttpFoundation\Response;

class CheckJwtToken
{
    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->cookie('jwt_token');
        if (!$token) {
            return response()->json(['message' => 'Token not provided.'], 401);
        }

        // 2. Проверяем blacklist
        if (Redis::exists('blacklist:' . $token)) {
            return response()->json(['message' => 'Token is blacklisted.'], 401);
        }

        // 3. Валидируем JWT
        try {
            $payload = JWT::decode($token, new Key(config('jwt.secret'), 'HS256'));
        } catch (Exception) {
            return response()->json(['message' => 'Invalid token.'], 401);
        }

        // 4. Проверяем наличие токена в Redis по email:userAgent
        $email = $payload->email ?? null;
        $userAgent = $payload->useragent ?? null;
        if (!$email || !$userAgent) {
            return response()->json(['message' => 'Invalid token payload.'], 401);
        }

        $redisKey = $email . ':' . $userAgent;
        $tokenInRedis = Redis::get($redisKey);
        if (!$tokenInRedis || $tokenInRedis !== $token) {
            return response()->json(['message' => 'Token not found in Redis or mismatch.'], 401);
        }

        // РОТАЦИЯ: Если токену больше 7 дней, создаём новый
        $tokenAge = time() - $payload->iat;
        $rotationInterval = 7 * 24 * 60 * 60;

        if ($tokenAge > $rotationInterval) {
            $newPayload = [
                'id' => $payload->id,
                'name' => $payload->name,
                'email' => $payload->email,
                'role' => $payload->role,
                'useragent' => $payload->useragent,
                'email_verified' => (bool) $payload->email_verified,
                'iat' => time(),
                'exp' => time() + config('jwt.TTL'),
            ];

            $newToken = JWT::encode($newPayload, config('jwt.secret'), 'HS256');
            Redis::setex($email . ':' . $userAgent, config('jwt.TTL'), $newToken);

            Redis::setex('blacklist:' . $token, config('jwt.TTL'), true);

            $request->attributes->set('new_token', $newToken);
        }

        // 5. Прокидываем payload в запрос
        $request->attributes->set('jwt_payload', (array) $payload);

        return $next($request);
    }
}
