<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\JwtVerify;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Tests\TestCase;

class JwtVerifyTest extends TestCase
{
    private const JWT_SECRET = 'test-jwt-secret-key-for-unit-tests-2026';

    public function test_it_returns_401_when_cookie_is_missing(): void
    {
        config(['jwt.secret' => self::JWT_SECRET, 'jwt.TTL' => 3600]);
        $middleware = new JwtVerify();
        $request = Request::create('/api/tests', 'GET');

        $response = $middleware->handle($request, fn() => response()->noContent());

        $this->assertSame(401, $response->getStatusCode());
    }

    public function test_it_sets_user_attributes_for_valid_token(): void
    {
        config(['jwt.secret' => self::JWT_SECRET, 'jwt.TTL' => 3600]);
        $middleware = new JwtVerify();
        $token = JWT::encode([
            'id' => 'user-1',
            'role' => 'student',
            'iat' => time() - 5,
            'exp' => time() + 3550,
        ], self::JWT_SECRET, 'HS256');

        $request = Request::create('/api/tests', 'GET', [], ['jwt_token' => $token]);
        $response = $middleware->handle($request, fn(Request $passedRequest) => response()->json([
            'user_id' => $passedRequest->attributes->get('user_id'),
            'role' => $passedRequest->attributes->get('role'),
        ]));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('{"user_id":"user-1","role":"student"}', $response->getContent());
    }
}
