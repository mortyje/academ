<?php

namespace App\Listeners;

use App\Events\EnrollmentCompleted;
use Exception;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use Illuminate\Support\Facades\Log;

class PublishEnrollmentCompleted
{
    public function handle(EnrollmentCompleted $event): void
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
                    'event' => 'enrollment.completed',
                    'timestamp' => now()->toIso8601String(),
                    'data' => [
                        'student_id' => $event->student_id,
                        'course_id' => $event->course_id,
                        'group_id' => $event->group_id,
                    ],
                ]),
                ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]
            );

            $channel->basic_publish($message, 'course-events', 'enrollment.completed');

            Log::info('Enrollment completed event published', [
                'student_id' => $event->student_id,
                'course_id' => $event->course_id
            ]);

            $channel->close();
            $connection->close();

        } catch (Exception $e) {
            Log::error('Failed to publish enrollment completed event', ['error' => $e->getMessage()]);
        }
    }
}
