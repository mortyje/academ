<?php

namespace Tests\Unit\Services;

use App\Services\AttemptSnapshotShuffleService;
use PHPUnit\Framework\TestCase;

class AttemptSnapshotShuffleServiceTest extends TestCase
{
    private AttemptSnapshotShuffleService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AttemptSnapshotShuffleService();
    }

    public function test_apply_keeps_snapshot_when_shuffle_is_disabled(): void
    {
        $snapshot = [
            ['item_id' => 'q-1', 'order' => 0, 'options' => [['option_id' => 'a', 'id' => 'a', 'order' => 0]]],
            ['item_id' => 'q-2', 'order' => 1, 'options' => [['option_id' => 'b', 'id' => 'b', 'order' => 0]]],
        ];

        $result = $this->service->apply($snapshot, [
            'shuffle_questions' => false,
            'shuffle_options' => false,
        ], 'seed-a');

        $this->assertSame($snapshot, $result);
    }

    public function test_apply_shuffles_questions_deterministically_by_seed(): void
    {
        $snapshot = [];
        for ($index = 1; $index <= 8; $index++) {
            $snapshot[] = [
                'item_id' => 'q-'.$index,
                'order' => $index - 1,
                'options' => [],
            ];
        }

        $shuffledA = $this->service->apply($snapshot, [
            'shuffle_questions' => true,
            'shuffle_options' => false,
        ], 'seed-a');
        $shuffledARepeat = $this->service->apply($snapshot, [
            'shuffle_questions' => true,
            'shuffle_options' => false,
        ], 'seed-a');
        $shuffledB = $this->service->apply($snapshot, [
            'shuffle_questions' => true,
            'shuffle_options' => false,
        ], 'seed-b');

        $idsOriginal = array_column($snapshot, 'item_id');
        $idsA = array_column($shuffledA, 'item_id');
        $idsARepeat = array_column($shuffledARepeat, 'item_id');
        $idsB = array_column($shuffledB, 'item_id');

        $this->assertSame($idsA, $idsARepeat);
        $this->assertNotSame($idsA, $idsB);
        $this->assertEqualsCanonicalizing($idsOriginal, $idsA);

        foreach ($shuffledA as $index => $item) {
            $this->assertSame($index, $item['order']);
        }
    }

    public function test_apply_shuffles_options_deterministically_by_seed(): void
    {
        $snapshot = [
            [
                'item_id' => 'q-1',
                'order' => 0,
                'options' => [
                    ['option_id' => 'a', 'id' => 'a', 'order' => 0],
                    ['option_id' => 'b', 'id' => 'b', 'order' => 1],
                    ['option_id' => 'c', 'id' => 'c', 'order' => 2],
                    ['option_id' => 'd', 'id' => 'd', 'order' => 3],
                    ['option_id' => 'e', 'id' => 'e', 'order' => 4],
                    ['option_id' => 'f', 'id' => 'f', 'order' => 5],
                ],
            ],
        ];

        $shuffledA = $this->service->apply($snapshot, [
            'shuffle_questions' => false,
            'shuffle_options' => true,
        ], 'seed-a');
        $shuffledB = $this->service->apply($snapshot, [
            'shuffle_questions' => false,
            'shuffle_options' => true,
        ], 'seed-b');

        $this->assertSame(['q-1'], array_column($shuffledA, 'item_id'));

        $optionIdsOriginal = array_column($snapshot[0]['options'], 'option_id');
        $optionIdsA = array_column($shuffledA[0]['options'], 'option_id');
        $optionIdsB = array_column($shuffledB[0]['options'], 'option_id');

        $this->assertNotSame($optionIdsA, $optionIdsB);
        $this->assertEqualsCanonicalizing($optionIdsOriginal, $optionIdsA);

        foreach ($shuffledA[0]['options'] as $index => $option) {
            $this->assertSame($index, $option['order']);
        }
    }
}
