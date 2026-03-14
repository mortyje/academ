<?php

namespace App\Services;

use App\DTOs\Question\CreateQuestionDTO;
use App\DTOs\Question\UpdateQuestionDTO;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;
use App\Repositories\Contracts\TestRepositoryInterface;
use Illuminate\Support\Facades\DB;

readonly class QuestionService
{
    public function __construct(
        private QuestionRepositoryInterface $questionRepository,
        private QuestionRevisionRepositoryInterface $questionRevisionRepository,
        private TestRepositoryInterface $testRepository,
        private DefinitionCacheService $definitionCacheService,
    ) {}

    public function index(
        int $perPage = 15,
        array $filters = [],
        ?string $viewerRole = null,
        ?string $viewerId = null,
    )
    {
        return $this->questionRepository->paginate(
            $perPage,
            $filters,
            $this->resolveAuthorScope($viewerRole, $viewerId),
        );
    }

    public function show(string $questionId, ?string $viewerRole = null, ?string $viewerId = null): array
    {
        $question = $this->questionRepository->find(
            $questionId,
            $this->resolveAuthorScope($viewerRole, $viewerId),
        );
        if (!$question) {
            ApiErrorService::throw('Not found', 404);
        }

        $draft = $question->current_draft_revision_id
            ? $this->questionRevisionRepository->find($question->current_draft_revision_id)
            : null;
        $published = $question->current_published_revision_id
            ? $this->questionRevisionRepository->find($question->current_published_revision_id)
            : null;
        $active = $draft ?? $published;

        return [
            'question_id' => $question->id,
            'draft_revision_id' => $question->current_draft_revision_id,
            'published_revision_id' => $question->current_published_revision_id,
            'revision' => $published?->revision ?? ((int) ($question->published_revision ?? 0) ?: null),
            'status' => $question->status,
            'prompt' => $active?->prompt,
            'type' => $active?->type,
            'theme' => $active?->theme ?? 'general',
            'tags' => $active?->tags ?? [],
            'options' => $active?->options,
            'correct_indices' => $active?->correct_indices,
            'explanation' => $active?->explanation,
        ];
    }

    public function create(CreateQuestionDTO $dto, ?string $creatorId = null): array
    {
        $payload = ['status' => 'draft', 'published_revision' => 0];
        $normalizedCreatorId = $this->normalizeActorId($creatorId);
        if ($normalizedCreatorId !== null) {
            $payload['author_id'] = $normalizedCreatorId;
        }

        $question = $this->questionRepository->create($payload);
        $revision = $this->questionRevisionRepository->createDraft($question->id, [
            'prompt' => $dto->prompt,
            'type' => $dto->type,
            'theme' => $dto->theme,
            'tags' => $dto->tags,
            'options' => $dto->options,
            'correct_indices' => $dto->correctIndices,
            'explanation' => $dto->explanation,
        ]);

        $this->questionRepository->update($question->id, ['current_draft_revision_id' => $revision->id]);

        return ['question_id' => $question->id, 'draft_revision_id' => $revision->id, 'status' => 'draft'];
    }

    public function updateDraft(UpdateQuestionDTO $dto, ?string $viewerRole = null, ?string $viewerId = null): array
    {
        $question = $this->questionRepository->find(
            $dto->questionId,
            $this->resolveAuthorScope($viewerRole, $viewerId),
        );
        if (!$question) {
            ApiErrorService::throw('Not found', 404);
        }

        $currentDraft = $question->current_draft_revision_id
            ? $this->questionRevisionRepository->find($question->current_draft_revision_id)
            : null;

        $payload = [
            'prompt' => $dto->prompt ?? $currentDraft?->prompt,
            'type' => $currentDraft?->type,
            'theme' => $dto->theme ?? $currentDraft?->theme ?? 'general',
            'tags' => $dto->tags ?? $currentDraft?->tags ?? [],
            'options' => $dto->options ?? $currentDraft?->options,
            'correct_indices' => $dto->correctIndices ?? $currentDraft?->correct_indices,
            'explanation' => $dto->explanation ?? $currentDraft?->explanation,
        ];

        $revision = $this->questionRevisionRepository->createDraft($question->id, $payload);
        $this->questionRepository->update($question->id, ['current_draft_revision_id' => $revision->id, 'status' => 'draft']);

        return ['question_id' => $question->id, 'draft_revision_id' => $revision->id, 'status' => 'draft'];
    }

    public function publish(string $questionId, ?string $viewerRole = null, ?string $viewerId = null): array
    {
        return DB::transaction(function () use ($questionId, $viewerRole, $viewerId) {
            $question = $this->questionRepository->find(
                $questionId,
                $this->resolveAuthorScope($viewerRole, $viewerId),
            );
            if (!$question) {
                ApiErrorService::throw('Not found', 404);
            }

            if ($question->current_published_revision_id && $question->current_draft_revision_id === $question->current_published_revision_id) {
                $published = $this->questionRevisionRepository->find($question->current_published_revision_id);

                return [
                    'question_id' => $question->id,
                    'published_revision_id' => $published->id,
                    'revision' => $published->revision,
                    'status' => 'published',
                ];
            }

            $draft = $question->current_draft_revision_id
                ? $this->questionRevisionRepository->find($question->current_draft_revision_id)
                : null;
            if (!$draft) {
                ApiErrorService::throw('No draft revision to publish', 409);
            }

            $nextRevision = (int) ($question->published_revision ?? 0) + 1;
            $this->definitionCacheService->invalidateQuestion($question->id);

            $published = $this->questionRevisionRepository->createPublished(
                $question->id,
                $nextRevision,
                $draft->only(['prompt', 'type', 'theme', 'tags', 'options', 'correct_indices', 'explanation']),
            );

            $this->questionRepository->update($question->id, [
                'status' => 'published',
                'published_revision' => $nextRevision,
                'current_published_revision_id' => $published->id,
                'current_draft_revision_id' => $published->id,
            ]);

            return [
                'question_id' => $question->id,
                'published_revision_id' => $published->id,
                'revision' => $nextRevision,
                'status' => 'published',
            ];
        }, 3);
    }

    public function delete(string $questionId, ?string $viewerRole = null, ?string $viewerId = null): void
    {
        DB::transaction(function () use ($questionId, $viewerRole, $viewerId): void {
            $question = $this->questionRepository->find(
                $questionId,
                $this->resolveAuthorScope($viewerRole, $viewerId),
            );
            if (!$question) {
                ApiErrorService::throw('Not found', 404);
            }

            if ($this->testRepository->existsPublishedUsingQuestion($questionId)) {
                ApiErrorService::throw('Question is used in published tests', 409);
            }

            $this->definitionCacheService->invalidateQuestion($question->id);

            $deleted = $this->questionRepository->delete($question->id);
            if (!$deleted) {
                ApiErrorService::throw('Not found', 404);
            }
        }, 3);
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
        if (!is_string($actorId)) {
            return null;
        }

        $normalized = trim($actorId);

        return $normalized !== '' ? $normalized : null;
    }
}
