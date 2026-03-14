<?php

namespace Tests\Unit\Services;

use App\Services\Events\AttemptCompletedEventPayloadFactory;
use PHPUnit\Framework\TestCase;

class AttemptCompletedEventPayloadFactoryTest extends TestCase
{
    public function test_make_returns_contract_payload_with_normalized_types(): void
    {
        $attempt = [
            'id' => 101,
            'user_id' => 202,
            'lesson_id' => 303,
            'test_id' => 404,
            'group_id' => 505,
            'score_total' => '10',
            'max_score' => '30',
        ];

        $payload = AttemptCompletedEventPayloadFactory::make(
            $attempt,
            'course-1',
            'evt-1',
            '2026-03-02T09:30:00Z',
        );

        $this->assertSame(
            [
                'event_id',
                'attempt_id',
                'user_id',
                'course_id',
                'lesson_id',
                'test_id',
                'group_id',
                'total_score',
                'max_score',
                'percentage',
                'completed_at',
            ],
            array_keys($payload),
        );
        $this->assertSame('evt-1', $payload['event_id']);
        $this->assertSame('101', $payload['attempt_id']);
        $this->assertSame('202', $payload['user_id']);
        $this->assertSame('course-1', $payload['course_id']);
        $this->assertSame('303', $payload['lesson_id']);
        $this->assertSame('404', $payload['test_id']);
        $this->assertSame('505', $payload['group_id']);
        $this->assertSame(10.0, $payload['total_score']);
        $this->assertSame(30.0, $payload['max_score']);
        $this->assertSame(0.3333, $payload['percentage']);
        $this->assertSame('2026-03-02T09:30:00Z', $payload['completed_at']);
    }

    public function test_make_sets_zero_percentage_when_max_score_is_zero(): void
    {
        $payload = AttemptCompletedEventPayloadFactory::make(
            [
                'id' => 'attempt-1',
                'user_id' => 'user-1',
                'lesson_id' => 'lesson-1',
                'test_id' => 'test-1',
                'group_id' => 'group-1',
                'score_total' => 5,
                'max_score' => 0,
            ],
            'course-1',
            'evt-2',
            '2026-03-02T09:35:00Z',
        );

        $this->assertSame(0.0, $payload['percentage']);
        $this->assertSame(0.0, $payload['max_score']);
        $this->assertSame(5.0, $payload['total_score']);
    }
}
