<?php

namespace App\Http\Controllers;

use App\DTOs\Group\CreateGroupDTO;
use App\DTOs\Group\UpdateGroupDTO;
use App\Http\Requests\Group\StoreGroupRequest;
use App\Http\Requests\Group\UpdateGroupRequest;
use App\Http\Resources\GroupResource;
use App\Services\GroupService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class GroupController extends Controller
{
    public function __construct(
        private readonly GroupService $groupService,
    ){}

    #[OA\Get(
        path: "/api/groups",
        description: "Retrieve a paginated list of groups with optional filters",
        summary: "Get all groups",
        tags: ["Groups"],
        parameters: [
            new OA\Parameter(
                name: "course_id",
                description: "Filter by course ID",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "status",
                description: "Filter by status",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string", enum: ["planned", "active", "completed", "cancelled"])
            ),
            new OA\Parameter(
                name: "teacher_id",
                description: "Filter by teacher ID",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "per_page",
                description: "Items per page",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "integer", default: 15)
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "List of groups"
            ),
        ]
    )]
    public function index(Request $request)
    {
        $groups = $this->groupService->getAllGroups(
            $request->get('course_id'),
            $request->get('status'),
            $request->get('teacher_id'),
            (int) $request->get('per_page', 15),
            (string) ($request->attributes->get('user_role') ?? $request->attributes->get('role')),
            (string) $request->attributes->get('user_id'),
        );

        return GroupResource::collection($groups);
    }

    #[OA\Get(
        path: "/api/groups/{groupId}",
        summary: "Get group by ID",
        tags: ["Groups"],
        parameters: [
            new OA\Parameter(
                name: "groupId",
                description: "Group ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Group found"),
            new OA\Response(response: 404, description: "Group not found"),
        ]
    )]
    public function show(Request $request, string $groupId)
    {
        try {
            $group = $this->groupService->getGroupById(
                $groupId,
                (string) ($request->attributes->get('user_role') ?? $request->attributes->get('role')),
                (string) $request->attributes->get('user_id'),
            );

            return new GroupResource($group);
        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Group not found',
                'code' => 'GROUP_NOT_FOUND'
            ], 404);
        }
    }

    #[OA\Post(
        path: "/api/groups",
        summary: "Create a new group",
        requestBody: new OA\RequestBody(required: true),
        tags: ["Groups"],
        responses: [
            new OA\Response(response: 201, description: "Group created"),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function store(StoreGroupRequest $request)
    {
        $validated = $request->validated();

        $validated['current_students'] = 0;
        $validated['status'] = $validated['status'] ?? 'planned';
        $validated['schedule'] = $validated['schedule'] ?? [];

        $dto = CreateGroupDTO::fromRequest($validated);

        $group = $this->groupService->create($dto);

        return new GroupResource($group)
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Patch(
        path: "/api/groups/{groupId}",
        summary: "Update a group",
        requestBody: new OA\RequestBody(required: true),
        tags: ["Groups"],
        parameters: [
            new OA\Parameter(
                name: "groupId",
                description: "Group ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Group updated"),
            new OA\Response(response: 404, description: "Group not found"),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function update(UpdateGroupRequest $request, string $groupId)
    {
        try {
            $validated = $request->validated();

            // Teachers can update their group's operational fields, but must not reassign the group.
            $viewerRole = (string) ($request->attributes->get('user_role') ?? $request->attributes->get('role'));
            if ($viewerRole === 'teacher') {
                unset($validated['teacher_id']);
            }
            $dto = UpdateGroupDTO::fromRequest($validated);

            $group = $this->groupService->update($groupId, $dto);

            return new GroupResource($group);

        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Group not found',
                'code' => 'GROUP_NOT_FOUND'
            ], 404);
        }
    }

    #[OA\Delete(
        path: "/api/groups/{groupId}",
        summary: "Delete a group",
        tags: ["Groups"],
        parameters: [
            new OA\Parameter(
                name: "groupId",
                description: "Group ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Group deleted successfully"),
            new OA\Response(response: 404, description: "Group not found"),
        ]
    )]
    public function destroy(string $groupId)
    {
        try {
            $this->groupService->delete($groupId);

            return response()->json([
                'message' => 'Group deleted successfully'
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Group not found',
                'code' => 'GROUP_NOT_FOUND'
            ], 404);
        }
    }
}
