<?php

namespace App\Http\Controllers;

use App\DTOs\LoginDTO;
use App\Http\Controllers\Helpers\AuthenticationService;
use App\Http\Controllers\Helpers\PasswordChangeService;
use App\Http\Controllers\Helpers\PasswordResetService;
use App\Http\Controllers\Helpers\TokenService;
use App\Http\Controllers\Responses\SuccessResponse;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\ResetForgotPasswordRequest;
use App\Http\Requests\ChangePasswordRequest;
use App\Mappers\LoginMapper;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthenticationService $authenticationService,
        private readonly LoginMapper $loginMapper,
        private readonly SuccessResponse $successResponse,
        private readonly PasswordResetService  $passwordResetService,
        private readonly PasswordChangeService $passwordChangeService,
        private readonly TokenService $tokenService,
    ) {}

    #[OA\Post(
        path: "/api/auth/login",
        summary: "User login",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: "#/components/schemas/LoginDTO")
        ),
        tags: ["Authentication"],
        responses: [
            new OA\Response(response: 200, description: "Login successful", content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "jwt", type: "string", example: "eyJ0eXAiOiJKV1QiLCJh..."),
                    new OA\Property(property: "token_type", type: "string", example: "Bearer"),
                    new OA\Property(property: "expires_in", type: "integer", example: 3600),
                ]
            )),
            new OA\Response(response: 401, description: "Unauthorized")
        ]
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $dto = new LoginDTO($validated);
            $credentials = $this->loginMapper->dtoToArray($dto);

            $userAgent = md5($request->header('User-Agent'));

            $token = $this->authenticationService->authenticateAndIssueToken($credentials, $userAgent, $request);

            return $this->successResponse->send($token);

        } catch (Exception) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 401);
        }
    }

    #[OA\Get(
        path: "/api/auth/revoke",
        summary: "Revoke (invalidate) JWT token",
        tags: ["Authentication"],
        parameters: [
            new OA\Parameter(
                name: "token",
                description: "Encrypted token to revoke",
                in: "query",
                required: true,
                schema: new OA\Schema(type: "string", example: "encrypted_token_here")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Token revoked successfully", content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "message", type: "string", example: "Login successful revoke.")
                ]
            )),
            new OA\Response(response: 401, description: "Token not provided")
        ]
    )]
    public function revoke(Request $request): JsonResponse
    {
        $response = $request->get('token');

        if (!$response) {
            return response()->json(['message' => 'Token not provided.'], 401);
        }

        $token = Crypt::decrypt($response);

        $this->tokenService->revokeToken($token);
        $this->tokenService->deleteUserAgent($token);

        return response()->json(['message' => 'Login successful revoke.']);
    }

    #[OA\Post(
        path: "/api/auth/me",
        description: "Returns information about the currently authenticated user. On token refresh, issues a new HttpOnly cookie (jwt_token) if needed.",
        summary: "Get current authenticated user info",
        security: [["cookieAuth" => []]],
        tags: ["Authentication"],
        responses: [
            new OA\Response(
                response: 200,
                description: "Current user info",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "user", properties: [
                            new OA\Property(property: "name", type: "string", example: "John Doe"),
                            new OA\Property(property: "email", type: "string", example: "john@example.com"),
                            new OA\Property(property: "role", type: "string", example: "student"),
                        ], type: "object")
                    ],
                    type: "object"
                )
            ),
            new OA\Response(response: 401, description: "Unauthorized")
        ]
    )]
    public function me(Request $request): JsonResponse
    {
        $userData = $request->attributes->get('jwt_payload');
        $newToken = $request->attributes->get('new_token');

        $response = $this->successResponse->me($userData);

        if ($newToken) {
            $response = $this->successResponse->addTokenCookie($response, $newToken);
        }

        return $response;
    }

    #[OA\Post(
        path: "/api/auth/logout",
        summary: "Logout user and invalidate token",
        security: [["bearerAuth" => []]],
        tags: ["Authentication"],
        responses: [
            new OA\Response(response: 200, description: "Logout successful", content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "message", type: "string", example: "Logout successful.")
                ]
            )),
            new OA\Response(response: 401, description: "Unauthorized")
        ]
    )]
    public function logout(Request $request): JsonResponse
    {
        $payload = $request->attributes->get('jwt_payload');
        $token = $request->cookie('jwt_token');
        $this->tokenService->banToken($token, $payload);
        Auth::logout();

        return $this->successResponse->logout();
    }

    #[OA\Post(
        path: '/api/auth/forgot-password',
        description: 'Отправляет ссылку с токеном для восстановления пароля пользователю на email.',
        summary: 'Запрос на сброс пароля',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'user@example.com'),
                ]
            )
        ),
        tags: ['Authentication'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Письмо отправлено на почту.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'A password reset link has been sent.')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Пользователь не найден.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'User not found.')
                    ]
                )
            )
        ]
    )]
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $this->passwordResetService->sendResetLink($request->input('email'));
        return response()->json(['message' => 'A password reset link has been sent.']);
    }

    #[OA\Post(
        path: '/api/auth/reset-forgot-password',
        description: 'Сбрасывает пароль пользователя, если предоставленный токен действителен.',
        summary: 'Сброс пароля по токену',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['token', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(
                        property: 'token',
                        type: 'string',
                        example: 'abcdef123456'
                    ),
                    new OA\Property(
                        property: 'password',
                        description: 'Новый пароль пользователя',
                        type: 'string',
                        format: 'password',
                        minLength: 8,
                        example: 'newSecurePassword123'
                    ),
                    new OA\Property(
                        property: 'password_confirmation',
                        description: 'Подтверждение нового пароля, должно совпадать с password',
                        type: 'string',
                        format: 'password',
                        minLength: 8,
                        example: 'newSecurePassword123'
                    )
                ]
            )
        ),
        tags: ['Authentication'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Пароль успешно обновлён.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Password has been successfully updated.')
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Неверный или истёкший токен.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Token not found or expired')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Ошибка валидации — пароли не совпадают или не соответствуют требованиям.',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'The password confirmation does not match.')
                    ]
                )
            )
        ]
    )]
    public function resetForgotPassword(ResetForgotPasswordRequest $request): JsonResponse
    {
        $success = $this->passwordResetService
            ->resetPassword(
                $request->input('token'),
                $request->input('password'));

        if (!$success) {
            return response()->json(['message' => 'Token not found or expired'], 404);
        }

        return response()->json(['message' => 'Password has been successfully updated.']);
    }

    #[OA\Post(
        path: '/api/auth/change-password',
        description: 'Позволяет сменить пароль, указав старый и новый, с подтверждением.',
        summary: 'Сменить пароль с текущим',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['old_password', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(
                        property: 'old_password',
                        description: 'Текущий пароль',
                        type: 'string',
                        format: 'password'
                    ),
                    new OA\Property(
                        property: 'password',
                        description: 'Новый пароль',
                        type: 'string',
                        format: 'password',
                        minLength: 8
                    ),
                    new OA\Property(
                        property: 'password_confirmation',
                        description: 'Подтверждение нового пароля',
                        type: 'string',
                        format: 'password',
                        minLength: 8
                    ),
                ]
            )
        ),
        tags: ['Authentication'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Пароль успешно изменён',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Password successfully updated.')
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Ошибки валидации',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Validation failed')
                    ]
                )
            ),
            new OA\Response(
                response: 403,
                description: 'Неверный текущий пароль',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Wrong password')
                    ]
                )
            ),
        ]
    )]
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $jwt = $request->cookie('jwt_token');

        $this->passwordChangeService->changePassword(
            $jwt,
            $request->input('old_password'),
            $request->input('password')
        );

        return response()->json(['message' => 'Password has been successfully updated.']);
    }
}
