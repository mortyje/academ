<?php

namespace App\Services;

use App\Models\Course;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Message\AMQPMessage;

readonly class CourseStructureUpdateHandler
{
    public function __construct(
        private CacheService $cacheService,
    ){}

    public function handle(AMQPMessage $msg, ?Command $command = null): void
    {
        try {
            $payload = json_decode($msg->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $courseId = (string) ($payload['course_id'] ?? '');
            $groupId = (string) ($payload['group_id'] ?? '');
            $modules = $payload['modules'] ?? null;

            if ($courseId === '' || $groupId === '' || !is_array($modules)) {
                $command?->warn('Invalid message: missing course_id/group_id/modules');
                Log::warning('Course structure update event invalid format', ['payload' => $payload]);
                $msg->ack();

                return;
            }

            $command?->info('['.now()->format('H:i:s').'] Processing structure update for course '.$courseId.' (group '.$groupId.')');

            $course = Course::find($courseId);

            if (!$course) {
                $command?->warn('Course not found: '.$courseId);
                Log::warning('Course not found for structure update', ['course_id' => $courseId, 'group_id' => $groupId]);
                $msg->ack();

                return;
            }

            $course->modules = $modules;
            $course->save();

            $this->cacheService->flushByTag(config('cache.tags.courses_list'));

            $command?->info('Updated structure for course '.$courseId.' ('.count($modules).' modules)');

            Log::info('Course structure updated from Learning Service', [
                'course_id' => $courseId,
                'group_id' => $groupId,
                'modules_count' => count($modules),
            ]);

            $msg->ack();
        } catch (Exception $e) {
            $command?->error('Error processing message: '.$e->getMessage());
            Log::error('Failed to update course structure', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $msg->nack(true);
        }
    }
}
