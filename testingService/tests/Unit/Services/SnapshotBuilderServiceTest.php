<?php

namespace Tests\Unit\Services;

use App\Models\QuestionRevision;
use App\Models\TestVersion;
use App\Repositories\Contracts\QuestionRevisionRepositoryInterface;
use App\Repositories\Contracts\TestVersionRepositoryInterface;
use App\Services\DefinitionCacheService;
use App\Services\SnapshotBuilderService;
use Mockery;
use PHPUnit\Framework\TestCase;

class SnapshotBuilderServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
    }

    public function test_build_for_test_version_enriches_snapshot_from_question_definition(): void
    {
        $testVersionRepository = Mockery::mock(TestVersionRepositoryInterface::class);
        $questionRevisionRepository = Mockery::mock(QuestionRevisionRepositoryInterface::class);

        $testVersion = new TestVersion([
            'test_id' => 'test-1',
            'version' => 2,
            'title' => 'Math',
            'description' => null,
            'time_limit_sec' => 1200,
            'items' => [
                [
                    'question_id' => 'q-1',
                    'weight' => 2,
                    'order' => 0,
                ],
            ],
            'settings' => [
                'shuffle_questions' => false,
                'shuffle_options' => false,
                'scoring_policy' => 'sum',
            ],
            'max_score' => 2,
        ]);
        $testVersion->id = 'tv-1';

        $questionRevision = new QuestionRevision([
            'question_id' => 'q-1',
            'revision' => 5,
            'prompt' => '2 + 2 = ?',
            'type' => 'single_choice',
            'options' => [
                ['text' => '3'],
                ['text' => '4'],
            ],
            'correct_indices' => [1],
            'explanation' => null,
        ]);
        $questionRevision->id = 'qr-1';

        $testVersionRepository->shouldReceive('findPublishedById')->once()->with('tv-1')->andReturn(
            $testVersion,
        );
        $questionRevisionRepository->shouldReceive('findPublished')->once()->with('q-1')->andReturn(
            $questionRevision,
        );

        $definitionCache = new DefinitionCacheService($testVersionRepository, $questionRevisionRepository);
        $builder = new SnapshotBuilderService($definitionCache);
        $snapshot = $builder->buildForTestVersion('tv-1');

        $this->assertCount(1, $snapshot);
        $this->assertSame('q-1', $snapshot[0]['item_id']);
        $this->assertSame('q-1', $snapshot[0]['question_id']);
        $this->assertSame('qr-1', $snapshot[0]['question_revision_id']);
        $this->assertSame('tv-1', $snapshot[0]['test_version_id']);
        $this->assertSame('2 + 2 = ?', $snapshot[0]['prompt']);
        $this->assertSame('single_choice', $snapshot[0]['type']);
        $this->assertSame([['option_id' => 'q-1-opt-1', 'id' => 'q-1-opt-1', 'text' => '3', 'order' => 0], ['option_id' => 'q-1-opt-2', 'id' => 'q-1-opt-2', 'text' => '4', 'order' => 1]], $snapshot[0]['options']);
        $this->assertSame(['q-1-opt-2'], $snapshot[0]['correct_option_ids']);
        $this->assertSame(2.0, $snapshot[0]['weight']);
    }
}
