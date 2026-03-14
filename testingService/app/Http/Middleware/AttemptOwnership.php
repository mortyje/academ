<?php

namespace App\Http\Middleware;

use App\Repositories\Contracts\AttemptRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class AttemptOwnership
{
    public function __construct(
        private AttemptRepositoryInterface $attemptRepository,
    ) {}

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $attemptId = $request->route('aId') ?? $request->route('id');
        $attempt = $this->attemptRepository->find((string) $attemptId);

        if (!$attempt) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $role = $request->attributes->get('role');
        $userId = (string) $request->attributes->get('user_id');

        if ($role === 'admin') {
            return $next($request);
        }

        if ($role === 'student' && $attempt->user_id === $userId) {
            return $next($request);
        }

        if ($role === 'teacher') {
            return $next($request);
        }

        return response()->json(['error' => 'Not found'], 404);
    }
}
