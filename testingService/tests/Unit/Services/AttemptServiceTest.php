<?php

namespace Tests\Unit\Services;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Repositories\Contracts\AnswerRepositoryInterface;
use App\Repositories\Contracts\AttemptRepositoryInterface;
use App\Repositories\Contracts\AttemptResultRepositoryInterface;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;
use App\Repositories\Contracts\ReviewTaskRepositoryInterface;
use App\Repositories\Contracts\TestRepositoryInterface;
use App\Repositories\Contracts\TestVersionRepositoryInterface;
use App\Services\AttemptService;
use App\Services\AttemptSnapshotShuffleService;
use App\Services\DefinitionCacheService;
use App\Services\Events\OutboxService;
use App\Services\SnapshotBuilderService;
use App\Services\StudentTestAccessService;
use Mockery;
use PHPUnit\Framework\TestCase;

class AttemptServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function test_show_returns_runner_payload_without_correct_answers(): void
    {
        $attemptRepository = Mockery::mock(AttemptRepositoryInterface::class);
        $testRepository = Mockery::mock(TestRepositoryInterface::class);
        $testVersionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);
        $answerRepository = Mockery::mock(AnswerRepositoryInterface::class);
        $attemptResultRepository = Mockery::mock(AttemptResultRepositoryInterface::class);
        $reviewTaskRepository = Mockery::mock(ReviewTaskRepositoryInterface::class);
        $outboxService = Mockery::mock(OutboxService::class);
        $definitionCacheService = new DefinitionCacheService($testVersionRepository, $questionRevisionRepository);
        $studentTestAccessService = Mockery::mock(StudentTestAccessService::class);
        $snapshotBuilderService = new SnapshotBuilderService($definitionCacheService);
        $attemptSnapshotShuffleService = new AttemptSnapshotShuffleService();

        $snapshot = [
            [
                'item_id' => 'item-1',
                'question_id' => 'q-1',
                'question_revision_id' => 'qr-1',
                'test_version_id' => 'tv-1',
                'order' => 0,
                'prompt' => '2 + 2 = ?',
                'type' => 'single_choice',
                'options' => [
                    ['option_id' => 'item-1-opt-1', 'id' => 'item-1-opt-1', 'text' => '3', 'order' => 0],
                    ['option_id' => 'item-1-opt-2', 'id' => 'item-1-opt-2', 'text' => '4', 'order' => 1],
                ],
                'correct_option_ids' => ['item-1-opt-2'],
                'weight' => 2.0,
            ],
        ];

        $attempt = Mockery::mock(Attempt::class)->makePartial();
        $attempt->id = 'attempt-1';
        $attempt->status = 'in_progress';
        $attempt->started_at = null;
        $attempt->expires_at = null;
        $attempt->test_id = 'test-1';
        $attempt->test_version_id = 'tv-1';
        $attempt->version = 2;
        $attempt->snapshot_items = $snapshot;
        $attempt->shouldReceive('refresh')->once()->andReturnSelf();

        $attemptRepository->shouldReceive('find')->once()->with('attempt-1')->andReturn($attempt);
        $attemptRepository->shouldReceive('update')
            ->once()
            ->with('attempt-1', Mockery::on(static fn ($payload) => is_array($payload) && array_key_exists('snapshot_items', $payload)))
            ->andReturnNull();
        $answerRepository->shouldReceive('findByAttempt')->once()->with('attempt-1')->andReturn(
            new AttemptAnswer([
                'attempt_id' => 'attempt-1',
                'answers' => [
                    ['item_id' => 'item-1', 'selected_option_ids' => ['item-1-opt-2'], 'answer_text' => null],
                ],
            ]),
        );

        $service = new AttemptService(
            $attemptRepository,
            $testRepository,
            $definitionCacheService,
            $studentTestAccessService,
            $snapshotBuilderService,
            $attemptSnapshotShuffleService,
            $answerRepository,
            $attemptResultRepository,
            $reviewTaskRepository,
            $outboxService,
        );

        $payload = $service->show('attempt-1');

        $this->assertSame('attempt-1', $payload['attempt_id']);
        $this->assertSame('in_progress', $payload['status']);
        $this->assertSame('test-1', $payload['test']['test_id']);
        $this->assertSame('tv-1', $payload['test']['test_version_id']);
        $this->assertCount(1, $payload['snapshot_items']);
        $this->assertArrayNotHasKey('correct_option_ids', $payload['snapshot_items'][0]);
        $this->assertSame('item-1', $payload['snapshot_items'][0]['item_id']);
        $this->assertSame([['item_id' => 'item-1', 'selected_option_ids' => ['item-1-opt-2'], 'answer_text' => null]], $payload['answers']);
    }
}
