<?php

namespace Tests\Unit\Services;

use App\Repositories\Contracts\AttemptRepositoryInterface;
use App\Repositories\Contracts\AttemptResultRepositoryInterface;
use App\Repositories\Contracts\ReviewTaskRepositoryInterface;
use App\Services\Events\OutboxService;
use App\Services\ReviewService;
use App\Services\TeacherGroupScopeService;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Mockery;
use PHPUnit\Framework\TestCase;

class ReviewServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function test_queue_supports_missing_group_filter_and_maps_statuses(): void
    {
        $reviewTaskRepository = Mockery::mock(ReviewTaskRepositoryInterface::class);
        $attemptResultRepository = Mockery::mock(AttemptResultRepositoryInterface::class);
        $attemptRepository = Mockery::mock(AttemptRepositoryInterface::class);
        $outboxService = Mockery::mock(OutboxService::class);
        $teacherGroupScopeService = Mockery::mock(TeacherGroupScopeService::class);

        $cursor = Mockery::mock();
        $cursor->shouldReceive('encode')->once()->andReturn('next-cursor');

        $paginator = Mockery::mock(CursorPaginator::class);
        $paginator->shouldReceive('items')->once()->andReturn([
            (object) [
                'id' => 'review-1',
                'attempt_id' => 'attempt-1',
                'item_id' => 'item-1',
                'status' => 'new',
                'claimed_by' => null,
            ],
            (object) [
                'id' => 'review-2',
                'attempt_id' => 'attempt-2',
                'item_id' => 'item-2',
                'status' => 'claimed',
                'claimed_by' => 'teacher-1',
            ],
        ]);
        $paginator->shouldReceive('nextCursor')->once()->andReturn($cursor);

        $reviewTaskRepository
            ->shouldReceive('cursorPaginateQueue')
            ->once()
            ->with(null, 'pending', 20, null, null)
            ->andReturn($paginator);

        $service = new ReviewService(
            $reviewTaskRepository,
            $attemptResultRepository,
            $attemptRepository,
            $outboxService,
            $teacherGroupScopeService,
        );

        $result = $service->queue(null, 'pending', null, 20, 'admin', 'admin-1', null);

        $this->assertSame('review-1', $result['data'][0]['review_task_id']);
        $this->assertSame('pending', $result['data'][0]['status']);
        $this->assertSame('claimed', $result['data'][1]['status']);
        $this->assertSame('next-cursor', $result['next_cursor']);
    }

    public function test_queue_applies_teacher_group_scope(): void
    {
        $reviewTaskRepository = Mockery::mock(ReviewTaskRepositoryInterface::class);
        $attemptResultRepository = Mockery::mock(AttemptResultRepositoryInterface::class);
        $attemptRepository = Mockery::mock(AttemptRepositoryInterface::class);
        $outboxService = Mockery::mock(OutboxService::class);
        $teacherGroupScopeService = Mockery::mock(TeacherGroupScopeService::class);

        $cursor = Mockery::mock();
        $cursor->shouldReceive('encode')->once()->andReturn('cursor-2');

        $paginator = Mockery::mock(CursorPaginator::class);
        $paginator->shouldReceive('items')->once()->andReturn([]);
        $paginator->shouldReceive('nextCursor')->once()->andReturn($cursor);

        $teacherGroupScopeService
            ->shouldReceive('resolveGroupIds')
            ->once()
            ->with('teacher-1', 'jwt-token')
            ->andReturn(['group-1', 'group-2']);

        $reviewTaskRepository
            ->shouldReceive('cursorPaginateQueue')
            ->once()
            ->with(null, 'active', 10, null, ['group-1', 'group-2'])
            ->andReturn($paginator);

        $service = new ReviewService(
            $reviewTaskRepository,
            $attemptResultRepository,
            $attemptRepository,
            $outboxService,
            $teacherGroupScopeService,
        );

        $result = $service->queue(null, 'active', null, 10, 'teacher', 'teacher-1', 'jwt-token');

        $this->assertSame([], $result['data']);
        $this->assertSame('cursor-2', $result['next_cursor']);
    }

    public function test_queue_returns_empty_when_teacher_requests_foreign_group(): void
    {
        $reviewTaskRepository = Mockery::mock(ReviewTaskRepositoryInterface::class);
        $attemptResultRepository = Mockery::mock(AttemptResultRepositoryInterface::class);
        $attemptRepository = Mockery::mock(AttemptRepositoryInterface::class);
        $outboxService = Mockery::mock(OutboxService::class);
        $teacherGroupScopeService = Mockery::mock(TeacherGroupScopeService::class);

        $teacherGroupScopeService
            ->shouldReceive('resolveGroupIds')
            ->once()
            ->with('teacher-1', 'jwt-token')
            ->andReturn(['group-1']);

        $reviewTaskRepository->shouldReceive('cursorPaginateQueue')->never();

        $service = new ReviewService(
            $reviewTaskRepository,
            $attemptResultRepository,
            $attemptRepository,
            $outboxService,
            $teacherGroupScopeService,
        );

        $result = $service->queue('group-2', 'pending', null, 20, 'teacher', 'teacher-1', 'jwt-token');

        $this->assertSame([], $result['data']);
        $this->assertNull($result['next_cursor']);
    }
}
