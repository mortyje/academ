<?php

namespace App\Listeners;

use App\Events\UserDeletionInitiated;
use Exception;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class PublishUserDeletionEvent
{
    public function handle(UserDeletionInitiated $event): void
    {
        try {
            $connection = new AMQPStreamConnection(
                config('rabbitmq.host'),
                config('rabbitmq.port'),
                config('rabbitmq.user'),
                config('rabbitmq.password')
            );

            $channel = $connection->channel();

            $exchange = (string) config('rabbitmq.domain_exchange');
            $routingKey = (string) config('rabbitmq.user_deleted_routing_key');

            $message = new AMQPMessage(
                json_encode([
                    'event_id' => (string) Str::uuid(),
                    'event_name' => $routingKey,
                    'occurred_at' => now()->toIso8601String(),
                    'user_id' => $event->userId,
                ]),
                ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT],
            );

            $channel->exchange_declare($exchange, 'topic', false, true, false);
            $channel->basic_publish($message, $exchange, $routingKey);

            Log::info('User deletion event published', [
                'user_id' => $event->userId,
                'exchange' => $exchange,
                'routing_key' => $routingKey,
            ]);

            $channel->close();
            $connection->close();

        } catch (Exception $e) {
            Log::error('Failed to publish user deletion event', ['error' => $e->getMessage()]);
        }
    }
}
