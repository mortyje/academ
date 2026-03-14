<?php

namespace App\Http\Controllers;

use App\DTOs\Course\CreateCourseDTO;
use App\DTOs\Course\UpdateCourseDTO;
use App\Http\Requests\Course\StoreCourseRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Resources\CourseResource;
use App\Services\CourseService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class CourseController extends Controller
{
    public function __construct(
        private readonly CourseService $courseService,
    ){}

    #[OA\Get(
        path: "/api/courses",
        description: "Retrieve a paginated list of courses with optional filters",
        summary: "Get all courses",
        tags: ["Courses"],
        parameters: [
            new OA\Parameter(
                name: "subject",
                description: "Filter by subject",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "exam_type",
                description: "Filter by exam type",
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
                description: "List of courses"
            ),
        ]
    )]
    public function index(Request $request)
    {
        $courses = $this->courseService->getAllCourses(
            $request->get('subject'),
            $request->get('exam_type'),
            (int) $request->get('per_page', 15),
            (string) ($request->attributes->get('user_role') ?? $request->attributes->get('role')),
            (string) $request->attributes->get('user_id'),
        );

        return CourseResource::collection($courses);
    }

    #[OA\Get(
        path: "/api/courses/{courseId}",
        summary: "Get course by ID",
        tags: ["Courses"],
        parameters: [
            new OA\Parameter(
                name: "courseId",
                description: "Course ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Course found"),
            new OA\Response(response: 404, description: "Course not found"),
        ]
    )]
    public function show(Request $request, string $courseId)
    {
        try {
            $course = $this->courseService->getCourseById(
                $courseId,
                (string) ($request->attributes->get('user_role') ?? $request->attributes->get('role')),
                (string) $request->attributes->get('user_id'),
            );

            return new CourseResource($course);

        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Course not found',
                'code' => 'COURSE_NOT_FOUND'
            ], 404);
        }
    }

    #[OA\Post(
        path: "/api/courses",
        summary: "Create a new course",
        requestBody: new OA\RequestBody(required: true),
        tags: ["Courses"],
        responses: [
            new OA\Response(response: 201, description: "Course created"),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function store(StoreCourseRequest $request)
    {
        $validated = $request->validated();
        $dto = CreateCourseDTO::fromRequest($validated);

        $course = $this->courseService->create($dto);

        return new CourseResource($course)
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Put(
        path: "/api/courses/{courseId}",
        summary: "Update a course",
        requestBody: new OA\RequestBody(required: true),
        tags: ["Courses"],
        parameters: [
            new OA\Parameter(
                name: "courseId",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Course updated"),
            new OA\Response(response: 404, description: "Course not found"),
            new OA\Response(response: 422, description: "Validation error"),
        ]
    )]
    public function update(UpdateCourseRequest $request, string $courseId)
    {
        try {
            $validated = $request->validated();
            $dto = UpdateCourseDTO::fromRequest($validated);

            $course = $this->courseService->update($courseId, $dto);

            return new CourseResource($course);

        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Course not found',
                'code' => 'COURSE_NOT_FOUND'
            ], 404);
        }
    }

    #[OA\Delete(
        path: "/api/courses/{courseId}",
        summary: "Delete a course",
        tags: ["Courses"],
        parameters: [
            new OA\Parameter(
                name: "courseId",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Course deleted successfully"),
            new OA\Response(response: 404, description: "Course not found"),
        ]
    )]
    public function destroy(string $courseId)
    {
        try {
            $this->courseService->delete($courseId);

            return response()->json([
                'message' => 'Course deleted successfully'
            ]);

        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Course not found'
            ], 404);
        }
    }
}
