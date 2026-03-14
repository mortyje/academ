<?php

namespace App\Services;

use App\DTOs\Attempt\PutAnswersDTO;
use App\DTOs\Attempt\StartAttemptDTO;
use App\Models\CourseLessonProjection;
use App\Repositories\Contracts\AnswerRepositoryInterface;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use App\Repositories\Contracts\AttemptResultRepositoryInterface;
use App\Repositories\Contracts\ReviewTaskRepositoryInterface;
use App\Repositories\Contracts\TestRepositoryInterface;
use App\Services\Events\AttemptCompletedEventPayloadFactory;
use App\Services\Events\OutboxService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

readonly class AttemptService
{
    public function __construct(
        private AttemptRepositoryInterface $attemptRepository,
        private TestRepositoryInterface $testRepository,
        private DefinitionCacheService $definitionCacheService,
        private StudentTestAccessService $studentTestAccessService,
        private SnapshotBuilderService $snapshotBuilderService,
        private AttemptSnapshotShuffleService $attemptSnapshotShuffleService,
        private AnswerRepositoryInterface $answerRepository,
        private AttemptResultRepositoryInterface $attemptResultRepository,
        private ReviewTaskRepositoryInterface $reviewTaskRepository,
        private OutboxService $outboxService,
    ) {}

    public function list(array $filters, ?string $cursor, int $perPage = 20): array
    {
        $attempts = $this->attemptRepository->cursorPaginateByFilters($filters, $perPage, $cursor);

        return [
            'data' => collect($attempts->items())->map(fn ($attempt) => [
                'attempt_id' => $attempt->id,
                'user_id' => $attempt->user_id,
                'status' => $attempt->status,
                'total_score' => $attempt->score_total,
                'max_score' => $attempt->max_score,
                'submitted_at' => optional($attempt->submitted_at)->toIso8601String(),
            ])->all(),
            'next_cursor' => optional($attempts->nextCursor())->encode(),
        ];
    }

    public function start(StartAttemptDTO $dto): array
    {
        return DB::transaction(function () use ($dto) {
            $projection = $this->studentTestAccessService->assertCanAccess($dto);

            $existing = $this->attemptRepository->findLatestByContextForUpdate($dto->contextKey());
            if ($existing) {
                if ($existing->status === 'in_progress') {
                    $this->autoSubmitIfExpired($existing);
                    $existing->refresh();
                }

                $snapshotItems = $this->hydrateAttemptSnapshot($existing);

                return [$this->presentAttempt($existing, $snapshotItems), 200];
            }

            $test = $this->testRepository->find($dto->testId);
            if (! $test || ! $test->current_published_version_id) {
                ApiErrorService::throw('Test not found or not published', 404);
            }

            $published = $this->definitionCacheService->getTestVersion($test->current_published_version_id);
            $snapshotItems = $this->snapshotBuilderService->buildForTestVersion($published->id);
            $snapshotItems = $this->attemptSnapshotShuffleService->apply(
                $snapshotItems,
                is_array($published->settings) ? $published->settings : [],
                $dto->contextKey().'|'.$published->id,
            );

            try {
                $attempt = $this->attemptRepository->create([
                    'user_id' => $dto->userId,
                    'lesson_id' => $dto->lessonId,
                    'group_id' => $dto->groupId,
                    'test_id' => $dto->testId,
                    'test_version_id' => $published->id,
                    'version' => $published->version,
                    'context_key' => $dto->contextKey(),
                    'status' => 'in_progress',
                    'started_at' => now(),
                    'expires_at' => now()->addSeconds((int) ($published->timeLimitSec ?? 3600)),
                    'max_score' => $published->maxScore,
                    'snapshot_items' => $snapshotItems,
                ]);
            } catch (QueryException $exception) {
                $existing = $this->attemptRepository->findLatestByContextForUpdate($dto->contextKey());
                if ($existing) {
                    if ($existing->status === 'in_progress') {
                        $this->autoSubmitIfExpired($existing);
                        $existing->refresh();
                    }
                    $existingSnapshotItems = $this->hydrateAttemptSnapshot($existing);

                    return [$this->presentAttempt($existing, $existingSnapshotItems), 200];
                }

                throw $exception;
            }

            return [$this->presentAttempt($attempt, $snapshotItems), 201];
        }, 3);
    }

    public function show(string $attemptId): array
    {
        $attempt = $this->attemptRepository->find($attemptId);
        if (! $attempt) {
            ApiErrorService::throw('Not found', 404);
        }

        $this->autoSubmitIfExpired($attempt);
        $attempt->refresh();
        $snapshotItems = $this->hydrateAttemptSnapshot($attempt);

        return $this->presentAttempt($attempt, $snapshotItems);
    }

    public function putAnswers(PutAnswersDTO $dto): array
    {
        $attempt = $this->attemptRepository->find($dto->attemptId);
        if (! $attempt) {
            ApiErrorService::throw('Not found', 404);
        }

        $this->autoSubmitIfExpired($attempt);
        $attempt->refresh();

        if ($attempt->status !== 'in_progress') {
            ApiErrorService::throw('Attempt already submitted', 422);
        }

        $snapshotItems = $this->hydrateAttemptSnapshot($attempt);
        $validItemIds = collect($snapshotItems)->pluck('item_id')->all();
        foreach ($dto->answers as $answer) {
            if (! in_array($answer['item_id'], $validItemIds, true)) {
                ApiErrorService::throw('Validation failed', 422, ['answers' => ['item_id not from attempt snapshot']]);
            }
        }

        $this->answerRepository->upsertByAttempt($attempt->id, $dto->answers);

        return ['ok' => true];
    }

    public function submit(string $attemptId): array
    {
        return DB::transaction(function () use ($attemptId) {
            $attempt = $this->attemptRepository->findForUpdate($attemptId);
            if (! $attempt) {
                ApiErrorService::throw('Not found', 404);
            }

            if (in_array($attempt->status, ['completed', 'needs_review'], true)) {
                return $this->submitResponse($attempt);
            }

            if ($attempt->status !== 'in_progress') {
                ApiErrorService::throw('Attempt status conflict', 409);
            }

            $snapshotItems = $this->hydrateAttemptSnapshot($attempt);
            $answers = $this->answerRepository->findByAttempt($attemptId)?->answers ?? [];
            $answerMap = collect($answers)->keyBy('item_id');
            $rows = [];
            $scoreAuto = 0.0;
            $scoreTotal = 0.0;
            $needsReview = 0;

            foreach ($snapshotItems as $item) {
                $answer = $answerMap->get($item['item_id']);
                $selected = $this->normalizeOptionIds($answer['selected_option_ids'] ?? []);
                $correct = $this->normalizeOptionIds($item['correct_option_ids'] ?? []);
                $isEssay = ($item['type'] ?? null) === 'essay';
                $isCorrect = ! $isEssay && $this->optionSetsAreEqual($selected, $correct);
                $score = $isEssay ? 0.0 : ($isCorrect ? (float) $item['weight'] : 0.0);
                $status = $isEssay ? 'needs_review' : 'auto_graded';

                if ($isEssay) {
                    $needsReview++;
                    $this->reviewTaskRepository->create([
                        'attempt_id' => $attempt->id,
                        'item_id' => $item['item_id'],
                        'group_id' => $attempt->group_id,
                        'status' => 'new',
                    ]);
                }

                $scoreAuto += $score;
                $scoreTotal += $score;

                $rows[] = [
                    'item_id' => $item['item_id'],
                    'weight' => $item['weight'],
                    'selected_option_ids' => $selected,
                    'correct_option_ids' => $correct,
                    'is_correct' => $isEssay ? null : $isCorrect,
                    'score_awarded' => $score,
                    'max_score' => $item['weight'],
                    'status' => $status,
                    'answer_text' => $answer['answer_text'] ?? null,
                ];
            }

            $this->attemptResultRepository->replaceForAttempt($attempt->id, $rows);

            $attempt = $this->attemptRepository->update($attempt->id, [
                'status' => $needsReview > 0 ? 'needs_review' : 'completed',
                'submitted_at' => now(),
                'score_auto' => $scoreAuto,
                'score_total' => $scoreTotal,
                'needs_review_count' => $needsReview,
            ]);

            if ($attempt?->status === 'completed') {
                $this->enqueueAttemptCompletedEvent($attempt->toArray());
            }

            return $this->submitResponse($attempt);
        }, 3);
    }

    public function result(string $attemptId): array
    {
        $attempt = $this->attemptRepository->find($attemptId);
        if (! $attempt) {
            ApiErrorService::throw('Not found', 404);
        }

        $this->autoSubmitIfExpired($attempt);
        $attempt->refresh();

        return [
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'score_total' => $attempt->score_total,
            'max_score' => $attempt->max_score,
            'items' => $this->attemptResultRepository->forAttempt($attemptId),
        ];
    }

    public function submitExpiredAttempts(int $limit = 100): int
    {
        $expiredAttempts = $this->attemptRepository->findExpiredInProgress($limit);

        foreach ($expiredAttempts as $attempt) {
            $this->submit($attempt->id);
        }

        return count($expiredAttempts);
    }

    private function autoSubmitIfExpired($attempt): void
    {
        if ($attempt->status === 'in_progress' && $attempt->expires_at && $attempt->expires_at->isPast()) {
            $this->submit($attempt->id);
        }
    }

    private function submitResponse($attempt): array
    {
        return [
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'score_auto' => $attempt->score_auto,
            'score_total' => $attempt->score_total,
            'max_score' => $attempt->max_score,
            'needs_review_count' => $attempt->needs_review_count,
        ];
    }

    private function presentAttempt($attempt, ?array $snapshotItems = null): array
    {
        $safeSnapshotItems = $this->sanitizeSnapshotItemsForResponse($snapshotItems ?? ($attempt->snapshot_items ?? []));
        $answers = $this->answerRepository->findByAttempt($attempt->id)?->answers ?? [];

        return [
            'attempt_id' => $attempt->id,
            'status' => $attempt->status,
            'started_at' => optional($attempt->started_at)->toIso8601String(),
            'expires_at' => optional($attempt->expires_at)->toIso8601String(),
            'test' => [
                'test_id' => $attempt->test_id,
                'test_version_id' => $attempt->test_version_id,
                'version' => $attempt->version,
            ],
            'snapshot_items' => $safeSnapshotItems,
            'answers' => $answers,
        ];
    }

    private function hydrateAttemptSnapshot($attempt): array
    {
        $currentSnapshot = is_array($attempt->snapshot_items) ? $attempt->snapshot_items : [];
        $hydratedSnapshot = $this->snapshotBuilderService->hydrate(
            $currentSnapshot,
            is_string($attempt->test_version_id) ? $attempt->test_version_id : null,
        );

        if ($hydratedSnapshot !== $currentSnapshot) {
            $updated = $this->attemptRepository->update($attempt->id, ['snapshot_items' => $hydratedSnapshot]);
            if ($updated) {
                $attempt->snapshot_items = $updated->snapshot_items;
            } else {
                $attempt->snapshot_items = $hydratedSnapshot;
            }
        }

        return is_array($attempt->snapshot_items) ? $attempt->snapshot_items : $hydratedSnapshot;
    }

    private function sanitizeSnapshotItemsForResponse(array $snapshotItems): array
    {
        return array_values(array_map(function ($item) {
            if (! is_array($item)) {
                return [];
            }

            unset($item['correct_option_ids']);

            return $item;
        }, $snapshotItems));
    }

    private function enqueueAttemptCompletedEvent(array $attempt): void
    {
        $courseId = (string) (CourseLessonProjection::query()->where('lesson_id', $attempt['lesson_id'])->value('course_id') ?? '');
        $payload = AttemptCompletedEventPayloadFactory::make($attempt, $courseId);
        $this->outboxService->push('testing.attempt.completed', $payload);
    }

    private function optionSetsAreEqual(array $selected, array $correct): bool
    {
        $normalize = static function (array $optionIds): array {
            $normalized = array_values(array_unique(array_map(static fn ($id): string => (string) $id, $optionIds)));
            sort($normalized);

            return $normalized;
        };

        return $normalize($selected) === $normalize($correct);
    }

    private function normalizeOptionIds($rawOptionIds): array
    {
        if (! is_array($rawOptionIds)) {
            return [];
        }

        return array_values(array_map(static fn ($id): string => (string) $id, $rawOptionIds));
    }
}
