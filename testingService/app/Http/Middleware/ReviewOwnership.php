<?php

namespace App\Http\Middleware;

use App\Repositories\Contracts\ReviewTaskRepositoryInterface;
use App\Services\TeacherGroupScopeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class ReviewOwnership
{
    public function __construct(
        private ReviewTaskRepositoryInterface $reviewTaskRepository,
        private TeacherGroupScopeService $teacherGroupScopeService,
    ) {}

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $taskId = $request->route('rId') ?? $request->route('id');
        $task = $this->reviewTaskRepository->find((string) $taskId);

        if (!$task) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $role = $request->attributes->get('role');
        $userId = (string) $request->attributes->get('user_id');

        if ($role === 'admin') {
            return $next($request);
        }

        if ($role !== 'teacher') {
            return response()->json(['error' => 'Forbidden'], 403);
        }

        if (!$this->teacherGroupScopeService->teacherOwnsGroup(
            $userId,
            $request->cookie('jwt_token'),
            is_string($task->group_id ?? null) ? $task->group_id : null,
        )) {
            return response()->json(['error' => 'Not found'], 404);
        }

        if ($request->isMethod('POST') && $request->is('api/review-tasks/*/grade')) {
            if ($task->claimed_by !== $userId) {
                return response()->json(['error' => 'Not found'], 404);
            }

            return $next($request);
        }

        if ($request->isMethod('POST') && $request->is('api/review-tasks/*/claim')) {
            if ($task->claimed_by && $task->claimed_by !== $userId) {
                return response()->json(['error' => 'Not found'], 404);
            }

            return $next($request);
        }

        if ($request->isMethod('POST') && $request->is('api/review-tasks/*/release')) {
            if ($task->claimed_by !== $userId) {
                return response()->json(['error' => 'Not found'], 404);
            }

            return $next($request);
        }

        return response()->json(['error' => 'Forbidden'], 403);
    }
}
