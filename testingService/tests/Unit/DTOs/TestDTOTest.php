<?php

namespace Tests\Unit\DTOs;

use App\DTOs\Test\CreateTestDTO;
use App\DTOs\Test\UpdateTestDTO;
use PHPUnit\Framework\TestCase;

class TestDTOTest extends TestCase
{
    public function test_create_test_dto_normalizes_tags(): void
    {
        $dto = CreateTestDTO::fromRequest([
            'title' => 'Math test',
            'description' => null,
            'time_limit_sec' => 900,
            'items' => [
                ['question_id' => 'q-1', 'weight' => 1, 'order' => 0],
            ],
            'settings' => [
                'shuffle_questions' => false,
                'shuffle_options' => false,
                'scoring_policy' => 'sum',
            ],
            'tags' => [' group-a ', 'GROUP-A', '', 123],
        ]);

        $this->assertSame(['group-a'], $dto->tags);
    }

    public function test_update_test_dto_preserves_nullable_tags_semantics(): void
    {
        $withoutTags = UpdateTestDTO::fromRequest('test-1', [
            'title' => 'Updated title',
        ]);

        $this->assertNull($withoutTags->tags);

        $withTags = UpdateTestDTO::fromRequest('test-2', [
            'tags' => [' exam ', 'EXAM', ''],
        ]);

        $this->assertSame(['exam'], $withTags->tags);
    }
}
