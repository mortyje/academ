<?php

namespace App\Http\Controllers\Helpers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

readonly class AuthenticationService
{
    public function __construct(
        private AuthService $authService,
        private TokenService $tokenService,
    ) {}

    /**
     * @throws Exception
     */
    public function authenticateAndIssueToken(array $credentials, string $userAgent, Request|LoginRequest $request): string
    {
        if (!Auth::attempt($credentials)) {
            throw new Exception('Unauthorized');
        }

        $user = Auth::user();
        return $this->issueTokenWithNotification($user, $userAgent, $request);
    }

    public function issueTokenWithNotification(User $user, string $userAgent, Request|LoginRequest $request): string
    {
        $isNewDevice = $this->authService->isNewDevice($user, $userAgent);

        $token = $this->tokenService->issueToken($user, $userAgent);

        if ($isNewDevice) {
            $this->authService->sendLoginMail($user, $request->header('User-Agent'), $token);
        }

        return $token;
    }
}
