<?php

namespace App\Listeners;

use App\Events\CourseStructureUpdated;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class PublishCourseStructureUpdated
{
    public function handle(CourseStructureUpdated $event): void
    {
        try {
            $connection = new AMQPStreamConnection(
                config('rabbitmq.host'),
                config('rabbitmq.port'),
                config('rabbitmq.user'),
                config('rabbitmq.password'),
            );

            $channel = $connection->channel();

            $domainExchange = config('rabbitmq.domain_exchange');
            $domainRoutingKey = config('rabbitmq.domain_routing_key');
            $updatedAt = now()->toIso8601String();

            $modulesForProjection = collect($event->modules)
                ->map(function ($module): array {
                    $lessons = collect($module['lessons'] ?? [])->map(function ($lesson): array {
                        return [
                            'id' => $lesson['id'] ?? null,
                            'title' => $lesson['title'] ?? null,
                            'type' => $lesson['type'] ?? 'video',
                            'video_key' => $lesson['video_key'] ?? null,
                            'content' => $lesson['content'] ?? null,
                            'test_id' => $lesson['test_id'] ?? null,
                        ];
                    })->values()->all();

                    return [
                        'id' => $module['id'] ?? null,
                        'title' => $module['title'] ?? null,
                        'lessons' => $lessons,
                    ];
                })
                ->values()
                ->all();

            $channel->exchange_declare($domainExchange, 'topic', false, true, false);

            $domainMessage = new AMQPMessage(
                json_encode([
                    'event_id' => (string) Str::uuid(),
                    'course_id' => $event->courseId,
                    'group_id' => $event->groupId,
                    'modules' => $modulesForProjection,
                    'updated_at' => $updatedAt,
                ], JSON_THROW_ON_ERROR),
                ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT],
            );

            $channel->basic_publish($domainMessage, $domainExchange, $domainRoutingKey);

            Log::info('Course structure updated event published', [
                'course_id' => $event->courseId,
                'group_id' => $event->groupId,
                'modules_count' => count($modulesForProjection),
                'domain_exchange' => $domainExchange,
                'domain_routing_key' => $domainRoutingKey,
            ]);

            $channel->close();
            $connection->close();
        } catch (Exception $e) {
            Log::error('Failed to publish course structure updated event', [
                'course_id' => $event->courseId,
                'group_id' => $event->groupId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
