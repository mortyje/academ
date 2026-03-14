<?php

namespace App\Services;

use App\Models\CourseEnrollment;
use App\Models\Group;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Message\AMQPMessage;

class UserDeletionEventHandler
{
    public function handle(AMQPMessage $message, ?Command $command = null): void
    {
        try {
            $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $userId = (string) ($payload['user_id'] ?? '');

            if ($userId === '') {
                $command?->warn('Skip message without user_id');
                Log::warning('User deletion event without user_id');
                $message->ack();

                return;
            }

            $command?->info('Processing user deletion: '.$userId);

            $deletedEnrollments = CourseEnrollment::query()->where('student_id', $userId)->get();

            foreach ($deletedEnrollments as $enrollment) {
                Group::query()->where('_id', $enrollment->group_id)->decrement('current_students');
                $enrollment->delete();
            }

            $count = $deletedEnrollments->count();

            Log::info('User deleted from Courses', [
                'user_id' => $userId,
                'enrollments_deleted' => $count,
            ]);

            $message->ack();
        } catch (Exception $exception) {
            $command?->error('Failed to process deletion event: '.$exception->getMessage());
            Log::error('Failed to delete user from Courses', ['error' => $exception->getMessage()]);
            $message->nack(true);
        }
    }
}
