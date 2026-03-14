<?php

namespace App\Services;

use App\Models\Profile;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Message\AMQPMessage;

class EnrollmentEventHandler
{
    public function handle(AMQPMessage $msg, ?Command $command = null): void
    {
        try {
            $data = json_decode($msg->getBody(), true);

            $event = $data['event'] ?? null;
            $timestamp = $data['timestamp'] ?? null;
            $payload = $data['data'] ?? null;

            $command?->line('📨 Received: ' . $event);

            if (!$event || !$payload) {
                $command?->error('Invalid message format');
                Log::warning('Invalid enrollment event format');
                $msg->ack();
                return;
            }

            $studentId = $payload['student_id'] ?? null;
            $courseId = $payload['course_id'] ?? null;
            $groupId = $payload['group_id'] ?? null;

            if (!$studentId || !$courseId || !$groupId) {
                $command?->error('Missing required fields');
                Log::warning('Enrollment event missing fields', compact('studentId', 'courseId', 'groupId'));
                $msg->ack();
                return;
            }

            $profile = Profile::where('user_id', $studentId)->first();

            if (!$profile) {
                $profile = Profile::create([
                    'user_id' => $studentId
                ]);
                $command?->info('Created new profile for ' . $studentId);
                Log::info('Profile created', ['user_id' => $studentId]);
            }

            match ($event) {
                'enrollment.created' => $this->handleEnrollmentCreated($profile, $courseId, $groupId, $timestamp, $command),
                'enrollment.cancelled' => $this->handleEnrollmentCancelled($profile, $groupId, $command),
                'enrollment.completed' => $this->handleEnrollmentCompleted($profile, $groupId, $command),
                default => $command?->warn('Unknown event: ' . $event),
            };

            $command?->info('✅ Event processed');
            Log::info('Enrollment event processed', ['event' => $event, 'student_id' => $studentId]);

            $msg->ack();

        } catch (Exception $e) {
            $command?->error('Error: ' . $e->getMessage());
            Log::error('Enrollment event processing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            $msg->nack(true);
        }
    }

    private function handleEnrollmentCreated(
        Profile $profile,
        string $courseId,
        string $groupId,
        string $timestamp,
        ?Command $command = null
    ): void
    {
        $educationInfo = $profile->education_info ?? [];
        $groups = $educationInfo['groups'] ?? [];

        $groupExists = collect($groups)->contains('group_id', $groupId);

        if ($groupExists) {
            $command?->line('  → Group ' . $groupId . ' already exists');
            return;
        }

        $groups[] = [
            'group_id' => $groupId,
            'course_id' => $courseId,
            'enrolled_at' => $timestamp,
            'status' => 'active'
        ];

        $educationInfo['groups'] = $groups;
        $profile->education_info = $educationInfo;

        $profile->save();

        Cache::forget('profile:' . $profile->user_id);

        $command?->info('  → Added group ' . $groupId . ' to profile');
        Log::info('Group added to profile', [
            'user_id' => $profile->user_id,
            'group_id' => $groupId,
            'course_id' => $courseId
        ]);
    }

    private function handleEnrollmentCancelled(
        Profile $profile,
        string $groupId,
        ?Command $command = null
    ): void
    {
        $updated = false;
        $educationInfo = $profile->education_info ?? [];
        $groups = $educationInfo['groups'] ?? [];

        foreach ($groups as $index => $group) {
            if ($group['group_id'] === $groupId && $group['status'] === 'active') {
                $groups[$index]['status'] = 'cancelled';
                $updated = true;
                break;
            }
        }

        if ($updated) {
            $educationInfo['groups'] = $groups;
            $profile->education_info = $educationInfo;

            $profile->save();

            Cache::forget('profile:' . $profile->user_id);

            $command?->info('  → Cancelled enrollment for group ' . $groupId);
            Log::info('Enrollment cancelled in profile', [
                'user_id' => $profile->user_id,
                'group_id' => $groupId
            ]);
        } else {
            $command?->warn('  → Group ' . $groupId . ' not found or already cancelled');
        }
    }

    private function handleEnrollmentCompleted(
        Profile $profile,
        string $groupId,
        ?Command $command = null
    ): void
    {
        $updated = false;
        $educationInfo = $profile->education_info ?? [];
        $groups = $educationInfo['groups'] ?? [];

        foreach ($groups as $index => $group) {
            if ($group['group_id'] === $groupId && $group['status'] === 'active') {
                $groups[$index]['status'] = 'completed';
                $updated = true;
                break;
            }
        }

        if ($updated) {
            $educationInfo['groups'] = $groups;
            $profile->education_info = $educationInfo;

            $profile->save();

            Cache::forget('profile:' . $profile->user_id);

            $command?->info('  → Completed enrollment for group ' . $groupId);
            Log::info('Enrollment completed in profile', [
                'user_id' => $profile->user_id,
                'group_id' => $groupId
            ]);
        } else {
            $command?->warn('  → Group ' . $groupId . ' not found, cancelled or already completed');
        }
    }
}
