<?php

namespace App\Http\Middleware;

use App\Repositories\Contracts\EnrollmentRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class VerifyStudentOwnership
{
    public function __construct(
        private EnrollmentRepositoryInterface $enrollmentRepository
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authenticatedUserId = $request->attributes->get('user_id');
        $userRole = $request->attributes->get('user_role');

        if (in_array($userRole, ['admin', 'teacher'])) {
            return $next($request);
        }

//        if ($request->isMethod('POST') && $request->is('api/enrollments/reserve')) {
//            $studentId = $request->input('student_id');
//
//            if ($studentId !== $authenticatedUserId) {
//                return response()->json([
//                    'error' => 'You can only enroll yourself',
//                    'code' => 'FORBIDDEN'
//                ], 403);
//            }
//        }

        if ($request->isMethod('PATCH') && preg_match('#api/enrollments/([a-f0-9]+)$#', $request->path(), $matches)) {
            $enrollmentId = $matches[1];
            $enrollment = $this->enrollmentRepository->findById($enrollmentId);

            if (!$enrollment) {
                return response()->json([
                    'error' => 'Enrollment not found',
                    'code' => 'NOT_FOUND'
                ], 404);
            }

            if ($enrollment->student_id !== $authenticatedUserId) {
                return response()->json([
                    'error' => 'You can only update your own enrollments',
                    'code' => 'FORBIDDEN'
                ], 403);
            }
        }

        if ($request->isMethod('GET') && $request->is('api/enrollments') && $request->route() && !$request->route()->parameter('id')) {
            $requestedStudentId = $request->query('student_id');

            if ($requestedStudentId && $requestedStudentId !== $authenticatedUserId) {
                return response()->json([
                    'error' => 'You can only view your own enrollments',
                    'code' => 'FORBIDDEN'
                ], 403);
            }

            $request->merge(['student_id' => $authenticatedUserId]);
        }

        if ($request->isMethod('GET') && preg_match('#api/enrollments/([a-f0-9]+)$#', $request->path(), $matches)) {
            $enrollmentId = $matches[1];
            $enrollment = $this->enrollmentRepository->findById($enrollmentId);

            if (!$enrollment) {
                return response()->json([
                    'error' => 'Enrollment not found',
                    'code' => 'NOT_FOUND'
                ], 404);
            }

            if ($enrollment->student_id !== $authenticatedUserId) {
                return response()->json([
                    'error' => 'You can only view your own enrollments',
                    'code' => 'FORBIDDEN'
                ], 403);
            }
        }

        return $next($request);
    }
}
