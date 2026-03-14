<?php

namespace App\Services;

use App\DTOs\Review\ClaimReviewTaskDTO;
use App\DTOs\Review\GradeReviewTaskDTO;
use App\DTOs\Review\ReleaseReviewTaskDTO;
use App\Models\CourseLessonProjection;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use App\Repositories\Contracts\AttemptResultRepositoryInterface;
use App\Repositories\Contracts\ReviewTaskRepositoryInterface;
use App\Services\Events\AttemptCompletedEventPayloadFactory;
use App\Services\Events\OutboxService;
use Illuminate\Support\Facades\DB;

readonly class ReviewService
{
    public function __construct(
        private ReviewTaskRepositoryInterface $reviewTaskRepository,
        private AttemptResultRepositoryInterface $attemptResultRepository,
        private AttemptRepositoryInterface $attemptRepository,
        private OutboxService $outboxService,
        private TeacherGroupScopeService $teacherGroupScopeService,
    ) {}

    public function queue(
        ?string $groupId,
        ?string $status,
        ?string $cursor,
        int $perPage = 20,
        ?string $viewerRole = null,
        ?string $viewerId = null,
        ?string $jwtToken = null,
    ): array
    {
        $groupScopeIds = null;
        $normalizedGroupId = $this->normalizeNullableString($groupId);

        if ($viewerRole === 'teacher') {
            $groupScopeIds = $this->teacherGroupScopeService->resolveGroupIds((string) $viewerId, $jwtToken);
            if ($groupScopeIds === []) {
                return [
                    'data' => [],
                    'next_cursor' => null,
                ];
            }

            if ($normalizedGroupId !== null && !in_array($normalizedGroupId, $groupScopeIds, true)) {
                return [
                    'data' => [],
                    'next_cursor' => null,
                ];
            }
        }

        $tasks = $this->reviewTaskRepository->cursorPaginateQueue(
            $normalizedGroupId,
            $status,
            $perPage,
            $cursor,
            $groupScopeIds,
        );

        return [
            'data' => collect($tasks->items())->map(fn ($task) => [
                'review_task_id' => $task->id,
                'attempt_id' => $task->attempt_id,
                'question_id' => $task->item_id,
                'item_id' => $task->item_id,
                'status' => $task->status === 'new' ? 'pending' : $task->status,
                'claimed_by' => $task->claimed_by,
            ])->all(),
            'next_cursor' => optional($tasks->nextCursor())->encode(),
        ];
    }

    private function normalizeNullableString($value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $normalized = trim($value);

        return $normalized !== '' ? $normalized : null;
    }

    public function claim(ClaimReviewTaskDTO $dto): array
    {
        return DB::transaction(function () use ($dto) {
            $task = $this->reviewTaskRepository->findForUpdate($dto->taskId);
            if (!$task) {
                ApiErrorService::throw('Not found', 404);
            }

            if ($task->status !== 'new') {
                ApiErrorService::throw('Task already claimed', 409);
            }

            if ($task->claimed_by && $task->claimed_by !== $dto->teacherId) {
                ApiErrorService::throw('Task already claimed', 409);
            }

            $task = $this->reviewTaskRepository->update($dto->taskId, ['claimed_by' => $dto->teacherId, 'status' => 'claimed']);

            return $task->toArray();
        }, 3);
    }

    public function release(ReleaseReviewTaskDTO $dto): array
    {
        return DB::transaction(function () use ($dto) {
            $task = $this->reviewTaskRepository->findForUpdate($dto->taskId);
            if (!$task) {
                ApiErrorService::throw('Not found', 404);
            }

            if ($task->status === 'graded') {
                ApiErrorService::throw('Task already graded', 409);
            }

            if ($task->status === 'new') {
                return $task->toArray();
            }

            if ($task->claimed_by !== $dto->teacherId) {
                ApiErrorService::throw('Forbidden', 403);
            }

            $task = $this->reviewTaskRepository->update($dto->taskId, [
                'claimed_by' => null,
                'status' => 'new',
            ]);

            if (!$task) {
                ApiErrorService::throw('Not found', 404);
            }

            return $task->toArray();
        }, 3);
    }

    public function grade(GradeReviewTaskDTO $dto): array
    {
        return DB::transaction(function () use ($dto) {
            $task = $this->reviewTaskRepository->findForUpdate($dto->taskId);
            if (!$task) {
                ApiErrorService::throw('Not found', 404);
            }

            $resultItem = $this->attemptResultRepository->findByAttemptAndItem($task->attempt_id, $task->item_id);
            if (!$resultItem) {
                ApiErrorService::throw('Result item not found', 404);
            }

            if ($dto->scoreAwarded > (float) $resultItem['max_score']) {
                ApiErrorService::throw('Validation failed', 422, ['score_awarded' => ['Score exceeds max weight.']]);
            }

            if ($task->status === 'graded' && (float) $resultItem['score_awarded'] === $dto->scoreAwarded) {
                return ['attempt_id' => $task->attempt_id, 'item_id' => $task->item_id, 'status' => 'graded'];
            }

            $this->attemptResultRepository->updateByAttemptAndItem($task->attempt_id, $task->item_id, [
                'score_awarded' => $dto->scoreAwarded,
                'comment' => is_string($dto->comment) && trim($dto->comment) !== '' ? $dto->comment : null,
                'status' => 'graded',
            ]);
            $this->reviewTaskRepository->update($task->id, ['status' => 'graded', 'graded_at' => now()]);

            $remaining = $this->reviewTaskRepository->pendingCountForAttempt($task->attempt_id);
            $attempt = $this->attemptRepository->findForUpdate($task->attempt_id);
            $sum = collect($this->attemptResultRepository->forAttempt($task->attempt_id))->sum('score_awarded');
            $updatedAttempt = $this->attemptRepository->update($task->attempt_id, [
                'score_total' => $sum,
                'status' => $remaining > 0 ? 'needs_review' : 'completed',
            ]);

            if ($updatedAttempt?->status === 'completed') {
                $courseId = (string) (CourseLessonProjection::query()->where('lesson_id', $updatedAttempt->lesson_id)->value('course_id') ?? '');
                $payload = AttemptCompletedEventPayloadFactory::make($updatedAttempt->toArray(), $courseId);
                $this->outboxService->push('testing.attempt.completed', $payload);
            }

            return ['attempt_id' => $attempt->id, 'item_id' => $task->item_id, 'status' => 'graded'];
        }, 3);
    }
}
