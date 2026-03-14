<?php

namespace App\Http\Controllers\OAuth\Yandex;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helpers\AuthenticationService;
use App\Http\Controllers\OAuth\Yandex\Services\UserOAuthService;
use App\Http\Controllers\OAuth\Yandex\Services\YandexOAuthService;
use App\Http\Controllers\Responses\SuccessResponse;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthYandexController extends Controller
{
    public function __construct(
        private readonly YandexOAuthService $yandexService,
        private readonly UserOAuthService $userService,
        private readonly AuthenticationService $authenticationService,
        private readonly SuccessResponse $successResponse,
    )
    {
    }

    public function login(Request $request): JsonResponse
    {
        $code = $request->input('code');
        $userAgent = md5($request->header('User-Agent'));

        if (!$code) {
            return response()->json(['error' => 'Code not provided'], 400);
        }

        try {
            $accessToken = $this->yandexService->getAccessToken($code);

            $userData = $this->yandexService->getUserData($accessToken);

            $user = $this->userService->findOrCreateUser($userData);

            $token = $this->authenticationService->issueTokenWithNotification($user, $userAgent, $request);

            return $this->successResponse->send($token);

        } catch (Exception $e) {
            Log::error('Yandex login error:', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return response()->json([
                'error' => 'Authorization failed',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
