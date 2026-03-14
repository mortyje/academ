<?php

namespace App\Http\Controllers\Responses;

use Illuminate\Http\JsonResponse;

class SuccessResponse
{
    public function send(string $token): JsonResponse
    {
        return response()->json([
            'jwt' => $token,
            'token_type' => 'Bearer',
            'expires_in' => config('jwt.TTL'),
        ])->cookie(
            'jwt_token',
            $token,
            config('jwt.TTL') / 60,
            '/',
            config('app.domain', 'localhost'),
            config('app.env') === 'production',
            true,
            false,
            'Strict'
        );
    }

    public function logout(): JsonResponse
    {
        return response()->json(['message' => 'Logout successful.'])
            ->cookie(
                'jwt_token',
                '',
                -1,
                '/',
                config('app.domain', 'localhost'),
                config('app.env') === 'production',
                true,
                false,
                'Strict'
            );
    }

    public function me(array $userData): JsonResponse
    {
        return response()->json([
            'user' => [
                'id' => $userData['id'],
                'name' => $userData['name'],
                'email' => $userData['email'],
                'role' => $userData['role'],
            ]
        ]);
    }

    public function addTokenCookie($response, string $newToken): JsonResponse
    {
        return $response->cookie(
            'jwt_token',
            $newToken,
            config('jwt.TTL') / 60,
            '/',
            config('app.domain', 'localhost'),
            config('app.env') === 'production',
            true,
            false,
            'Strict'
        );
    }
}
