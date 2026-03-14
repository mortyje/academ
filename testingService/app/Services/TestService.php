<?php

namespace App\Services;

use App\DTOs\Attempt\StartAttemptDTO;
use App\DTOs\Test\CreateTestDTO;
use App\DTOs\Test\UpdateTestDTO;
use App\Models\CourseLessonProjection;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;
use App\Repositories\Contracts\TestRepositoryInterface;
use App\Repositories\Contracts\TestVersionRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

readonly class TestService
{
    public function __construct(
        private TestRepositoryInterface $testRepository,
        private TestVersionRepositoryInterface $testVersionRepository,
        private QuestionRepositoryInterface $questionRepository,
        private QuestionRevisionRepositoryInterface $questionRevisionRepository,
        private DefinitionCacheService $definitionCacheService,
        private StudentTestAccessService $studentTestAccessService,
    ) {}

    public function index(
        int $perPage = 15,
        array $filters = [],
        ?string $viewerRole = null,
        ?string $viewerId = null,
    ) {
        return $this->testRepository->paginate(
            $perPage,
            $filters,
            $this->resolveAuthorScope($viewerRole, $viewerId),
        );
    }

    public function show(string $testId, ?string $viewerRole = null, ?string $viewerId = null): array
    {
        $test = $this->testRepository->find(
            $testId,
            $this->resolveAuthorScope($viewerRole, $viewerId),
        );
        if (! $test) {
            ApiErrorService::throw('Not found', 404);
        }

        $draft = $test->current_draft_version_id
            ? $this->testVersionRepository->find($test->current_draft_version_id)
            : null;
        $published = $test->current_published_version_id
            ? $this->testVersionRepository->find($test->current_published_version_id)
            : null;
        $active = $draft ?? $published;

        return [
            'test_id' => $test->id,
            'draft_version_id' => $test->current_draft_version_id,
            'published_version_id' => $test->current_published_version_id,
            'version' => $published?->version ?? ((int) ($test->published_version ?? 0) ?: null),
            'max_score' => $active?->max_score,
            'status' => $test->status,
            'title' => $active?->title,
            'description' => $active?->description,
            'time_limit_sec' => $active?->time_limit_sec,
            'items' => $active?->items,
            'settings' => $active?->settings,
            'themes' => $active?->themes ?? [],
            'tags' => $active?->tags ?? [],
        ];
    }

    public function showStudentSummary(StartAttemptDTO $dto): array
    {
        $this->studentTestAccessService->assertCanAccess($dto);

        $test = $this->testRepository->find($dto->testId);
        if (! $test || ! $test->current_published_version_id) {
            ApiErrorService::throw('Not found', 404);
        }

        $published = $this->definitionCacheService->getTestVersion($test->current_published_version_id);
        $items = is_array($published->items) ? $published->items : [];

        return [
            'test_id' => $test->id,
            'draft_version_id' => null,
            'published_version_id' => $published->id,
            'version' => $published->version,
            'max_score' => $published->maxScore,
            'status' => 'published',
            'title' => $published->title,
            'description' => $published->description,
            'time_limit_sec' => $published->timeLimitSec,
            'questions_count' => count($items),
            'themes' => $published->themes ?? [],
            'tags' => $published->tags ?? [],
        ];
    }

    public function create(CreateTestDTO $dto, ?string $creatorId = null, ?string $creatorRole = null): array
    {
        $questionAuthorScopeId = $this->resolveAuthorScope($creatorRole, $creatorId);
        $themes = $this->collectThemesFromItems($dto->items, $questionAuthorScopeId);
        $payload = ['status' => 'draft', 'published_version' => 0];
        $normalizedCreatorId = $this->normalizeActorId($creatorId);
        if ($normalizedCreatorId !== null) {
            $payload['author_id'] = $normalizedCreatorId;
        }

        $test = $this->testRepository->create($payload);
        $version = $this->testVersionRepository->createDraft($test->id, [
            'title' => $dto->title,
            'description' => $dto->description,
            'time_limit_sec' => $dto->timeLimitSec,
            'items' => $dto->items,
            'settings' => $dto->settings,
            'themes' => $themes,
            'tags' => $dto->tags,
            'max_score' => collect($dto->items)->sum('weight'),
        ]);
        $this->testRepository->update($test->id, ['current_draft_version_id' => $version->id]);

        return ['test_id' => $test->id, 'draft_version_id' => $version->id, 'status' => 'draft'];
    }

    public function updateDraft(UpdateTestDTO $dto, ?string $viewerRole = null, ?string $viewerId = null): array
    {
        $authorScopeId = $this->resolveAuthorScope($viewerRole, $viewerId);
        $test = $this->testRepository->find(
            $dto->testId,
            $authorScopeId,
        );
        if (! $test) {
            ApiErrorService::throw('Not found', 404);
        }

        $current = $test->current_draft_version_id
            ? $this->testVersionRepository->find($test->current_draft_version_id)
            : null;
        $items = $dto->items ?? $current?->items ?? [];
        $themes = $this->collectThemesFromItems($items, $authorScopeId);
        $tags = $dto->tags ?? $current?->tags ?? [];

        $version = $this->testVersionRepository->createDraft($test->id, [
            'title' => $dto->title ?? $current?->title,
            'description' => $dto->description ?? $current?->description,
            'time_limit_sec' => $dto->timeLimitSec ?? $current?->time_limit_sec,
            'items' => $items,
            'settings' => $dto->settings ?? $current?->settings,
            'themes' => $themes,
            'tags' => $tags,
            'max_score' => collect($items)->sum('weight'),
        ]);
        $this->testRepository->update($test->id, ['current_draft_version_id' => $version->id, 'status' => 'draft']);

        return ['test_id' => $test->id, 'draft_version_id' => $version->id, 'status' => 'draft'];
    }

    public function publish(string $testId, ?string $viewerRole = null, ?string $viewerId = null): array
    {
        return DB::transaction(function () use ($testId, $viewerRole, $viewerId) {
            $test = $this->testRepository->find(
                $testId,
                $this->resolveAuthorScope($viewerRole, $viewerId),
            );
            if (! $test) {
                ApiErrorService::throw('Not found', 404);
            }

            if ($test->current_published_version_id && $test->current_published_version_id === $test->current_draft_version_id) {
                $published = $this->testVersionRepository->find($test->current_published_version_id);

                return [
                    'test_id' => $test->id,
                    'published_version_id' => $published->id,
                    'version' => $published->version,
                    'max_score' => $published->max_score,
                    'status' => 'published',
                ];
            }

            $draft = $test->current_draft_version_id
                ? $this->testVersionRepository->find($test->current_draft_version_id)
                : null;
            if (! $draft) {
                ApiErrorService::throw('No draft version to publish', 409);
            }

            $nextVersion = (int) ($test->published_version ?? 0) + 1;
            $this->definitionCacheService->invalidateTest($test->id);

            $published = $this->testVersionRepository->createPublished(
                $test->id,
                $nextVersion,
                $draft->only(['title', 'description', 'time_limit_sec', 'items', 'settings', 'themes', 'tags', 'max_score']),
            );

            $this->testRepository->update($test->id, [
                'status' => 'published',
                'published_version' => $nextVersion,
                'current_published_version_id' => $published->id,
                'current_draft_version_id' => $published->id,
            ]);

            $this->definitionCacheService->warmTestVersion($published->id);

            return [
                'test_id' => $test->id,
                'published_version_id' => $published->id,
                'version' => $nextVersion,
                'max_score' => $published->max_score,
                'status' => 'published',
            ];
        }, 3);
    }

    public function delete(string $testId, ?string $viewerRole = null, ?string $viewerId = null): void
    {
        DB::transaction(function () use ($testId, $viewerRole, $viewerId): void {
            $test = $this->testRepository->find(
                $testId,
                $this->resolveAuthorScope($viewerRole, $viewerId),
            );
            if (! $test) {
                ApiErrorService::throw('Not found', 404);
            }

            $isAssignedToActiveLesson = CourseLessonProjection::query()
                ->where('test_id', $testId)
                ->where('is_active', true)
                ->exists();
            if ($isAssignedToActiveLesson) {
                ApiErrorService::throw('Test is assigned to active lessons', 409);
            }

            $this->definitionCacheService->invalidateTest($test->id);

            try {
                $deleted = $this->testRepository->delete($test->id);
            } catch (QueryException) {
                ApiErrorService::throw('Test has attempts and cannot be deleted', 409);
            }

            if (! $deleted) {
                ApiErrorService::throw('Not found', 404);
            }
        }, 3);
    }

    private function collectThemesFromItems(array $items, ?string $questionAuthorScopeId = null): array
    {
        $themes = [];

        foreach ($items as $item) {
            $questionId = is_string($item['question_id'] ?? null) ? trim($item['question_id']) : '';
            if ($questionId === '') {
                continue;
            }

            $themes[] = $this->resolveQuestionTheme($questionId, $questionAuthorScopeId);
        }

        return array_values(array_unique($themes));
    }

    private function resolveQuestionTheme(string $questionId, ?string $questionAuthorScopeId = null): string
    {
        $question = $this->questionRepository->find($questionId, $questionAuthorScopeId);
        if (! $question) {
            if ($questionAuthorScopeId !== null) {
                ApiErrorService::throw('Validation failed', 422, [
                    'items' => ["Question {$questionId} is unavailable for this teacher."],
                ]);
            }

            return 'general';
        }

        $activeRevisionId = $question->current_draft_revision_id ?: $question->current_published_revision_id;
        if (! is_string($activeRevisionId) || trim($activeRevisionId) === '') {
            return 'general';
        }

        $revision = $this->questionRevisionRepository->find($activeRevisionId);
        if (! $revision) {
            return 'general';
        }

        return $this->normalizeTheme($revision->theme);
    }

    private function normalizeTheme(mixed $theme): string
    {
        if (! is_string($theme)) {
            return 'general';
        }

        $normalized = mb_strtolower(trim($theme));

        return $normalized !== '' ? $normalized : 'general';
    }

    private function resolveAuthorScope(?string $viewerRole, ?string $viewerId): ?string
    {
        if ($viewerRole !== 'teacher') {
            return null;
        }

        $normalizedViewerId = $this->normalizeActorId($viewerId);
        if ($normalizedViewerId === null) {
            ApiErrorService::throw('Unauthorized', 401);
        }

        return $normalizedViewerId;
    }

    private function normalizeActorId(?string $actorId): ?string
    {
        if (! is_string($actorId)) {
            return null;
        }

        $normalized = trim($actorId);

        return $normalized !== '' ? $normalized : null;
    }
}
