<?php

namespace Tests\Unit\Services;

use App\DTOs\Question\CreateQuestionDTO;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;
use App\Repositories\Contracts\TestRepositoryInterface;
use App\Repositories\Contracts\TestVersionRepositoryInterface;
use App\Services\DefinitionCacheService;
use App\Services\QuestionService;
use Mockery;
use PHPUnit\Framework\TestCase;

class QuestionServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function test_show_returns_draft_content_for_prefill(): void
    {
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $revisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );

        $question = new Question([
            'status' => 'draft',
            'current_draft_revision_id' => 'rev-1',
            'current_published_revision_id' => null,
            'published_revision' => 0,
        ]);
        $question->id = 'question-1';

        $draft = new QuestionRevision([
            'prompt' => 'What is 2 + 2?',
            'type' => 'single_choice',
            'theme' => 'algebra',
            'tags' => ['basics', 'equations'],
            'options' => [['text' => '3'], ['text' => '4']],
            'correct_indices' => [1],
            'explanation' => 'Basic arithmetic',
        ]);

        $questionRepository->shouldReceive('find')->once()->with('question-1', null)->andReturn($question);
        $revisionRepository->shouldReceive('find')->once()->with('rev-1')->andReturn($draft);

        $service = new QuestionService($questionRepository, $revisionRepository, $testRepository, $cacheService);
        $payload = $service->show('question-1');

        $this->assertSame('question-1', $payload['question_id']);
        $this->assertSame('rev-1', $payload['draft_revision_id']);
        $this->assertSame('draft', $payload['status']);
        $this->assertSame('What is 2 + 2?', $payload['prompt']);
        $this->assertSame('single_choice', $payload['type']);
        $this->assertSame('algebra', $payload['theme']);
        $this->assertSame(['basics', 'equations'], $payload['tags']);
        $this->assertSame([['text' => '3'], ['text' => '4']], $payload['options']);
        $this->assertSame([1], $payload['correct_indices']);
    }

    public function test_index_scopes_paginate_for_teacher(): void
    {
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $revisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );

        $filters = ['search' => 'algebra'];
        $expected = (object) ['total' => 1];

        $questionRepository
            ->shouldReceive('paginate')
            ->once()
            ->with(20, $filters, 'teacher-42')
            ->andReturn($expected);

        $service = new QuestionService($questionRepository, $revisionRepository, $testRepository, $cacheService);
        $result = $service->index(20, $filters, 'teacher', 'teacher-42');

        $this->assertSame($expected, $result);
    }

    public function test_show_scopes_find_for_teacher(): void
    {
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $revisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );

        $question = new Question([
            'status' => 'draft',
            'current_draft_revision_id' => null,
            'current_published_revision_id' => null,
            'published_revision' => 0,
        ]);
        $question->id = 'question-1';

        $questionRepository
            ->shouldReceive('find')
            ->once()
            ->with('question-1', 'teacher-42')
            ->andReturn($question);
        $revisionRepository->shouldReceive('find')->never();

        $service = new QuestionService($questionRepository, $revisionRepository, $testRepository, $cacheService);
        $payload = $service->show('question-1', 'teacher', 'teacher-42');

        $this->assertSame('question-1', $payload['question_id']);
        $this->assertSame('general', $payload['theme']);
        $this->assertSame([], $payload['tags']);
    }

    public function test_create_persists_author_id_when_creator_is_provided(): void
    {
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $revisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );

        $question = new Question(['status' => 'draft']);
        $question->id = 'question-9';

        $draft = new QuestionRevision(['id' => 'rev-9']);
        $draft->id = 'rev-9';

        $questionRepository
            ->shouldReceive('create')
            ->once()
            ->with([
                'status' => 'draft',
                'published_revision' => 0,
                'author_id' => 'teacher-42',
            ])
            ->andReturn($question);
        $revisionRepository
            ->shouldReceive('createDraft')
            ->once()
            ->with(
                'question-9',
                Mockery::on(static function (array $payload): bool {
                    return $payload['theme'] === 'algebra'
                        && $payload['tags'] === ['basics'];
                }),
            )
            ->andReturn($draft);
        $questionRepository
            ->shouldReceive('update')
            ->once()
            ->with('question-9', ['current_draft_revision_id' => 'rev-9']);

        $service = new QuestionService($questionRepository, $revisionRepository, $testRepository, $cacheService);
        $result = $service->create(CreateQuestionDTO::fromRequest([
            'prompt' => 'What is 1 + 1?',
            'type' => 'single_choice',
            'theme' => ' Algebra ',
            'tags' => [' basics ', 'BASICS', ''],
            'options' => [['text' => '1'], ['text' => '2']],
            'correct_indices' => [1],
            'explanation' => null,
        ]), 'teacher-42');

        $this->assertSame('question-9', $result['question_id']);
        $this->assertSame('rev-9', $result['draft_revision_id']);
        $this->assertSame('draft', $result['status']);
    }
}
