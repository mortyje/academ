<?php

namespace App\Services;

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\ProcessedEvent;
use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Message\AMQPMessage;

class TestingAttemptCompletedHandler
{
    public function handle(AMQPMessage $message, ?Command $command = null): void
    {
        try {
            $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $eventId = $payload['event_id'] ?? null;
            if (!$eventId || ProcessedEvent::query()->where('event_id', $eventId)->exists()) {
                $message->ack();
                return;
            }

            $studentId = $payload['user_id'] ?? null;
            $courseId = $payload['course_id'] ?? null;
            $lessonId = $payload['lesson_id'] ?? null;

            if (!$studentId || !$courseId || !$lessonId) {
                $message->ack();
                return;
            }

            $enrollment = CourseEnrollment::query()->where('student_id', $studentId)->where('course_id', $courseId)->first();
            $course = Course::query()->find($courseId);

            if (!$enrollment || !$course) {
                ProcessedEvent::create(['event_id' => $eventId, 'processed_at' => now()]);
                $message->ack();
                return;
            }

            $modules = $course->modules ?? [];
            $totalLessons = 0;
            foreach ($modules as $module) {
                $totalLessons += count($module['lessons'] ?? $module['topics'] ?? []);
            }

            $completedTestLessons = $enrollment->completed_test_lessons ?? [];
            if (!in_array($lessonId, $completedTestLessons, true)) {
                $completedTestLessons[] = $lessonId;
            }

            $progressRatio = $totalLessons > 0 ? min(1, count($completedTestLessons) / $totalLessons) : 0;

            $enrollment->completed_test_lessons = $completedTestLessons;
            $enrollment->progress = (int) round($progressRatio * 100);
            if ($progressRatio >= 1) {
                $enrollment->completed_at = now();
                $enrollment->status = 'completed';
            }
            $enrollment->save();

            ProcessedEvent::create(['event_id' => $eventId, 'processed_at' => now()]);

            $message->ack();
        } catch (Exception) {
            $message->nack(true);
        }
    }
}
