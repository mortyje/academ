<?php

namespace App\Services\Events;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AttemptCompletedEventPayloadFactory
{
    /**
     * @param array<string, mixed> $attempt
     * @return array<string, mixed>
     */
    public static function make(
        array $attempt,
        ?string $courseId = null,
        ?string $eventId = null,
        ?string $completedAt = null,
    ): array {
        $maxScore = (float) ($attempt['max_score'] ?? 0);
        $totalScore = (float) ($attempt['score_total'] ?? 0);

        return [
            'event_id' => $eventId ?? (string) Str::uuid(),
            'attempt_id' => (string) ($attempt['id'] ?? ''),
            'user_id' => (string) ($attempt['user_id'] ?? ''),
            'course_id' => (string) ($courseId ?? ''),
            'lesson_id' => (string) ($attempt['lesson_id'] ?? ''),
            'test_id' => (string) ($attempt['test_id'] ?? ''),
            'group_id' => (string) ($attempt['group_id'] ?? ''),
            'total_score' => $totalScore,
            'max_score' => $maxScore,
            'percentage' => $maxScore > 0 ? round($totalScore / $maxScore, 4) : 0.0,
            'completed_at' => $completedAt ?? Carbon::now()->toIso8601String(),
        ];
    }
}
