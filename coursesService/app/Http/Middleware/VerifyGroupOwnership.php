<?php

namespace App\Http\Middleware;

use App\Repositories\Contracts\GroupRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class VerifyGroupOwnership
{
    public function __construct(
        private GroupRepositoryInterface $groupRepository,
    ) {}

    /**
     * @param Closure(Request): (Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userRole = (string) ($request->attributes->get('user_role') ?? $request->attributes->get('role'));
        if ($userRole === 'admin') {
            return $next($request);
        }

        if ($userRole !== 'teacher') {
            return $this->forbidden('Access denied');
        }

        $userId = (string) $request->attributes->get('user_id');
        if ($userId === '') {
            return response()->json([
                'error' => 'Unauthorized',
                'code' => 'UNAUTHORIZED'
            ], 401);
        }

        $groupId = (string) ($request->route('groupId') ?? $request->route('id') ?? '');
        if ($groupId === '') {
            return response()->json([
                'error' => 'Group ID not provided',
                'code' => 'BAD_REQUEST'
            ], 400);
        }

        $group = $this->groupRepository->findById($groupId);
        if (!$group) {
            return response()->json([
                'error' => 'Group not found',
                'code' => 'GROUP_NOT_FOUND'
            ], 404);
        }

        if ((string) $group->teacher_id !== $userId) {
            return $this->forbidden('You can only modify your own groups');
        }

        return $next($request);
    }

    private function forbidden(string $message): Response
    {
        return response()->json([
            'error' => $message,
            'code' => 'FORBIDDEN'
        ], 403);
    }
}
