<?php

namespace App\Services\Events;

use App\Models\ProcessedEvent;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PhpAmqpLib\Message\AMQPMessage;

readonly class EventConsumer
{
    public function __construct(
        private EventHandlers $handlers,
    ) {}

    public function consume(AMQPMessage $message, ?Command $command = null): void
    {
        try {
            $routingKey = $message->getRoutingKey();
            $payload = json_decode($message->getBody(), true, 512, JSON_THROW_ON_ERROR);
            $eventId = $payload['event_id'] ?? null;

            if (!is_string($eventId) || $eventId === '') {
                $command?->warn('Skip message without event_id');
                $message->ack();

                return;
            }

            DB::transaction(function () use ($eventId, $routingKey, $payload, $command): void {
                if (ProcessedEvent::query()->where('event_id', $eventId)->exists()) {
                    $command?->line("[dup] {$eventId}");
                    return;
                }

                match ($routingKey) {
                    'learning.course_structure.updated' => $this->handlers->onLearningCourseStructureUpdated($payload),
                    'auth.user.deleted' => $this->handlers->onAuthUserDeleted($payload),
                    'courses.enrollment.changed' => $this->handlers->onCoursesEnrollmentChanged($payload),
                    'courses.group.deleted' => $this->handlers->onCoursesGroupDeleted($payload),
                    default => null,
                };

                ProcessedEvent::query()->create([
                    'event_id' => $eventId,
                    'processed_at' => now(),
                ]);
            });

            $message->ack();
        } catch (Exception $exception) {
            Log::error('testingService consumer error', [
                'error' => $exception->getMessage(),
                'routing_key' => $message->getRoutingKey(),
            ]);
            $message->nack(false, false);
        }
    }
}
