<?php

namespace App\Http\Controllers;

use App\DTOs\RegisterDTO;
use App\Http\Requests\RegisterRequest;
use App\Jobs\Mails\SendVerificationEmail;
use App\Mappers\RegisterMapper;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class RegisterController extends Controller
{
    #[OA\Post(
        path: '/api/auth/register',
        summary: 'Register a new user',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/RegisterRequest')
        ),
        tags: ['Authentication'],
        responses: [
            new OA\Response(response: 200, description: 'User registered successfully'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $dto = new RegisterDTO($validated);
        $user = RegisterMapper::dtoToEntity($dto);
        $user->save();

        SendVerificationEmail::dispatch($user);

        return response()->json('User registered successfully');
    }
}
