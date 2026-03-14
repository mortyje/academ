<?php

namespace App\Listeners;

use App\Events\EnrollmentCreated;
use Exception;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Illuminate\Support\Facades\Log;

class PublishEnrollmentCreated
{
    public function handle(EnrollmentCreated $event): void
    {
        try {
            $connection = new AMQPStreamConnection(
                config('rabbitmq.host'),
                config('rabbitmq.port'),
                config('rabbitmq.user'),
                config('rabbitmq.password')
            );

            $channel = $connection->channel();

            $message = new AMQPMessage(
                json_encode([
                    'event' => 'enrollment.created',
                    'timestamp' => now()->toIso8601String(),
                    'data' => [
                        'student_id' => $event->student_id,
                        'course_id' => $event->course_id,
                        'group_id' => $event->group_id,
                    ],
                ]),
                ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]
            );

            $channel->basic_publish($message, 'course-events', 'enrollment.created');

            Log::info('Enrollment created event published', [
                'student_id' => $event->student_id,
                'course_id' => $event->course_id
            ]);

            $channel->close();
            $connection->close();

        } catch (Exception $e) {
            Log::error('Failed to publish enrollment created event', ['error' => $e->getMessage()]);
        }
    }
}
