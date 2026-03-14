<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateCachedStatsRequest;
use App\Http\Requests\UpdateEducationInfoRequest;
use App\Http\Requests\UpdatePersonalInfoRequest;
use App\Http\Requests\UpdateSettingsRequest;
use App\Services\ProfileService;
use Exception;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService
    ) {}

    #[OA\Get(
        path: '/api/profile',
        description: 'Returns complete user profile data',
        summary: 'Get user profile',
        security: [['cookieAuth' => []]],
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Success',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean'),
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'user_id', type: 'string'),
                                new OA\Property(property: 'personal_info', type: 'object'),
                                new OA\Property(property: 'education_info', type: 'object'),
                                new OA\Property(property: 'settings', type: 'object'),
                                new OA\Property(property: 'cached_stats', type: 'object'),
                            ],
                            type: 'object'
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function getProfile(Request $request)
    {
        $userId = $request->attributes->get('user_id');
        $profile = $this->profileService->getProfile($userId);

        return response()->json([
            'success' => true,
            'data' => $profile->toArray(),
        ]);
    }

    public function getProfileByUserId(Request $request)
    {
        $userId = $request->route('user_id');
        $profile = $this->profileService->getProfile($userId);

        return response()->json([
            'success' => true,
            'data' => $profile->toArray(),
        ]);
    }

    #[OA\Get(
        path: '/api/profile/settings',
        description: 'Retrieve user settings including timezone and notifications',
        summary: 'Get user settings',
        security: [['cookieAuth' => []]],
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Success',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean'),
                        new OA\Property(
                            property: 'data',
                            properties: [
                                new OA\Property(property: 'timezone', type: 'string'),
                                new OA\Property(property: 'notifications', type: 'object'),
                            ],
                            type: 'object'
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function getSettings(Request $request)
    {
        $userId = $request->attributes->get('user_id');
        $settings = $this->profileService->getSettings($userId);

        return response()->json([
            'success' => true,
            'data' => $settings,
        ]);
    }

    #[OA\Get(
        path: '/api/profile/groups',
        description: 'Retrieve list of groups user belongs to',
        summary: 'Get user groups',
        security: [['cookieAuth' => []]],
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Success',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean'),
                        new OA\Property(
                            property: 'data',
                            type: 'array',
                            items: new OA\Items(type: 'string')
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function getGroups(Request $request)
    {
        $userId = $request->attributes->get('user_id');
        $groups = $this->profileService->getGroups($userId);

        return response()->json([
            'success' => true,
            'data' => $groups,
        ]);
    }

    #[OA\Get(
        path: '/api/profile/exam-goals',
        description: 'Retrieve user exam goals and targets',
        summary: 'Get exam goals',
        security: [['cookieAuth' => []]],
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Success',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean'),
                        new OA\Property(property: 'data', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function getExamGoals(Request $request)
    {
        $userId = $request->attributes->get('user_id');
        $examGoals = $this->profileService->getExamGoals($userId);

        return response()->json([
            'success' => true,
            'data' => $examGoals,
        ]);
    }

    #[OA\Patch(
        path: '/api/profile/settings',
        description: 'Update timezone and notification preferences',
        summary: 'Update user settings',
        security: [['cookieAuth' => []]],
        requestBody: new OA\RequestBody(
            description: 'Settings data',
            required: true,
            content: new OA\JsonContent(
                required: ['settings'],
                properties: [
                    new OA\Property(
                        property: 'settings',
                        required: [],
                        properties: [
                            new OA\Property(
                                property: 'timezone',
                                type: 'string',
                                example: 'Europe/Moscow'
                            ),
                            new OA\Property(
                                property: 'notifications',
                                properties: [
                                    new OA\Property(property: 'email_enabled', type: 'boolean'),
                                    new OA\Property(property: 'push_enabled', type: 'boolean'),
                                ],
                                type: 'object'
                            ),
                        ],
                        type: 'object'
                    ),
                ]
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Settings updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean'),
                        new OA\Property(property: 'message', type: 'string'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function updateSettings(UpdateSettingsRequest $request)
    {
        $userId = $request->attributes->get('user_id');
        $validated = $request->validated();

        $this->profileService->update($userId, 'settings', $validated['settings']);

        return response()->json([
            'success' => true,
            'message' => 'Settings updated successfully.',
        ]);
    }

    #[OA\Patch(
        path: '/api/profile/personal-info',
        description: 'Update avatar, bio, city, and telegram',
        summary: 'Update personal info',
        security: [['cookieAuth' => []]],
        requestBody: new OA\RequestBody(
            description: 'Personal information',
            required: true,
            content: new OA\JsonContent(
                required: ['personal_info'],
                properties: [
                    new OA\Property(
                        property: 'personal_info',
                        properties: [
                            new OA\Property(
                                property: 'avatar_url',
                                type: 'string',
                                format: 'uri',
                                example: 'https://example.com/avatar.jpg'
                            ),
                            new OA\Property(property: 'bio', type: 'string'),
                            new OA\Property(property: 'city', type: 'string'),
                            new OA\Property(property: 'telegram', type: 'string'),
                        ],
                        type: 'object'
                    ),
                ]
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(response: 200, description: 'Success'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function updatePersonalInfo(UpdatePersonalInfoRequest $request)
    {
        $userId = $request->attributes->get('user_id');
        $validated = $request->validated();

        $this->profileService->update($userId, 'personal_info', $validated['personal_info']);

        return response()->json([
            'success' => true,
            'message' => 'Personal info updated successfully.',
        ]);
    }

    #[OA\Patch(
        path: '/api/profile/education-info',
        description: 'Update groups and exam goals',
        summary: 'Update education info',
        security: [['cookieAuth' => []]],
        requestBody: new OA\RequestBody(
            description: 'Education information',
            required: true,
            content: new OA\JsonContent(
                required: ['education_info'],
                properties: [
                    new OA\Property(
                        property: 'education_info',
                        properties: [
                            new OA\Property(
                                property: 'groups',
                                type: 'array',
                                items: new OA\Items(type: 'string'),
                                example: ['group1', 'group2']
                            ),
                            new OA\Property(
                                property: 'exam_goals',
                                type: 'array',
                                items: new OA\Items(type: 'object')
                            ),
                        ],
                        type: 'object'
                    ),
                ]
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(response: 200, description: 'Success'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function updateEducationInfo(UpdateEducationInfoRequest $request)
    {
        $userId = $request->attributes->get('user_id');
        $validated = $request->validated();

        $this->profileService->update($userId, 'education_info', $validated['education_info']);

        return response()->json([
            'success' => true,
            'message' => 'Education info updated successfully.',
        ]);
    }

    #[OA\Patch(
        path: '/api/profile/cached-stats',
        description: 'Update user statistics and achievements',
        summary: 'Update cached stats',
        security: [['cookieAuth' => []]],
        requestBody: new OA\RequestBody(
            description: 'Cached statistics',
            required: true,
            content: new OA\JsonContent(
                required: ['cached_stats'],
                properties: [
                    new OA\Property(
                        property: 'cached_stats',
                        properties: [
                            new OA\Property(property: 'total_courses_enrolled', type: 'integer'),
                            new OA\Property(property: 'total_courses_completed', type: 'integer'),
                            new OA\Property(property: 'total_learning_hours', type: 'number'),
                            new OA\Property(property: 'average_grade', type: 'number'),
                            new OA\Property(property: 'points_balance', type: 'integer'),
                            new OA\Property(property: 'achievements_count', type: 'integer'),
                        ],
                        type: 'object'
                    ),
                ]
            )
        ),
        tags: ['Profile'],
        responses: [
            new OA\Response(response: 200, description: 'Success'),
            new OA\Response(response: 422, description: 'Validation error'),
            new OA\Response(response: 401, description: 'Unauthorized'),
        ]
    )]
    public function updateCachedStats(UpdateCachedStatsRequest $request)
    {
        $userId = $request->attributes->get('user_id');
        $validated = $request->validated();

        $this->profileService->update($userId, 'cached_stats', $validated['cached_stats']);

        return response()->json([
            'success' => true,
            'message' => 'Cached stats updated successfully.',
        ]);
    }

    #[OA\Delete(
        path: '/api/profile',
        description: 'Delete authenticated user profile and send event to Auth Service',
        summary: 'Delete user profile',
        security: [['cookieAuth' => []]],
        tags: ['Profile'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Profile deleted successfully',
                content: new OA\JsonContent(
                    required: ['success', 'message'],
                    properties: [
                        new OA\Property(property: 'success', type: 'boolean', example: true),
                        new OA\Property(property: 'message', type: 'string', example: 'User deleted successfully.'),
                    ],
                    type: 'object'
                )
            ),
            new OA\Response(response: 401, description: 'Unauthorized'),
            new OA\Response(
                response: 500,
                description: 'Delete failed',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'error', type: 'string', example: 'Delete failed'),
                    ],
                    type: 'object'
                )
            ),
        ]
    )]
    public function deleteProfile(Request $request)
    {
        try {
            $userId = $request->attributes->get('user_id');
            $this->profileService->delete($userId);

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully.',
            ]);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
