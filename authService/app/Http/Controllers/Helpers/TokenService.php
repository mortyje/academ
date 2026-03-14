<?php

namespace App\Http\Controllers\Helpers;

use App\Models\User;
use Exception;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Redis;

final class TokenService
{
    public function issueToken(User $user, string $userAgent): string
    {
        $payload = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'useragent' => $userAgent,
            'email_verified' => (bool) $user->hasVerifiedEmail(),
            'iat' => time(),
            'exp' => time() + config('jwt.TTL'),
        ];

        $jwt = JWT::encode($payload, config('jwt.secret'), 'HS256');

        Redis::setex($user->email . ':' . $userAgent, config('jwt.TTL'), $jwt);

        return $jwt;
    }

    public function refreshToken(array $userData): string
    {
        $payload = [
            'id' => $userData['id'],
            'name' => $userData['name'],
            'email' => $userData['email'],
            'role' => $userData['role'],
            'useragent' => $userData['useragent'],
            'email_verified' => (bool) $userData['email_verified'],
            'iat' => time(),
            'exp' => time() + config('jwt.TTL'),
        ];

        $newJwt = JWT::encode($payload, config('jwt.secret'), 'HS256');
        Redis::setex($userData['email'] . ':' . $userData['useragent'], config('jwt.TTL'), $newJwt);

        return $newJwt;
    }

    public function revokeToken(string $token): void
    {
        try {
            $secret = config('jwt.secret');
            $payload = JWT::decode($token, new Key($secret, 'HS256'));
            $ttl = $payload->exp - time();
            if ($ttl > 0) {
                Redis::setex('blacklist:' . $token, $ttl, true);
            }
        } catch (Exception) {
            Redis::setex('blacklist:' . $token, (int) config('jwt.TTL'), true);
        }
    }

    public function banToken(string $token, ?array $payload = null): void
    {
        if ($payload && isset($payload['exp'])) {
            $ttl = $payload['exp'] - time();
            if ($ttl > 0) {
                Redis::setex('blacklist:' . $token, $ttl, true);
                return;
            }
        }

        Redis::setex('blacklist:' . $token, (int) config('jwt.TTL'), true);
    }

    public function deleteUserAgent(string $token): void
    {
        try {
            $decoded = JWT::decode($token, new Key(config('jwt.secret'), 'HS256'));
            $email = $decoded->email ?? null;
            $userAgent = $decoded->user_agent ?? null;

            if ($email && $userAgent) {
                Redis::del($email . ':' . $userAgent);
            }
        } catch (Exception) {
            //
        }
    }
}
