<?php

namespace App\Services;

use App\DTOs\Question\QuestionVersionDTO;
use App\DTOs\Test\TestVersionDTO;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;
use App\Repositories\Contracts\TestVersionRepositoryInterface;
use Illuminate\Support\Facades\Cache;
use Throwable;

readonly class DefinitionCacheService
{
    private const TTL_SECONDS = 3600;

    public function __construct(
        private TestVersionRepositoryInterface $testVersionRepository,
        private QuestionRevisionRepositoryInterface $questionRevisionRepository,
    ) {}

    public function getTestVersion(string $testVersionId): TestVersionDTO
    {
        try {
            $payload = Cache::remember($this->testVersionCacheKey($testVersionId), self::TTL_SECONDS, fn () => $this->loadTestVersionPayload($testVersionId));
        } catch (Throwable) {
            $payload = $this->loadTestVersionPayload($testVersionId);
        }

        return TestVersionDTO::fromArray($payload);
    }

    public function getQuestionVersion(string $questionVersionId): QuestionVersionDTO
    {
        try {
            $payload = Cache::remember($this->questionVersionCacheKey($questionVersionId), self::TTL_SECONDS, fn () => $this->loadQuestionVersionPayload($questionVersionId));
        } catch (Throwable) {
            $payload = $this->loadQuestionVersionPayload($questionVersionId);
        }

        return QuestionVersionDTO::fromArray($payload);
    }

    public function getPublishedQuestionVersion(string $questionId): QuestionVersionDTO
    {
        try {
            $payload = Cache::remember(
                $this->publishedQuestionVersionCacheKey($questionId),
                self::TTL_SECONDS,
                fn () => $this->loadPublishedQuestionVersionPayload($questionId),
            );
        } catch (Throwable) {
            $payload = $this->loadPublishedQuestionVersionPayload($questionId);
        }

        return QuestionVersionDTO::fromArray($payload);
    }

    public function warmTestVersion(string $testVersionId): void
    {
        $this->getTestVersion($testVersionId);
    }

    public function invalidateTest(string $testId): void
    {
        try {
            foreach ($this->testVersionRepository->publishedIdsByTest($testId) as $versionId) {
                Cache::forget($this->testVersionCacheKey($versionId));
            }
        } catch (Throwable) {
            // Cache unavailable: ignore, DB remains source of truth.
        }
    }

    public function invalidateQuestion(string $questionId): void
    {
        try {
            foreach ($this->questionRevisionRepository->publishedIdsByQuestion($questionId) as $revisionId) {
                Cache::forget($this->questionVersionCacheKey($revisionId));
            }
            Cache::forget($this->publishedQuestionVersionCacheKey($questionId));
        } catch (Throwable) {
            // Cache unavailable: ignore, DB remains source of truth.
        }
    }

    private function loadTestVersionPayload(string $testVersionId): array
    {
        $version = $this->testVersionRepository->findPublishedById($testVersionId);
        if (!$version) {
            ApiErrorService::throw('Published test version not found', 404);
        }

        return TestVersionDTO::fromArray([
            'id' => $version->id,
            'test_id' => $version->test_id,
            'version' => $version->version,
            'title' => $version->title,
            'description' => $version->description,
            'time_limit_sec' => $version->time_limit_sec,
            'items' => $version->items,
            'settings' => $version->settings,
            'themes' => $version->themes,
            'tags' => $version->tags,
            'max_score' => $version->max_score,
        ])->toArray();
    }

    private function loadQuestionVersionPayload(string $questionVersionId): array
    {
        $version = $this->questionRevisionRepository->findPublishedById($questionVersionId);
        if (!$version) {
            ApiErrorService::throw('Published question version not found', 404);
        }

        return QuestionVersionDTO::fromArray([
            'id' => $version->id,
            'question_id' => $version->question_id,
            'version' => $version->revision,
            'prompt' => $version->prompt,
            'type' => $version->type,
            'theme' => $version->theme,
            'tags' => $version->tags,
            'options' => $version->options,
            'correct_indices' => $version->correct_indices,
            'explanation' => $version->explanation,
        ])->toArray();
    }

    private function loadPublishedQuestionVersionPayload(string $questionId): array
    {
        $version = $this->questionRevisionRepository->findPublished($questionId);
        if (!$version) {
            ApiErrorService::throw('Published question version not found', 404);
        }

        return QuestionVersionDTO::fromArray([
            'id' => $version->id,
            'question_id' => $version->question_id,
            'version' => $version->revision,
            'prompt' => $version->prompt,
            'type' => $version->type,
            'theme' => $version->theme,
            'tags' => $version->tags,
            'options' => $version->options,
            'correct_indices' => $version->correct_indices,
            'explanation' => $version->explanation,
        ])->toArray();
    }

    private function testVersionCacheKey(string $id): string
    {
        return "testing:test_version:$id";
    }

    private function questionVersionCacheKey(string $id): string
    {
        return "testing:question_version:$id";
    }

    private function publishedQuestionVersionCacheKey(string $questionId): string
    {
        return "testing:question_published:$questionId";
    }
}
