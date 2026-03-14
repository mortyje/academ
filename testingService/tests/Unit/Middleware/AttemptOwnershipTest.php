<?php

namespace Tests\Unit\Middleware;

use App\Http\Middleware\AttemptOwnership;
use App\Models\Attempt;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use Illuminate\Http\Request;
use Mockery;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class AttemptOwnershipTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_student_can_access_only_own_attempt(): void
    {
        $repository = Mockery::mock(AttemptRepositoryInterface::class);
        $attempt = new Attempt(['user_id' => 'owner-1']);

        $repository->shouldReceive('find')->once()->with('attempt-1')->andReturn($attempt);

        $middleware = new AttemptOwnership($repository);
        $request = Request::create('/api/attempts/attempt-1', 'GET');
        $route = new class {
            public function parameter(string $key, mixed $default = null): mixed
            {
                return $key === 'aId' ? 'attempt-1' : $default;
            }
        };
        $request->setRouteResolver(fn() => $route);
        $request->attributes->set('role', 'student');
        $request->attributes->set('user_id', 'owner-1');

        $response = $middleware->handle($request, fn() => new Response('', 204));

        $this->assertSame(204, $response->getStatusCode());
    }

    public function test_student_gets_404_for_foreign_attempt(): void
    {
        $repository = Mockery::mock(AttemptRepositoryInterface::class);
        $attempt = new Attempt(['user_id' => 'owner-1']);

        $repository->shouldReceive('find')->once()->with('attempt-1')->andReturn($attempt);

        $middleware = new AttemptOwnership($repository);
        $request = Request::create('/api/attempts/attempt-1', 'GET');
        $route = new class {
            public function parameter(string $key, mixed $default = null): mixed
            {
                return $key === 'aId' ? 'attempt-1' : $default;
            }
        };
        $request->setRouteResolver(fn() => $route);
        $request->attributes->set('role', 'student');
        $request->attributes->set('user_id', 'other-user');

        $response = $middleware->handle($request, fn() => new Response('', 204));

        $this->assertSame(404, $response->getStatusCode());
    }
}
