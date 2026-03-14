<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\ReviewOwnership;
use App\Models\ReviewTask;
use App\Repositories\Contracts\ReviewTaskRepositoryInterface;
use App\Services\TeacherGroupScopeService;
use Illuminate\Http\Request;
use Mockery;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class ReviewOwnershipTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_teacher_gets_404_for_review_task_from_foreign_group(): void
    {
        $repository = Mockery::mock(ReviewTaskRepositoryInterface::class);
        $scopeService = Mockery::mock(TeacherGroupScopeService::class);

        $task = new ReviewTask([
            'group_id' => 'group-2',
            'claimed_by' => null,
            'status' => 'new',
        ]);

        $repository->shouldReceive('find')->once()->with('review-1')->andReturn($task);
        $scopeService
            ->shouldReceive('teacherOwnsGroup')
            ->once()
            ->with('teacher-1', 'jwt-token', 'group-2')
            ->andReturn(false);

        $middleware = new ReviewOwnership($repository, $scopeService);
        $request = $this->makeRequest('/api/review-tasks/review-1/claim', 'POST', 'teacher', 'teacher-1', 'review-1');

        $response = $middleware->handle($request, fn() => new Response('', 204));

        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_teacher_can_claim_unclaimed_task_from_own_group(): void
    {
        $repository = Mockery::mock(ReviewTaskRepositoryInterface::class);
        $scopeService = Mockery::mock(TeacherGroupScopeService::class);

        $task = new ReviewTask([
            'group_id' => 'group-1',
            'claimed_by' => null,
            'status' => 'new',
        ]);

        $repository->shouldReceive('find')->once()->with('review-1')->andReturn($task);
        $scopeService
            ->shouldReceive('teacherOwnsGroup')
            ->once()
            ->with('teacher-1', 'jwt-token', 'group-1')
            ->andReturn(true);

        $middleware = new ReviewOwnership($repository, $scopeService);
        $request = $this->makeRequest('/api/review-tasks/review-1/claim', 'POST', 'teacher', 'teacher-1', 'review-1');

        $response = $middleware->handle($request, fn() => new Response('', 204));

        $this->assertSame(204, $response->getStatusCode());
    }

    public function test_admin_bypasses_teacher_group_scope_check(): void
    {
        $repository = Mockery::mock(ReviewTaskRepositoryInterface::class);
        $scopeService = Mockery::mock(TeacherGroupScopeService::class);

        $task = new ReviewTask([
            'group_id' => 'group-999',
            'claimed_by' => null,
            'status' => 'new',
        ]);

        $repository->shouldReceive('find')->once()->with('review-1')->andReturn($task);
        $scopeService->shouldReceive('teacherOwnsGroup')->never();

        $middleware = new ReviewOwnership($repository, $scopeService);
        $request = $this->makeRequest('/api/review-tasks/review-1/claim', 'POST', 'admin', 'admin-1', 'review-1');

        $response = $middleware->handle($request, fn() => new Response('', 204));

        $this->assertSame(204, $response->getStatusCode());
    }

    private function makeRequest(string $uri, string $method, string $role, string $userId, string $taskId): Request
    {
        $request = Request::create($uri, $method, [], ['jwt_token' => 'jwt-token']);
        $route = new class($taskId) {
            public function __construct(private readonly string $taskId) {}

            public function parameter(string $key, mixed $default = null): mixed
            {
                return $key === 'rId' ? $this->taskId : $default;
            }
        };
        $request->setRouteResolver(fn() => $route);
        $request->attributes->set('role', $role);
        $request->attributes->set('user_id', $userId);

        return $request;
    }
}
