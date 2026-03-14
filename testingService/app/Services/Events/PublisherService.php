<?php

namespace App\Services\Events;

use App\Models\OutboxEvent;
use Exception;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class PublisherService
{
    /**
     * @throws Exception
     */
    public function publish(OutboxEvent $event): void
    {
        $connection = new AMQPStreamConnection(
            config('rabbitmq.host'),
            config('rabbitmq.port'),
            config('rabbitmq.user'),
            config('rabbitmq.password'),
        );

        $channel = $connection->channel();
        $channel->exchange_declare(config('rabbitmq.exchange'), 'topic', false, true, false);

        $message = new AMQPMessage(
            json_encode($event->payload, JSON_THROW_ON_ERROR),
            ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT],
        );

        $channel->basic_publish($message, config('rabbitmq.exchange'), $event->routing_key);

        $channel->close();
        $connection->close();
    }
}
