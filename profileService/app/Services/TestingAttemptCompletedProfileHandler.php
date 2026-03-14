<?php

namespace App\Services;

use App\Models\ProcessedEvent;
use App\Models\Profile;
use Exception;
use Illuminate\Console\Command;
use PhpAmqpLib\Message\AMQPMessage;

class TestingAttemptCompletedProfileHandler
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

            $userId = $payload['user_id'] ?? null;
            if (!$userId) {
                $message->ack();
                return;
            }

            $profile = Profile::findOrCreateByUserId($userId);
            $stats = $profile->cached_stats ?? [];

            $grades = $stats['grades'] ?? [];
            $grades[] = (float) (($payload['percentage'] ?? 0) * 100);

            $stats['grades'] = $grades;
            $stats['average_grade'] = round(array_sum($grades) / max(1, count($grades)), 2);

            if (isset($payload['duration_hours'])) {
                $stats['total_learning_hours'] = (float) ($stats['total_learning_hours'] ?? 0) + (float) $payload['duration_hours'];
            }

            $profile->cached_stats = $stats;
            $profile->save();

            ProcessedEvent::create(['event_id' => $eventId, 'processed_at' => now()]);
            $message->ack();
        } catch (Exception) {
            $message->nack(true);
        }
    }
}
