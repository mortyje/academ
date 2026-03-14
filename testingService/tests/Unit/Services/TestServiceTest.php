<?php

namespace Tests\Unit\Services;

use App\DTOs\Attempt\StartAttemptDTO;
use App\DTOs\Test\CreateTestDTO;
use App\Models\CourseLessonProjection;
use App\Models\Question;
use App\Models\QuestionRevision;
use App\Models\TestModel;
use App\Models\TestVersion;
use App\Repositories\Contracts\QuestionRepositoryInterface;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;
use App\Repositories\Contracts\TestRepositoryInterface;
use App\Repositories\Contracts\TestVersionRepositoryInterface;
use App\Services\DefinitionCacheService;
use App\Services\StudentTestAccessService;
use App\Services\TestService;
use Mockery;
use PHPUnit\Framework\TestCase;

class TestServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function test_show_returns_draft_content_for_prefill(): void
    {
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $versionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );
        $studentTestAccessService = Mockery::mock(StudentTestAccessService::class);

        $test = new TestModel([
            'status' => 'draft',
            'current_draft_version_id' => 'ver-1',
            'current_published_version_id' => null,
            'published_version' => 0,
        ]);
        $test->id = 'test-1';

        $draft = new TestVersion([
            'title' => 'Math quiz',
            'description' => 'Simple calculations',
            'time_limit_sec' => 900,
            'items' => [['question_id' => 'q-1', 'weight' => 1, 'order' => 0]],
            'settings' => [
                'shuffle_questions' => false,
                'shuffle_options' => false,
                'scoring_policy' => 'sum',
            ],
            'themes' => ['algebra'],
            'tags' => ['group-a'],
            'max_score' => 1,
        ]);

        $testRepository->shouldReceive('find')->once()->with('test-1', null)->andReturn($test);
        $versionRepository->shouldReceive('find')->once()->with('ver-1')->andReturn($draft);

        $service = new TestService(
            $testRepository,
            $versionRepository,
            $questionRepository,
            $questionRevisionRepository,
            $cacheService,
            $studentTestAccessService,
        );
        $payload = $service->show('test-1');

        $this->assertSame('test-1', $payload['test_id']);
        $this->assertSame('ver-1', $payload['draft_version_id']);
        $this->assertSame('draft', $payload['status']);
        $this->assertSame('Math quiz', $payload['title']);
        $this->assertSame(900, $payload['time_limit_sec']);
        $this->assertSame([['question_id' => 'q-1', 'weight' => 1, 'order' => 0]], $payload['items']);
        $this->assertSame(['algebra'], $payload['themes']);
        $this->assertSame(['group-a'], $payload['tags']);
    }

    public function test_create_collects_themes_from_selected_questions_and_persists_tags(): void
    {
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $versionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );
        $studentTestAccessService = Mockery::mock(StudentTestAccessService::class);

        $test = new TestModel([
            'status' => 'draft',
            'current_draft_version_id' => null,
            'current_published_version_id' => null,
            'published_version' => 0,
        ]);
        $test->id = 'test-2';

        $createdDraft = new TestVersion(['id' => 'ver-2']);
        $createdDraft->id = 'ver-2';

        $questionOne = new Question([
            'current_draft_revision_id' => 'rev-1',
            'current_published_revision_id' => null,
        ]);
        $questionTwo = new Question([
            'current_draft_revision_id' => 'rev-2',
            'current_published_revision_id' => null,
        ]);

        $questionRevisionRepository
            ->shouldReceive('find')
            ->once()
            ->with('rev-1')
            ->andReturn(new QuestionRevision(['theme' => 'Linear equations']));
        $questionRevisionRepository
            ->shouldReceive('find')
            ->once()
            ->with('rev-2')
            ->andReturn(new QuestionRevision(['theme' => '']));
        $questionRepository->shouldReceive('find')->once()->with('q-1', null)->andReturn($questionOne);
        $questionRepository->shouldReceive('find')->once()->with('q-2', null)->andReturn($questionTwo);

        $testRepository
            ->shouldReceive('create')
            ->once()
            ->with([
                'status' => 'draft',
                'published_version' => 0,
            ])
            ->andReturn($test);
        $versionRepository
            ->shouldReceive('createDraft')
            ->once()
            ->with(
                'test-2',
                Mockery::on(static function (array $payload): bool {
                    return $payload['themes'] === ['linear equations', 'general']
                        && $payload['tags'] === ['group-a']
                        && $payload['max_score'] === 3;
                }),
            )
            ->andReturn($createdDraft);
        $testRepository
            ->shouldReceive('update')
            ->once()
            ->with('test-2', ['current_draft_version_id' => 'ver-2'])
            ->andReturn($test);

        $service = new TestService(
            $testRepository,
            $versionRepository,
            $questionRepository,
            $questionRevisionRepository,
            $cacheService,
            $studentTestAccessService,
        );
        $result = $service->create(CreateTestDTO::fromRequest([
            'title' => 'Algebra test',
            'description' => null,
            'time_limit_sec' => 1200,
            'items' => [
                ['question_id' => 'q-1', 'weight' => 1, 'order' => 0],
                ['question_id' => 'q-2', 'weight' => 2, 'order' => 1],
            ],
            'settings' => [
                'shuffle_questions' => false,
                'shuffle_options' => false,
                'scoring_policy' => 'sum',
            ],
            'tags' => [' group-a ', 'GROUP-A', ''],
        ]));

        $this->assertSame('test-2', $result['test_id']);
        $this->assertSame('ver-2', $result['draft_version_id']);
        $this->assertSame('draft', $result['status']);
    }

    public function test_index_forwards_filters_to_repository(): void
    {
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $versionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );
        $studentTestAccessService = Mockery::mock(StudentTestAccessService::class);

        $filters = [
            'search' => 'алгебра',
            'theme' => 'linear-equations',
            'tags' => ['group-a'],
        ];

        $expectedResult = (object) ['total' => 0];
        $testRepository->shouldReceive('paginate')
            ->once()
            ->with(30, $filters, null)
            ->andReturn($expectedResult);

        $service = new TestService(
            $testRepository,
            $versionRepository,
            $questionRepository,
            $questionRevisionRepository,
            $cacheService,
            $studentTestAccessService,
        );

        $result = $service->index(30, $filters);

        $this->assertSame($expectedResult, $result);
    }

    public function test_index_scopes_paginate_for_teacher(): void
    {
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $versionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );
        $studentTestAccessService = Mockery::mock(StudentTestAccessService::class);

        $filters = ['tags' => ['group-a']];
        $expectedResult = (object) ['total' => 2];

        $testRepository->shouldReceive('paginate')
            ->once()
            ->with(10, $filters, 'teacher-11')
            ->andReturn($expectedResult);

        $service = new TestService(
            $testRepository,
            $versionRepository,
            $questionRepository,
            $questionRevisionRepository,
            $cacheService,
            $studentTestAccessService,
        );

        $result = $service->index(10, $filters, 'teacher', 'teacher-11');

        $this->assertSame($expectedResult, $result);
    }

    public function test_show_scopes_find_for_teacher(): void
    {
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $versionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );
        $studentTestAccessService = Mockery::mock(StudentTestAccessService::class);

        $test = new TestModel([
            'status' => 'draft',
            'current_draft_version_id' => null,
            'current_published_version_id' => null,
            'published_version' => 0,
        ]);
        $test->id = 'test-1';

        $testRepository->shouldReceive('find')
            ->once()
            ->with('test-1', 'teacher-11')
            ->andReturn($test);
        $versionRepository->shouldReceive('find')->never();

        $service = new TestService(
            $testRepository,
            $versionRepository,
            $questionRepository,
            $questionRevisionRepository,
            $cacheService,
            $studentTestAccessService,
        );

        $payload = $service->show('test-1', 'teacher', 'teacher-11');

        $this->assertSame('test-1', $payload['test_id']);
        $this->assertSame([], $payload['themes']);
        $this->assertSame([], $payload['tags']);
    }

    public function test_create_scopes_question_lookup_and_persists_author_for_teacher(): void
    {
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $versionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            Mockery::mock(TestVersionRepositoryInterface::class),
            Mockery::mock(QuestionRevisionRepositoryInterface::class),
        );
        $studentTestAccessService = Mockery::mock(StudentTestAccessService::class);

        $test = new TestModel([
            'status' => 'draft',
            'current_draft_version_id' => null,
            'current_published_version_id' => null,
            'published_version' => 0,
        ]);
        $test->id = 'test-9';

        $draftVersion = new TestVersion(['id' => 'ver-9']);
        $draftVersion->id = 'ver-9';

        $question = new Question([
            'current_draft_revision_id' => 'rev-1',
            'current_published_revision_id' => null,
        ]);

        $questionRepository
            ->shouldReceive('find')
            ->once()
            ->with('q-1', 'teacher-11')
            ->andReturn($question);
        $questionRevisionRepository
            ->shouldReceive('find')
            ->once()
            ->with('rev-1')
            ->andReturn(new QuestionRevision(['theme' => 'Geometry']));

        $testRepository
            ->shouldReceive('create')
            ->once()
            ->with([
                'status' => 'draft',
                'published_version' => 0,
                'author_id' => 'teacher-11',
            ])
            ->andReturn($test);
        $versionRepository
            ->shouldReceive('createDraft')
            ->once()
            ->with(
                'test-9',
                Mockery::on(static function (array $payload): bool {
                    return $payload['themes'] === ['geometry']
                        && $payload['tags'] === ['group-a']
                        && $payload['max_score'] === 2;
                }),
            )
            ->andReturn($draftVersion);
        $testRepository
            ->shouldReceive('update')
            ->once()
            ->with('test-9', ['current_draft_version_id' => 'ver-9'])
            ->andReturn($test);

        $service = new TestService(
            $testRepository,
            $versionRepository,
            $questionRepository,
            $questionRevisionRepository,
            $cacheService,
            $studentTestAccessService,
        );

        $result = $service->create(CreateTestDTO::fromRequest([
            'title' => 'Geometry test',
            'description' => null,
            'time_limit_sec' => 600,
            'items' => [
                ['question_id' => 'q-1', 'weight' => 2, 'order' => 0],
            ],
            'settings' => [
                'shuffle_questions' => false,
                'shuffle_options' => false,
                'scoring_policy' => 'sum',
            ],
            'tags' => [' group-a ', 'GROUP-A', ''],
        ]), 'teacher-11', 'teacher');

        $this->assertSame('test-9', $result['test_id']);
        $this->assertSame('ver-9', $result['draft_version_id']);
        $this->assertSame('draft', $result['status']);
    }

    public function test_show_student_summary_returns_only_published_metadata(): void
    {
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $versionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRepository = Mockery::mock(QuestionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $cacheService = new DefinitionCacheService(
            $versionRepository,
            $questionRevisionRepository,
        );
        $studentTestAccessService = Mockery::mock(StudentTestAccessService::class);

        $test = new TestModel([
            'status' => 'published',
            'current_draft_version_id' => 'draft-99',
            'current_published_version_id' => 'pub-42',
            'published_version' => 4,
        ]);
        $test->id = 'test-42';

        $publishedVersion = new TestVersion([
            'id' => 'pub-42',
            'test_id' => 'test-42',
            'kind' => 'published',
            'version' => 4,
            'title' => 'Math diagnostic',
            'description' => 'Final preparation',
            'time_limit_sec' => 2700,
            'items' => [
                ['question_id' => 'q-1', 'weight' => 2, 'order' => 0],
                ['question_id' => 'q-2', 'weight' => 3, 'order' => 1],
            ],
            'settings' => ['shuffle_questions' => false, 'shuffle_options' => false, 'scoring_policy' => 'sum'],
            'themes' => ['algebra', 'geometry'],
            'tags' => ['ege'],
            'max_score' => 5,
        ]);
        $publishedVersion->id = 'pub-42';

        $dto = new StartAttemptDTO(
            userId: 'student-7',
            lessonId: 'lesson-9',
            groupId: 'group-5',
            testId: 'test-42',
        );

        $studentTestAccessService
            ->shouldReceive('assertCanAccess')
            ->once()
            ->with($dto)
            ->andReturn(Mockery::mock(CourseLessonProjection::class));
        $testRepository->shouldReceive('find')->once()->with('test-42')->andReturn($test);
        $versionRepository->shouldReceive('findPublishedById')->once()->with('pub-42')->andReturn($publishedVersion);

        $service = new TestService(
            $testRepository,
            $versionRepository,
            $questionRepository,
            $questionRevisionRepository,
            $cacheService,
            $studentTestAccessService,
        );

        $payload = $service->showStudentSummary($dto);

        $this->assertSame('test-42', $payload['test_id']);
        $this->assertNull($payload['draft_version_id']);
        $this->assertSame('pub-42', $payload['published_version_id']);
        $this->assertSame(4, $payload['version']);
        $this->assertSame('published', $payload['status']);
        $this->assertSame('Math diagnostic', $payload['title']);
        $this->assertSame('Final preparation', $payload['description']);
        $this->assertSame(2700, $payload['time_limit_sec']);
        $this->assertSame(2, $payload['questions_count']);
        $this->assertSame(['algebra', 'geometry'], $payload['themes']);
        $this->assertSame(['ege'], $payload['tags']);
        $this->assertArrayNotHasKey('items', $payload);
        $this->assertArrayNotHasKey('settings', $payload);
    }
}
