<?php

namespace App\Http\Controllers;

use App\DTOs\CourseEnrollment\CreateEnrollmentDTO;
use App\DTOs\CourseEnrollment\ReserveEnrollmentDTO;
use App\DTOs\CourseEnrollment\UpdateEnrollmentDTO;
use App\Http\Requests\CourseEnrollment\ConfirmEnrollmentRequest;
use App\Http\Requests\CourseEnrollment\ReserveEnrollmentRequest;
use App\Http\Requests\CourseEnrollment\StoreEnrollmentRequest;
use App\Http\Requests\CourseEnrollment\UpdateEnrollmentRequest;
use App\Http\Resources\EnrollmentResource;
use App\Services\EnrollmentService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use RuntimeException;
use OpenApi\Attributes as OA;

class CourseEnrollmentController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
    ) {}

    #[OA\Get(
        path: "/api/enrollments",
        description: "Retrieve a paginated list of enrollments with optional filters",
        summary: "Get all enrollments",
        tags: ["Enrollments"],
        parameters: [
            new OA\Parameter(
                name: "student_id",
                description: "Filter by student ID",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "course_id",
                description: "Filter by course ID",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "group_id",
                description: "Filter by group ID",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "status",
                description: "Filter by status",
                in: "query",
                required: false,
                schema: new OA\Schema(type: "string", enum: ["active", "completed", "cancelled"])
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
                description: "List of enrollments"
            ),
        ]
    )]
    public function index(Request $request)
    {
        $enrollments = $this->enrollmentService->getAllEnrollments(
            $request->get('student_id'),
            $request->get('course_id'),
            $request->get('group_id'),
            $request->get('status'),
            $request->get('per_page', 15)
        );

        return EnrollmentResource::collection($enrollments);
    }

    #[OA\Get(
        path: "/api/enrollments/{id}",
        summary: "Get enrollment by ID",
        tags: ["Enrollments"],
        parameters: [
            new OA\Parameter(
                name: "id",
                description: "Enrollment ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Enrollment found"),
            new OA\Response(response: 404, description: "Enrollment not found"),
        ]
    )]
    public function show(string $id)
    {
        try {
            $enrollment = $this->enrollmentService->getEnrollmentById($id);
            return new EnrollmentResource($enrollment);
        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Enrollment not found',
                'code' => 'ENROLLMENT_NOT_FOUND'
            ], 404);
        }
    }

    #[OA\Post(
        path: "/api/enrollments",
        summary: "Create a new enrollment",
        requestBody: new OA\RequestBody(required: true),
        tags: ["Enrollments"],
        responses: [
            new OA\Response(response: 201, description: "Enrollment created"),
            new OA\Response(response: 404, description: "Resource not found"),
            new OA\Response(response: 400, description: "Validation error"),
        ]
    )]
    public function store(StoreEnrollmentRequest $request)
    {
        try {
            $dto = CreateEnrollmentDTO::fromRequest($request->validated());
            $enrollment = $this->enrollmentService->create($dto);

            return new EnrollmentResource($enrollment)
                ->response()
                ->setStatusCode(201);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'code' => 'NOT_FOUND'
            ], 404);
        } catch (RuntimeException $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'code' => 'VALIDATION_ERROR'
            ], 400);
        }
    }

    #[OA\Put(
        path: "/api/enrollments/{id}",
        summary: "Update an enrollment",
        requestBody: new OA\RequestBody(required: true),
        tags: ["Enrollments"],
        parameters: [
            new OA\Parameter(
                name: "id",
                description: "Enrollment ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Enrollment updated"),
            new OA\Response(response: 404, description: "Enrollment not found"),
            new OA\Response(response: 400, description: "Validation error"),
        ]
    )]
    public function update(UpdateEnrollmentRequest $request, string $id)
    {
        try {
            $dto = UpdateEnrollmentDTO::fromRequest($request->validated());
            $enrollment = $this->enrollmentService->update($id, $dto);
            return new EnrollmentResource($enrollment);
        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Enrollment not found',
                'code' => 'ENROLLMENT_NOT_FOUND'
            ], 404);
        } catch (RuntimeException $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'code' => 'VALIDATION_ERROR'
            ], 400);
        }
    }

    #[OA\Delete(
        path: "/api/enrollments/{id}",
        summary: "Delete an enrollment",
        tags: ["Enrollments"],
        parameters: [
            new OA\Parameter(
                name: "id",
                description: "Enrollment ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Enrollment deleted successfully"),
            new OA\Response(response: 404, description: "Enrollment not found"),
        ]
    )]
    public function destroy(string $id)
    {
        try {
            $this->enrollmentService->delete($id);
            return response()->json([
                'message' => 'Enrollment deleted successfully'
            ]);
        } catch (ModelNotFoundException) {
            return response()->json([
                'error' => 'Enrollment not found',
                'code' => 'ENROLLMENT_NOT_FOUND'
            ], 404);
        }
    }

    #[OA\Post(
        path: "/api/enrollments/reserve",
        summary: "Reserve an enrollment spot",
        requestBody: new OA\RequestBody(required: true),
        tags: ["Enrollments"],
        responses: [
            new OA\Response(response: 201, description: "Enrollment reserved successfully"),
            new OA\Response(response: 404, description: "Resource not found"),
            new OA\Response(response: 400, description: "Validation error"),
        ]
    )]
    public function reserve(ReserveEnrollmentRequest $request)
    {
        try {
            $dto = ReserveEnrollmentDTO::fromRequest($request->validated());
            $result = $this->enrollmentService->reserve($dto);
            return response()->json($result, 201);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'code' => 'NOT_FOUND'
            ], 404);
        } catch (RuntimeException $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'code' => 'VALIDATION_ERROR'
            ], 400);
        }
    }

    #[OA\Post(
        path: "/api/enrollments/{reservationId}/confirm",
        summary: "Confirm a reserved enrollment",
        requestBody: new OA\RequestBody(required: true),
        tags: ["Enrollments"],
        parameters: [
            new OA\Parameter(
                name: "reservationId",
                description: "Reservation ID",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: "Enrollment confirmed"),
            new OA\Response(response: 400, description: "Validation error"),
        ]
    )]
    public function confirm(ConfirmEnrollmentRequest $request, string $reservationId)
    {
        try {
            $enrollment = $this->enrollmentService->confirm(
                $reservationId,
                $request->validated()['payment_id']
            );
            return new EnrollmentResource($enrollment);
        } catch (RuntimeException $e) {
            return response()->json([
                'error' => $e->getMessage(),
                'code' => 'VALIDATION_ERROR'
            ], 400);
        }
    }
}
